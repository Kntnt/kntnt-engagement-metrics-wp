import type { Page } from '@playwright/test'
import { expect, logIn, test, users, wp } from './helpers.ts'

// The updater within WordPress's own check for updates, on its Updates screen
// and in its "View version details" dialog, with GitHub's and wordpress.org's
// answers set through the site's mu-plugin (#2). Nothing is installed, since
// that would replace the plugin under test; the unit tests check that an
// update is refused where the site does not meet its new floors.

const plugin = 'kntnt-engagement-metrics-wp/kntnt-engagement-metrics-wp.php'
const updates = '/wp-admin/update-core.php'
const details = '/wp-admin/plugin-install.php?tab=plugin-information&plugin=kntnt-engagement-metrics-wp'

test.afterEach(() => {
  wp(
    'eval',
    "delete_option('e2e_github'); delete_option('e2e_github_asked_after'); delete_site_transient('update_plugins'); delete_site_transient('kntnt_engagement_metrics_wp_release');",
  )
})

/** A release as GitHub's API describes it, in JSON. */
function release(tag: string): string {
  return JSON.stringify({
    tag_name: tag,
    html_url: `https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/tag/${tag}`,
    body: '### Added\n\n- Something new.',
    assets: [
      {
        name: 'kntnt-engagement-metrics-wp.zip',
        content_type: 'application/zip',
        browser_download_url: `https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/download/${tag}/kntnt-engagement-metrics-wp.zip`,
      },
    ],
  })
}

/**
 * Has WordPress check for updates afresh, as cron does, with GitHub's
 * answer, and gives what it offers for this plugin.
 */
function check(github: string): { new_version?: string; package?: string } | null {
  wp('option', 'update', 'e2e_github', github)
  return JSON.parse(
    wp(
      'eval',
      `delete_site_transient('update_plugins'); delete_site_transient('kntnt_engagement_metrics_wp_release'); wp_update_plugins(); echo wp_json_encode(get_site_transient('update_plugins')->response['${plugin}'] ?? null);`,
    ),
  )
}

/** Whether anything a hostile tag carried ran or was added. */
async function pwned(page: Page): Promise<boolean> {
  return page.evaluate(
    () => (window as unknown as { pwned?: unknown }).pwned !== undefined || document.getElementById('pwned') !== null,
  )
}

test('a release is offered on the Updates screen, asked for once WordPress has saved the time of its check', async ({ page }) => {
  const offer = check(release('v9.0.0'))
  expect(offer?.new_version).toBe('9.0.0')
  expect(offer?.package).toBe('https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/download/v9.0.0/kntnt-engagement-metrics-wp.zip')

  // GitHub was asked after WordPress had saved the time of the check, which
  // keeps the requests that start a check at the same time from all asking.
  expect(Number(wp('option', 'get', 'e2e_github_asked_after'))).toBeGreaterThan(0)

  await logIn(page, users.admin)
  await page.goto(updates)
  await expect(page.locator('#update-plugins-table')).toContainText('Kntnt Engagement Metrics')
  await expect(page.locator('#update-plugins-table')).toContainText('9.0.0')
})

test('a tag that is not a version offers no update, and nothing of it reaches the Updates screen', async ({ page }) => {
  expect(check(release('v9.0.0<img id="pwned" src="x" onerror="window.pwned=1">'))).toBeNull()

  await logIn(page, users.admin)
  await page.goto(updates)
  await expect(page.locator('#update-plugins-table')).toHaveCount(0)
  expect(await pwned(page)).toBe(false)
})

test('the version details describe the release, and say so when GitHub cannot be reached, without asking wordpress.org', async ({ page }) => {
  check(release('v9.0.0'))
  await logIn(page, users.admin)
  await page.goto(details)
  await expect(page.locator('body')).toContainText('Something new.')
  await expect(page.locator('body')).toContainText('9.0.0')

  wp('option', 'update', 'e2e_github', 'fail')
  wp('transient', 'delete', 'kntnt_engagement_metrics_wp_release', '--network')
  await page.goto(details)
  await expect(page.locator('body')).toContainText('The plugin’s releases on GitHub could not be reached.')
  await expect(page.locator('body')).not.toContainText('The plugin asked wordpress.org.')
})
