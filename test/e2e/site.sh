# shellcheck shell=bash
# Manages the throwaway WordPress site of the end-to-end suite.
#
# Usage: bash test/e2e/site.sh create|install|destroy
#
#   create   Builds the site with mkwp from test/e2e/site/blueprint.json:
#            WordPress on PHP 8.4, LiteSpeed Cache installed but inactive,
#            the suite's mu-plugin and content. It is made in the directory
#            $E2E_SITE_HOME, by default $TMPDIR.
#   install  Builds the plugin's zip with bin/build-release-assets and
#            installs it in the site, replacing the one there, and copies
#            the suite's mu-plugin there again. The suite runs this first,
#            so it always tests the working tree.
#   destroy  Deletes the DDEV project and its directory.
#
# The site is the DDEV project kntnt-em-wp-e2e. No other DDEV project is
# started, stopped or changed. After create, WordPress makes no request
# outside the machine (WP_HTTP_BLOCK_EXTERNAL), and the suite blocks the
# browser's.
#
# Exit codes: 0 on success, 1 on a failure, 2 on wrong usage.
#
# Requires: GNU Bash 5+, mkwp, DDEV with a running Docker provider, jq and zip.

set -euo pipefail

# The project, and the administrator the suite logs in as. Keep in step with
# test/e2e/helpers.ts.
readonly site_name='kntnt-em-wp-e2e'
readonly admin_user='e2e-admin'
readonly admin_password='e2e-admin-password'

repo_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
readonly repo_dir

# Prints the site's directory, from DDEV's project registry.
site_dir() {
	ddev describe "$site_name" -j </dev/null | jq -r '.raw.approot'
}

# Builds the site.
create() {
	local home="${E2E_SITE_HOME:-${TMPDIR:-/tmp}}"

	# Never touch a project that is already there; it may be someone's.
	if ddev describe "$site_name" -j </dev/null >/dev/null 2>&1; then
		echo "A DDEV project named $site_name exists already." >&2
		exit 1
	fi

	# Print the site's address rather than open a browser at the end.
	DDEV_LAUNCH_PRINT_URL=true mkwp \
		--blueprint="$repo_dir/test/e2e/site/blueprint.json" \
		--directory="$home" \
		--user="$admin_user" \
		--password="$admin_password" \
		--email='e2e-admin@example.test' \
		"$site_name"
}

# Installs the plugin's zip as built from the working tree, and the
# mu-plugin as it is there.
install() {
	local dir zip status=0
	dir="$(site_dir)"
	zip="$("$repo_dir/bin/build-release-assets")"
	cp "$repo_dir/test/e2e/site/e2e-site.php" "$dir/wp-content/mu-plugins/e2e-site.php"

	# The zip must be inside the project to be seen in the container; it is
	# removed again whether the installation succeeds or not.
	cp "$zip" "$dir/kntnt-engagement-metrics-wp.zip"
	(cd "$dir" && ddev mutagen sync && ddev wp plugin install kntnt-engagement-metrics-wp.zip --force --activate) || status=$?
	rm -f "$dir/kntnt-engagement-metrics-wp.zip"
	return "$status"
}

# Deletes the site, answering mkwp's confirmation with the project's name.
destroy() {
	printf '%s\n' "$site_name" | mkwp --destroy "$site_name"
}

case "${1:-}" in
	create) create ;;
	install) install ;;
	destroy) destroy ;;
	*)
		echo 'Usage: bash test/e2e/site.sh create|install|destroy' >&2
		exit 2
		;;
esac
