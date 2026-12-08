import {
  core,
  dataLayer,
  expect,
  gtag,
  isRunning,
  loadedId,
  logIn,
  matomo,
  resetSite,
  savedSettings,
  saveSettings,
  scriptSrc,
  settingsPage,
  test,
  users,
} from './helpers.ts'

// The GA4 add-on, offered beside Matomo's and off by default, reports to the
// stub of GA4 that the site's mu-plugin prints (test/e2e/site/e2e-site.php),
// which loads one measurement ID.

test.afterEach(() => resetSite())

/** The GA4 events the page has sent by name, with their parameters. */
async function events(page: Parameters<typeof dataLayer>[0]): Promise<unknown[][]> {
  return (await dataLayer(page)).filter((command) => command[0] === 'event')
}

test('the settings page offers GA4 beside Matomo, says it is untested, and saves the IDs in capitals', async ({ page }) => {
  await logIn(page, users.admin)
  await page.goto(settingsPage)
  await expect(page.getByLabel('Matomo')).toBeChecked()
  await expect(page.getByLabel('Google Analytics 4')).not.toBeChecked()
  await expect(page.locator('.form-table')).toContainText('Google Analytics 4 is untested.')

  await page.getByLabel('Matomo').uncheck()
  await page.getByLabel('Google Analytics 4').check()
  await page.fill('#kntnt-engagement-metrics-wp-measurement-ids', ` ${loadedId.toLowerCase()}, g-other00002 `)
  await page.click('#submit')

  await expect(page.locator('#setting-error-settings_updated')).toBeVisible()
  expect(savedSettings()).toMatchObject({ matomo: false, gtag: true, measurement_ids: `${loadedId} G-OTHER00002` })
  await expect(page.getByLabel('Matomo')).not.toBeChecked()
  await expect(page.getByLabel('Google Analytics 4')).toBeChecked()
})

test('an ID that is not one keeps the saved IDs, with an error', async ({ page }) => {
  saveSettings({ gtag: true, measurement_ids: loadedId })
  await logIn(page, users.admin)
  await page.goto(settingsPage)
  await page.fill('#kntnt-engagement-metrics-wp-measurement-ids', 'UA-12345-1')
  await page.click('#submit')
  await expect(page.locator('.notice-error, .error')).toContainText('measurement ID')
  expect(savedSettings()).toMatchObject({ measurement_ids: loadedId })
})

test('with GA4 on and Matomo off, a visitor gets the GA4 add-on with the IDs, and read 10s reaches the ID loaded', async ({ page, blocked }) => {
  saveSettings({ matomo: false, gtag: true, measurement_ids: loadedId, post_types: ['post'] })
  await page.clock.install()
  await page.goto('/e2e-article/')

  const gtagTag = page.locator(`head script${gtag}`)
  await expect(gtagTag).toHaveAttribute('src', scriptSrc('kntnt-engagement-metrics-gtag.min.js'))
  await expect(gtagTag).toHaveAttribute('defer', '')
  await expect(gtagTag).toHaveAttribute('data-measurement-id', loadedId)
  await expect(page.locator(core)).not.toHaveAttribute('data-measurement-id')
  await expect(page.locator(matomo)).toHaveCount(0)
  expect(await isRunning(page)).toBe(true)

  await page.clock.runFor(12_000)
  const sent = await events(page)
  expect(sent.map((command) => command[1])).toContain('read_10s')
  expect(sent.find((command) => command[1] === 'read_10s')?.[2]).toMatchObject({ send_to: [loadedId] })
  expect(blocked).toEqual([])
})

test('an ID that the page does not load gets nothing', async ({ page }) => {
  saveSettings({ matomo: false, gtag: true, measurement_ids: 'G-NOTLOADED1', post_types: ['post'] })
  await page.clock.install()
  await page.goto('/e2e-article/')
  await expect(page.locator(gtag)).toHaveAttribute('data-measurement-id', 'G-NOTLOADED1')
  await page.clock.runFor(12_000)
  expect(await events(page)).toEqual([])
})

test('without IDs, read 10s reaches the IDs the page loads', async ({ page }) => {
  saveSettings({ gtag: true, post_types: ['post'] })
  await page.clock.install()
  await page.goto('/e2e-article/')
  await expect(page.locator(gtag)).not.toHaveAttribute('data-measurement-id')
  await expect(page.locator(matomo)).toHaveCount(1)
  await page.clock.runFor(12_000)
  expect((await events(page)).find((command) => command[1] === 'read_10s')?.[2]).toMatchObject({ send_to: [loadedId] })
})
