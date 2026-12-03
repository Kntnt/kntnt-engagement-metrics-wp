import { expect, paq, resetSite, test } from './helpers.ts'

// The Matomo add-on reports to the stub of Matomo that the site's mu-plugin
// prints (test/e2e/site/e2e-site.php): nothing before the reporting
// threshold, and `read 10s` once 10 seconds of reading time have passed.

test.afterEach(() => resetSite())

test('after 10 seconds of reading, read 10s reaches Matomo, and nothing before', async ({ page }) => {
  await page.clock.install()
  await page.goto('/e2e-article/')
  const title = await page.title()

  await page.clock.runFor(8_000)
  expect((await paq(page)).filter((command) => command[0] === 'trackEvent')).toEqual([])

  await page.clock.runFor(4_000)
  expect(await paq(page)).toContainEqual(['trackEvent', 'Reading', 'read 10s', title])
})
