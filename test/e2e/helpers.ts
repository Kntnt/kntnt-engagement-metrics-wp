import { execFileSync } from 'node:child_process'
import { test as base, type Page } from '@playwright/test'

/** The DDEV project that `bash test/e2e/site.sh create` makes. */
const project = 'kntnt-em-wp-e2e'

/** Users the site has. Keep in step with site.sh and site/e2e-site.php. */
export const users = {
  admin: { login: 'e2e-admin', password: 'e2e-admin-password' },
  editor: { login: 'e2e-editor', password: 'e2e-editor-password' },
}

/** The plugin's option, as test/e2e/site/e2e-site.php's seed leaves none. */
export const option = 'kntnt_engagement_metrics_wp'

/** The plugin's tags, by their ids. */
export const core = '#kntnt-engagement-metrics-js'
export const matomo = '#kntnt-engagement-metrics-matomo-js'
export const gtag = '#kntnt-engagement-metrics-gtag-js'
export const overlay = '#kntnt-engagement-metrics-overlay-js'

/** The measurement ID that the site's GA4 stub loads (site/e2e-site.php). */
export const loadedId = 'G-E2E0000001'

/** The settings page. */
export const settingsPage = '/wp-admin/options-general.php?page=kntnt-engagement-metrics-wp'

/**
 * The address a tag loads a bundled file from, as a pattern: in a build's
 * directory under the plugin's `js/`, and with no query string, which
 * optimisation plugins and CDNs drop. That the directory is the build's,
 * `Library::version()`, the unit tests check.
 */
export function scriptSrc(file: string): RegExp {
  return new RegExp(`/wp-content/plugins/kntnt-engagement-metrics-wp/js/[^/?#]+/${file.replaceAll('.', '\\.')}$`)
}

interface Site {
  /** The site's address, such as https://kntnt-em-wp-e2e.ddev.site. */
  url: string
  /** The site's directory, where `ddev wp` must run. */
  dir: string
}

let cached: Site | undefined

/** The test site, from DDEV's project registry. */
export function site(): Site {
  if (!cached) {
    const description = JSON.parse(
      execFileSync('ddev', ['describe', project, '-j'], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }),
    )
    if (description.raw?.status !== 'running') {
      throw new Error(`The DDEV project ${project} is not running. Make it with: bash test/e2e/site.sh create`)
    }
    cached = { url: description.raw.primary_url, dir: description.raw.approot }
  }
  return cached
}

/** Runs WP-CLI in the test site and gives its output. */
export function wp(...args: string[]): string {
  return execFileSync('ddev', ['wp', ...args], {
    cwd: site().dir,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim()
}

/** Saves the plugin's settings as given, bypassing the settings page. */
export function saveSettings(settings: Record<string, unknown>): void {
  wp('option', 'update', option, JSON.stringify(settings), '--format=json')
}

/** The plugin's settings as saved. */
export function savedSettings(): unknown {
  return JSON.parse(wp('option', 'get', option, '--format=json'))
}

/** The user meta that turns the overlay on for a user. */
export const overlayMeta = 'kntnt_engagement_metrics_wp_overlay'

/**
 * Puts the site back as the suite expects it: no settings, no overlay for
 * anyone, no LiteSpeed.
 */
export function resetSite(): void {
  wp('eval', `delete_option('${option}'); delete_metadata('user', 0, '${overlayMeta}', '', true);`)
  wp('plugin', 'deactivate', 'litespeed-cache', '--quiet')
}

/** Logs in through wp-login.php. */
export async function logIn(page: Page, user: { login: string; password: string }): Promise<void> {
  await page.goto('/wp-login.php')
  await page.fill('#user_login', user.login)
  await page.fill('#user_pass', user.password)
  await Promise.all([page.waitForURL(/wp-admin/), page.click('#wp-submit')])
}

/** The Matomo commands the page has pushed to `_paq`, as the stub keeps them. */
export function paq(page: Page): Promise<unknown[][]> {
  return page.evaluate(() => (window as unknown as { _paq: unknown[][] })._paq)
}

/** The GA4 commands the page has given `gtag()`, as the stub keeps them. */
export function dataLayer(page: Page): Promise<unknown[][]> {
  return page.evaluate(() =>
    Array.from((window as unknown as { dataLayer: ArrayLike<unknown>[] }).dataLayer, (command) => Array.from(command)),
  )
}

/** Whether the core's measurer has started. */
export function isRunning(page: Page): Promise<boolean | undefined> {
  return page.evaluate(
    () => (window as unknown as { KntntEngagementMetrics?: { measurer: { isRunning: boolean } } }).KntntEngagementMetrics?.measurer.isRunning,
  )
}

/**
 * Playwright's test, with every request the browser makes outside the test
 * site aborted and noted, so nothing leaves the machine.
 */
export const test = base.extend<{ blocked: string[] }>({
  blocked: async ({ context }, use) => {
    const blocked: string[] = []
    const host = new URL(site().url).host
    await context.route('**/*', (route) => {
      const url = new URL(route.request().url())
      if (url.host === host || url.protocol === 'data:' || url.protocol === 'blob:') return route.continue()
      blocked.push(url.href)
      return route.abort('blockedbyclient')
    })
    await use(blocked)
  },
  page: async ({ page, blocked }, use) => {
    void blocked
    await use(page)
  },
})

export { expect } from '@playwright/test'
