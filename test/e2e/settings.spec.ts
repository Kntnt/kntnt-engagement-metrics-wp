import { expect, logIn, resetSite, savedSettings, saveSettings, test, users, wp } from './helpers.ts'

// The settings page under Settings saves its form through the Settings API
// and sanitises it.

const settingsPage = '/wp-admin/options-general.php?page=kntnt-engagement-metrics-wp'
const field = (key: string) => `#kntnt-engagement-metrics-wp-${key}`

test.afterEach(() => resetSite())

test('the page shows the defaults, saves the form sanitised, and shows what it saved', async ({ page }) => {
  await logIn(page, users.admin)
  await page.goto(settingsPage)
  await expect(page.locator('h1')).toHaveText('Kntnt Engagement Metrics')
  await expect(page.getByLabel('Posts')).toBeChecked()
  await expect(page.getByLabel('Pages')).toBeChecked()
  await expect(page.getByLabel('Magasin')).not.toBeChecked()

  await page.fill(field('root'), '  <b>.wp-block-post-content</b>  ')
  await page.fill(field('exclude'), '.related,\t.comments')
  await page.fill(field('reading-speed'), '1000')
  await page.getByLabel('Pages').uncheck()
  await page.getByLabel('Magasin').check()
  await page.click('#submit')

  await expect(page.locator('#setting-error-settings_updated')).toBeVisible()
  expect(savedSettings()).toEqual({
    root: '.wp-block-post-content',
    exclude: '.related, .comments',
    reading_speed: 1000,
    post_types: ['post', 'magasin'],
  })
  await expect(page.locator(field('root'))).toHaveValue('.wp-block-post-content')
  await expect(page.locator(field('reading-speed'))).toHaveValue('1000')
  await expect(page.getByLabel('Pages')).not.toBeChecked()
  await expect(page.getByLabel('Magasin')).toBeChecked()
})

test('an invalid reading speed, past the browser\'s own check, keeps the saved one with an error', async ({ page }) => {
  saveSettings({ root: '', exclude: '', reading_speed: 900, post_types: ['post'] })
  await logIn(page, users.admin)
  await page.goto(settingsPage)

  // A crafted request, as the number field itself refuses this.
  await page.locator('form[action="options.php"]').evaluate((form: HTMLFormElement) => {
    form.noValidate = true
  })
  await page.locator(field('reading-speed')).evaluate((input: HTMLInputElement) => {
    input.type = 'text'
  })
  await page.fill(field('reading-speed'), '-5')
  await page.click('#submit')

  await expect(page.locator('.notice-error, .error')).toContainText('reading speed')
  expect(savedSettings()).toMatchObject({ reading_speed: 900 })
})

test('an editor cannot reach the page', async ({ page }) => {
  await logIn(page, users.editor)
  const response = await page.goto(settingsPage)
  expect(response?.status()).toBe(403)
})

test('the page is in Swedish for a user whose language is Swedish', async ({ page }) => {
  wp('user', 'meta', 'update', users.admin.login, 'locale', 'sv_SE')
  try {
    await logIn(page, users.admin)
    await page.goto(settingsPage)
    await expect(page.locator(`label[for="kntnt-engagement-metrics-wp-reading-speed"]`)).toHaveText('Läshastighet')
    await expect(page.locator('.form-table')).toContainText('Som bokstäver räknas bokstäver och siffror')
  } finally {
    wp('user', 'meta', 'delete', users.admin.login, 'locale')
  }
})
