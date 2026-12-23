# Releasing the plugin

How a version gets from `main` to WordPress.org and to a GitHub Release. Modelled on
Atomic Studio's process, without its staging and release branches: here `main` is what ships.

## The pieces

| What | Where | Does |
| --- | --- | --- |
| `npm run zip` | `bin/build-zip.sh` | Builds the app and packs `dist/<slug>-<version>.zip`: the files git tracks at `HEAD`, minus `.distignore`, plus `build/`. |
| `npm run plugin:check` | `bin/plugin-check.sh` | Runs [Plugin Check](https://wordpress.org/plugins/plugin-check/), the tool WordPress.org reviewers use, on that zip in a throwaway WordPress in Docker. Fails on any error. |
| `composer sync-version` | `bin/sync-version.php` | Copies the plugin header's `Version:` to the constant, readme.txt's `Stable tag` and package.json. `composer sync-version:check` only reports. |
| **Plugin zip** | `.github/workflows/plugin-zip.yml` | Builds the zip, runs Plugin Check and keeps the zip as a workflow artifact. Publishes nothing. |
| **Plugin release** | `.github/workflows/plugin-release.yml` | Publishes a version to WordPress.org SVN (`trunk/`, `tags/<version>/`, `assets/`) and makes a GitHub Release `v<version>` with the zip and the changelog. |
| **Plugin listing** | `.github/workflows/plugin-listing.yml` | Updates only readme.txt and the images on WordPress.org. No new version, so sites get no update notice. |

`.wordpress-org/` holds the listing images: `banner-1544x500.png`, `banner-772x250.png`,
`icon-256x256.png`, `icon-128x128.png`, `icon.svg` and `screenshot-N.png`, which matches
caption `N.` under `== Screenshots ==` in readme.txt. They go to SVN `assets/`, not into the zip.

## One-time setup

1. **The name** is Collections Dashboard, with `collections-dashboard` as the slug. WordPress.org
   makes the slug from the plugin's name, and it can't be changed after approval.
2. **Submit the zip** at https://wordpress.org/plugins/developers/add/ and wait for the
   review. WordPress.org then gives the plugin its slug.
3. **Repository variable** `WPORG_SLUG` = that slug (Settings → Secrets and variables →
   Actions → Variables). The zip's folder takes this name.
4. **Repository secrets** `SVN_USERNAME` (a WordPress.org account with commit access) and
   `SVN_PASSWORD` (that account's SVN password from
   https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password, not its
   login password).

Until then, **Plugin zip** works, and **Plugin release** works as a rehearsal: it builds
and runs Plugin Check, and skips the SVN steps.

## Making a release

1. **Raise the version** in the `* Version:` line of `collections-dashboard.php`, then run
   `composer sync-version`. While the version starts with `0.`, the app shows a Beta tag
   and the GitHub Release is a pre-release.
2. **Write the changelog**: a `= <version> =` block under `== Changelog ==` in readme.txt,
   saying what a user notices. The release uses it as the GitHub Release text, and refuses
   to run without it. Update `Tested up to:` when a new WordPress version is out.
3. **Update the texts to translate**: `npm run pot` (needs Docker). Only a branch named
   `release/<version>` may change `languages/collections-dashboard.pot`; CI stops any other
   pull request that does, because every branch that regenerated it made merge conflicts.
4. **Merge** the PR into `main`.
5. **Rehearse**: Actions → Plugin release → Run workflow on `main`, with `dry_run` on. It
   builds, runs Plugin Check and prints the SVN diff. Check that the diff holds only what
   you expect.
6. **Release**: run it again with `dry_run` off.

The workflow stops when the branch isn't `main`, the versions differ, `v<version>` is
already tagged, the changelog entry is missing, or Plugin Check finds an error.

## Checking a release

- https://plugins.svn.wordpress.org/<slug>/tags/ has the new version.
- The plugin page shows the version, readme and images after a few minutes.
- The GitHub Release `v<version>` has the zip attached.

## Updating only the listing

For new screenshots or readme wording without a new version: change readme.txt or the
images in `.wordpress-org/`, merge to `main`, then run **Plugin listing** with `dry_run` on.
It lists each image as add, replace, same or remove, and the readme diff. Run it again with
`dry_run` off to publish. A readme change that goes with a code change ships with
**Plugin release** instead.

## Building locally

```
npm ci
npm run zip                 # dist/collections-dashboard-<version>.zip
npm run plugin:check        # needs Docker
unzip -l dist/*.zip         # what ships
```

Commit first: the zip takes the files at `HEAD`, while `build/` comes from your working
tree. The script warns when the two differ.
