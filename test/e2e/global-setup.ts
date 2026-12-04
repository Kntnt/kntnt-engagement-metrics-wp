import { execFileSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import { resetSite } from './helpers.ts'

/**
 * Installs the plugin as bin/build-release-assets builds it from the working
 * tree, so the suite always tests what would ship, and starts from its
 * defaults with LiteSpeed Cache inactive.
 */
export default function globalSetup(): void {
  const script = fileURLToPath(new URL('./site.sh', import.meta.url))
  execFileSync('bash', [script, 'install'], { stdio: 'inherit' })
  resetSite()
}
