import { core, expect, isRunning, matomo, paq, resetSite, saveSettings, scriptSrc, test, wp } from './helpers.ts'

// LiteSpeed Cache with its JavaScript optimisation on, as on the first
// client's site: minify, combine (inline scripts too), HTML minify, Remove
// Query Strings, and Load JS Deferred, in both its deferred and its delayed
// mode. Its page cache needs a LiteSpeed server, so DDEV's nginx leaves it
// out, but its optimisation runs on any server.

const modes = [
  ['deferred', '1'],
  ['delayed', '2'],
] as const

for (const [mode, value] of modes) {
  test.describe(`LiteSpeed Cache with JS minify, combine and ${mode} loading`, () => {
    test.beforeAll(() => {
      wp('plugin', 'activate', 'litespeed-cache')
      const settings = [
        ['optm-js_min', '1'],
        ['optm-js_comb', '1'],
        ['optm-js_comb_ext_inl', '1'],
        ['optm-js_defer', value],
        ['optm-html_min', '1'],
        ['optm-qs_rm', '1'],
      ]
      for (const [key, setting] of settings) wp('litespeed-option', 'set', key, setting)
    })

    test.beforeEach(() => saveSettings({ root: '.wp-block-post-content', reading_speed: 1000, post_types: ['post', 'page'] }))

    test.afterAll(() => resetSite())

    test('LiteSpeed optimises the other scripts but leaves both tags as printed', async ({ page }) => {
      await page.goto('/e2e-article/')

      // A core script that LiteSpeed's defaults do not exclude, enqueued by
      // the site's mu-plugin, is gone into a combined file: the settings work.
      await expect(page.locator('#wp-dom-ready-js')).toHaveCount(0)
      const combined = page.locator('script[data-optimized="1"]')
      expect(await combined.count()).toBeGreaterThan(0)
      expect(`${await combined.first().getAttribute('src')}${await combined.first().getAttribute('data-src')}`).toContain('/wp-content/litespeed/js/')

      // Both tags are as WordPress printed them: their own file, at an
      // address with nothing for Remove Query Strings to take, deferred, not
      // retyped for delaying, and the core with its data- attributes.
      for (const [id, file] of [
        [core, 'kntnt-engagement-metrics.min.js'],
        [matomo, 'kntnt-engagement-metrics-matomo.min.js'],
      ]) {
        const tag = page.locator(`script${id}`)
        await expect(tag).toHaveCount(1)
        await expect(tag).toHaveAttribute('src', scriptSrc(file))
        await expect(tag).toHaveAttribute('defer', /.*/)
        await expect(tag).not.toHaveAttribute('type')
        await expect(tag).not.toHaveAttribute('data-optimized')
      }
      await expect(page.locator(core)).toHaveAttribute('data-root', '.wp-block-post-content')
      await expect(page.locator(core)).toHaveAttribute('data-reading-speed', '1000')
    })

    test('the measurer starts without any interaction, and read 10s reaches Matomo', async ({ page }) => {
      await page.clock.install()
      await page.goto('/e2e-article/')
      const title = await page.title()

      expect(await isRunning(page)).toBe(true)
      await page.clock.runFor(12_000)
      expect(await paq(page)).toContainEqual(['trackEvent', 'Reading', 'read 10s', title])
    })
  })
}
