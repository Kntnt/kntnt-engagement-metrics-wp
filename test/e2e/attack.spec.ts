import type { Page } from '@playwright/test'
import {
  core,
  expect,
  gtag,
  logIn,
  option,
  resetSite,
  savedSettings,
  saveSettings,
  settingsPage,
  test,
  users,
  wp,
} from './helpers.ts'

// Attacks on the paths of docs/security.md that the plugin owns: hostile
// setting values that try to break out of an attribute, on the page and in
// wp-admin; requests to the settings form that are forged, crafted past the
// form, or made by a user without the capability; and anonymous requests to
// the overlay's switch (#2). Each hostile value, if it got out, sets
// window.pwned or adds an element with the id pwned.

test.afterEach(() => resetSite())

/** Values that try to end the attribute, the tag or the script. */
const hostile = [
  '"><img id="pwned" src="x" onerror="window.pwned=1">',
  "' onload='window.pwned=1' x='",
  '" onload="window.pwned=1" x="',
  '</script><script>window.pwned=1</script>',
  '&quot; onload=&quot;window.pwned=1',
  'p:has(> a) \\" \\\' \\u0022 ` ${window.pwned=1}',
]

/**
 * The value as a settings page's input reads it back. WordPress's esc_attr()
 * leaves an entity that already is one as it is, so the input reads `&quot;`
 * as `"`: the value changes, but stays inside its attribute. On the page,
 * wp_sanitize_script_attributes() escapes the `&` too, and the value comes
 * back as it is.
 */
function inInput(value: string): string {
  return value.replaceAll('&quot;', '"')
}

/** Whether anything a hostile value carried ran or was added. */
async function pwned(page: Page): Promise<boolean> {
  return page.evaluate(
    () => (window as unknown as { pwned?: unknown }).pwned !== undefined || document.getElementById('pwned') !== null,
  )
}

/** The settings page's nonce for the option's group, as its form carries it. */
async function nonce(page: Page): Promise<string> {
  await page.goto(settingsPage)
  return page.locator('form[action="options.php"] input[name="_wpnonce"]').inputValue()
}

/** Posts the option's group to options.php, as the settings form does. */
function postOptions(page: Page, fields: Record<string, string>) {
  return page.request.post('/wp-admin/options.php', {
    form: { option_page: 'kntnt-engagement-metrics-wp', action: 'update', ...fields },
    maxRedirects: 0,
  })
}

for (const value of hostile) {
  test(`a hostile value in the database stays inside its attribute: ${value}`, async ({ page }) => {
    // Written straight to the option, past the sanitising, as a value from
    // another plugin or an older version could be.
    saveSettings({ root: value, exclude: value, post_types: ['post'], matomo: false, gtag: true, measurement_ids: value })

    // On the page, each tag carries the value, as data, and no other tag or
    // attribute is added.
    await page.goto('/e2e-article/')
    await expect(page.locator(core)).toHaveAttribute('data-root', value)
    await expect(page.locator(core)).toHaveAttribute('data-exclude', value)
    await expect(page.locator(gtag)).toHaveAttribute('data-measurement-id', value)
    expect(await page.locator('script[src*="kntnt-engagement-metrics"]').count()).toBe(2)
    expect(await page.locator(core).evaluate((tag) => tag.getAttributeNames().filter((name) => name.startsWith('on')))).toEqual([])
    expect(await pwned(page)).toBe(false)

    // In wp-admin, each input shows it as its value.
    await logIn(page, users.admin)
    await page.goto(settingsPage)
    await expect(page.locator('#kntnt-engagement-metrics-wp-root')).toHaveValue(inInput(value))
    await expect(page.locator('#kntnt-engagement-metrics-wp-exclude')).toHaveValue(inInput(value))
    await expect(page.locator('#kntnt-engagement-metrics-wp-measurement-ids')).toHaveValue(inInput(value))
    expect(await pwned(page)).toBe(false)
  })
}

