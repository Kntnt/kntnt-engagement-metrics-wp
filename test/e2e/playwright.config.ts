import { defineConfig } from '@playwright/test'
import { site } from './helpers.ts'

// The suite runs against the throwaway site that `bash test/e2e/site.sh
// create` makes. Its tests share that one site and change its settings, so
// they run one at a time.
export default defineConfig({
  testDir: '.',
  testMatch: '*.spec.ts',
  globalSetup: './global-setup.ts',
  outputDir: './results',
  timeout: 60_000,
  workers: 1,
  fullyParallel: false,
  forbidOnly: true,
  reporter: [['list']],
  use: {
    baseURL: site().url,
    ignoreHTTPSErrors: true,
    headless: true,
    viewport: { width: 1024, height: 768 },
  },
  projects: [{ name: 'chromium', use: { browserName: 'chromium' } }],
})
