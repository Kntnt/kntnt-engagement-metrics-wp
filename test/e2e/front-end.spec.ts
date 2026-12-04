import { core, expect, isRunning, logIn, matomo, resetSite, saveSettings, scriptSrc, test, users } from './helpers.ts'

// Which requests get the two script tags, and what the core's tag carries.

test.afterEach(() => resetSite())

test('a logged-out visitor on a post gets both tags, deferred, with the settings, and the measurer runs', async ({ page, blocked }) => {
  saveSettings({ root: '.wp-block-post-content', exclude: '.wp-block-heading', reading_speed: 1000, post_types: ['post', 'page'] })

  // Listen for both files before the page asks for them.
  const files = ['kntnt-engagement-metrics.min.js', 'kntnt-engagement-metrics-matomo.min.js']
  const responses = files.map((file) => page.waitForResponse((response) => new URL(response.url()).pathname.endsWith(`/${file}`)))
  await page.goto('/e2e-article/')

  const coreTag = page.locator(`head script${core}`)
  await expect(coreTag).toHaveAttribute('src', scriptSrc('kntnt-engagement-metrics.min.js'))
  await expect(coreTag).toHaveAttribute('defer', '')
  await expect(coreTag).toHaveAttribute('data-root', '.wp-block-post-content')
  await expect(coreTag).toHaveAttribute('data-exclude', '.wp-block-heading')
  await expect(coreTag).toHaveAttribute('data-reading-speed', '1000')

  const matomoTag = page.locator(`head script${matomo}`)
  await expect(matomoTag).toHaveAttribute('src', scriptSrc('kntnt-engagement-metrics-matomo.min.js'))
  await expect(matomoTag).toHaveAttribute('defer', '')
  await expect(matomoTag).not.toHaveAttribute('data-root')

  // The browser loads both files from those addresses.
  for (const response of await Promise.all(responses)) expect(response.status()).toBe(200)

  expect(await isRunning(page)).toBe(true)
  expect(blocked).toEqual([])
})

test('without settings the core gets no settings attributes, and a page is measured by default', async ({ page }) => {
  await page.goto('/e2e-page/')
  const coreTag = page.locator(core)
  await expect(coreTag).toHaveCount(1)
  for (const name of ['data-root', 'data-exclude', 'data-reading-speed']) {
    await expect(coreTag).not.toHaveAttribute(name)
  }
  expect(await isRunning(page)).toBe(true)
})

for (const [what, path] of [
  ['an unselected post type', '/magasin/e2e-magasin/'],
  ['an archive', '/category/uncategorized/'],
]) {
  test(`${what} gets no tags`, async ({ page }) => {
    const response = await page.goto(path)
    expect(response?.status()).toBe(200)
    await expect(page.locator(`${core}, ${matomo}`)).toHaveCount(0)
    expect(await isRunning(page)).toBeUndefined()
  })
}

test('a logged-in user on a post gets no tags', async ({ page }) => {
  await logIn(page, users.editor)
  await page.goto('/e2e-article/')
  await expect(page.locator('#wpadminbar')).toHaveCount(1)
  await expect(page.locator(`${core}, ${matomo}`)).toHaveCount(0)
  expect(await isRunning(page)).toBeUndefined()
})

test('ticking a custom post type measures it', async ({ page }) => {
  saveSettings({ post_types: ['magasin'] })
  await page.goto('/magasin/e2e-magasin/')
  await expect(page.locator(core)).toHaveCount(1)
  expect(await isRunning(page)).toBe(true)
  await page.goto('/e2e-article/')
  await expect(page.locator(core)).toHaveCount(0)
})