test('hostile values posted past the form are sanitised or refused, and break nothing', async ({ page }) => {
  saveSettings({ post_types: ['post'], gtag: true, measurement_ids: 'G-KEPT00001' })
  await logIn(page, users.admin)
  const response = await postOptions(page, {
    _wpnonce: await nonce(page),
    [`${option}[root]`]: hostile[0],
    [`${option}[exclude]`]: hostile[3],
    [`${option}[reading_speed]`]: '12 onload=x',
    [`${option}[post_types][]`]: 'post',
    [`${option}[post_types][1]`]: 'nav_menu_item',
    [`${option}[gtag]`]: '1',
    [`${option}[measurement_ids]`]: 'G-OK00001 G-X" onload="window.pwned=1',
  })
  expect(response.status()).toBe(302)

  // No tag in a setting, an ID that is not one refused, a speed that is not
  // a number refused, and a post type that is not public dropped. A lone >
  // stays, as a selector's child combinator.
  const saved = savedSettings() as Record<string, unknown>
  expect(saved.root).not.toMatch(/<|onerror/)
  expect(saved.exclude).not.toMatch(/<\/?script/i)
  expect(saved.measurement_ids).toBe('G-KEPT00001')
  expect(saved.reading_speed).toBeNull()
  expect(saved.post_types).toEqual(['post'])

  await page.goto('/e2e-article/')
  expect(await pwned(page)).toBe(false)
})

test('values of the wrong type posted past the form change nothing and raise no error', async ({ page }) => {
  saveSettings({ root: 'main', post_types: ['post'] })
  await logIn(page, users.admin)
  const response = await postOptions(page, {
    _wpnonce: await nonce(page),
    [`${option}[root][]`]: 'article',
    [`${option}[exclude][x]`]: 'nav',
    [`${option}[reading_speed][]`]: '900',
    [`${option}[post_types]`]: 'post',
    [`${option}[matomo][]`]: '1',
    [`${option}[measurement_ids][]`]: 'G-ARRAY0001',
  })
  expect(response.status()).toBe(302)
  expect(savedSettings()).toEqual({
    root: '',
    exclude: '',
    reading_speed: null,
    post_types: [],
    matomo: false,
    gtag: false,
    measurement_ids: '',
  })

  // The page still renders, without a notice from PHP.
  await page.goto(settingsPage)
  await expect(page.locator('body')).not.toContainText(/Warning:|Notice:|Fatal error|Deprecated:/)
})

test('an option that is not an array, written past the plugin, leaves the defaults and raises no error', async ({ page }) => {
  wp('option', 'update', option, 'a string')
  await page.goto('/e2e-article/')
  await expect(page.locator(core)).toHaveCount(1)
  await expect(page.locator('body')).not.toContainText(/Warning:|Notice:|Fatal error|Deprecated:/)
})

test('a forged request to the settings form, without the nonce or with a wrong one, changes nothing', async ({ page }) => {
  saveSettings({ root: 'main', post_types: ['post'] })
  await logIn(page, users.admin)
  for (const forged of [{}, { _wpnonce: 'forged' }]) {
    const response = await postOptions(page, { ...forged, [`${option}[root]`]: 'body' })
    expect(response.status()).toBe(403)
  }
  expect(savedSettings()).toMatchObject({ root: 'main' })
})

test('an editor cannot save the settings, even with an administrator\'s nonce', async ({ page, browser }) => {
  saveSettings({ root: 'main', post_types: ['post'] })

  // A nonce is bound to its user, so an administrator's is of no use to an
  // editor, and the editor cannot reach the page to get one of their own.
  await logIn(page, users.admin)
  const adminNonce = await nonce(page)
  const editor = await browser.newContext({ baseURL: new URL(page.url()).origin, ignoreHTTPSErrors: true })
  try {
    const editorPage = await editor.newPage()
    await logIn(editorPage, users.editor)
    for (const fields of [{}, { _wpnonce: adminNonce }]) {
      const response = await postOptions(editorPage, { ...fields, [`${option}[root]`]: 'body' })
      expect(response.status()).toBe(403)
    }
  } finally {
    await editor.close()
  }
  expect(savedSettings()).toMatchObject({ root: 'main' })
})

test('an anonymous request to the overlay\'s switch changes nothing', async ({ page }) => {
  const response = await page.request.post('/wp-admin/admin-post.php', {
    form: { action: 'kntnt_engagement_metrics_wp_overlay', overlay: 'on' },
    maxRedirects: 0,
  })
  expect([200, 302, 400, 403]).toContain(response.status())
  expect(wp('user', 'meta', 'list', users.admin.login, '--keys=kntnt_engagement_metrics_wp_overlay', '--format=count')).toBe('0')
})
