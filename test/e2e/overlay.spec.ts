import type { Page, Response } from '@playwright/test'
import {
  core,
  expect,
  gtag,
  isRunning,
  logIn,
  matomo,
  overlay,
  overlayMeta,
  paq,
  resetSite,
  saveSettings,
  scriptSrc,
  settingsPage,
  site,
  test,
  users,
  wp,
} from './helpers.ts'

// A user who may change the settings turns the overlay on for themselves on
// the settings page. Only that user's pages get it, and every page cache is
// told not to store them, so that no visitor ever does: with DONOTCACHEPAGE,
// which the site's mu-plugin marks in the footer, and with headers against
// caching. The caches themselves are not installed; README.md, *Overlay*,
// shows from their source that they respect these signals.

test.afterEach(() => resetSite())

/** The element the overlay renders in, appended to the body. */
const overlayElement = 'kntnt-engagement-metrics-overlay'

/** The mark of a page that told the page caches not to store it. */
const doNotCache = 'meta[name="e2e-donotcachepage"]'

/** Turns the overlay on with the settings page's button, as the user logged in. */
async function turnOn(page: Page): Promise<void> {
  await page.goto(settingsPage)
  await expect(page.locator('.wrap')).toContainText('The overlay is off for you.')
  await page.getByRole('button', { name: 'Show the overlay for me' }).click()
  await expect(page.locator('.wrap')).toContainText('The overlay is on for you.')
}

/** Whether a response tells every cache not to store it. */
function forbidsCaching(response: Response | null): boolean {
  const cacheControl = response?.headers()['cache-control'] ?? ''
  return cacheControl.includes('no-store') && cacheControl.includes('private')
}

test('an administrator who turns it on gets the core and the overlay, and no add-on, on a page no cache may store', async ({ page, blocked }) => {
  saveSettings({ matomo: true, gtag: true, post_types: ['post'] })
  await logIn(page, users.admin)
  await turnOn(page)
  expect(wp('user', 'meta', 'get', users.admin.login, overlayMeta)).toBe('1')

  await page.clock.install()
  const response = await page.goto('/e2e-article/')
  await expect(page.locator(`head script${overlay}`)).toHaveAttribute('src', scriptSrc('kntnt-engagement-metrics-overlay.min.js'))
  await expect(page.locator(`head script${core}`)).toHaveCount(1)
  await expect(page.locator(`${matomo}, ${gtag}`)).toHaveCount(0)
  await expect(page.locator(overlayElement)).toHaveCount(1)
  expect(await isRunning(page)).toBe(true)

  // Told not to be cached, both ways.
  expect(forbidsCaching(response)).toBe(true)
  await expect(page.locator(doNotCache)).toHaveCount(1)

  // The user's own reading reaches no analytics tool, and nothing but the
  // admin bar's avatars, which WordPress loads from Gravatar for a logged-in
  // user, asks for another host.
  await page.clock.runFor(12_000)
  expect((await paq(page)).filter((command) => command[0] === 'trackEvent')).toEqual([])
  expect(blocked.filter((url) => new URL(url).hostname !== 'secure.gravatar.com')).toEqual([])
})

test('a visitor gets no overlay and no signal against caching, while it is on for an administrator', async ({ page, browser }) => {
  saveSettings({ post_types: ['post'] })
  await logIn(page, users.admin)
  await turnOn(page)
  const admin = await page.goto('/e2e-article/')
  expect(forbidsCaching(admin)).toBe(true)

  // A visitor in a browser of their own, without the administrator's cookies.
  const visitor = await browser.newContext({ baseURL: site().url, ignoreHTTPSErrors: true })
  try {
    const visitorPage = await visitor.newPage()
    const response = await visitorPage.goto('/e2e-article/')
    await expect(visitorPage.locator(core)).toHaveCount(1)
    await expect(visitorPage.locator(matomo)).toHaveCount(1)
    await expect(visitorPage.locator(overlay)).toHaveCount(0)
    await expect(visitorPage.locator(overlayElement)).toHaveCount(0)
    await expect(visitorPage.locator(doNotCache)).toHaveCount(0)
    expect(forbidsCaching(response)).toBe(false)
  } finally {
    await visitor.close()
  }
})

test('an administrator who has not turned it on gets nothing, as before', async ({ page }) => {
  await logIn(page, users.admin)
  await page.goto('/e2e-article/')
  await expect(page.locator(`${core}, ${matomo}, ${overlay}`)).toHaveCount(0)
  await expect(page.locator(doNotCache)).toHaveCount(0)
})

test('it shows only on the measured views', async ({ page }) => {
  saveSettings({ post_types: ['post'] })
  await logIn(page, users.admin)
  await turnOn(page)
  for (const path of ['/e2e-page/', '/magasin/e2e-magasin/', '/category/uncategorized/']) {
    await page.goto(path)
    await expect(page.locator(`${core}, ${overlay}`)).toHaveCount(0)
    await expect(page.locator(doNotCache)).toHaveCount(0)
  }
})

test('turned off again, it is gone', async ({ page }) => {
  await logIn(page, users.admin)
  await turnOn(page)
  await page.getByRole('button', { name: 'Hide the overlay for me' }).click()
  await expect(page.locator('.wrap')).toContainText('The overlay is off for you.')
  await page.goto('/e2e-article/')
  await expect(page.locator(`${core}, ${overlay}`)).toHaveCount(0)
})

test('an editor whose meta says on, as only the database could, gets nothing', async ({ page }) => {
  wp('user', 'meta', 'update', users.editor.login, overlayMeta, '1')
  await logIn(page, users.editor)
  await page.goto('/e2e-article/')
  await expect(page.locator(`${core}, ${overlay}`)).toHaveCount(0)
  await expect(page.locator(doNotCache)).toHaveCount(0)
})

test('an editor cannot turn it on, and a form posted without its nonce changes nothing', async ({ page }) => {
  const toggle = (nonce: Record<string, string> = {}) =>
    page.request.post('/wp-admin/admin-post.php', {
      form: { action: 'kntnt_engagement_metrics_wp_overlay', overlay: 'on', ...nonce },
      maxRedirects: 0,
    })

  // An editor, who may not change the settings.
  await logIn(page, users.editor)
  expect((await toggle()).status()).toBe(403)
  expect(wp('user', 'meta', 'list', users.editor.login, `--keys=${overlayMeta}`, '--format=count')).toBe('0')

  // An administrator, through a form forged on another site, which has no
  // valid nonce.
  await page.context().clearCookies()
  await logIn(page, users.admin)
  expect((await toggle({ _wpnonce: 'forged' })).status()).toBe(403)
  expect(wp('user', 'meta', 'list', users.admin.login, `--keys=${overlayMeta}`, '--format=count')).toBe('0')
})
