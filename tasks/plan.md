# EnjinMel SMTP 0.2.7 release record

> **Published December 24, 2026.** [WordPress.org](https://wordpress.org/plugins/enjinmel-smtp/) and [GitHub](https://github.com/liewcf/enjinmel-smtp/releases/tag/v0.2.7) distribute the same ZIP. Use the attached plugin ZIP for manual installation. GitHub source archives can include development files.

- **WordPress.org** SVN revision `3889419`, [tag 0.2.7](https://plugins.svn.wordpress.org/enjinmel-smtp/tags/0.2.7/)
- **GitHub** Immutable tag `v0.2.7` at [`f3493b0`](https://github.com/liewcf/enjinmel-smtp/commit/f3493b0ec07879ae810b62a0852ebf08f939d987)
- **Published ZIP** `dist/releases/0.2.7/enjinmel-smtp.0.2.7.zip` (36,017 bytes, 13 files)
- **Published SHA-256** `ef8d1a74a1dc5daf540a3ac91ac5cd9f72a045c11edc29e573d54d5935980c81`
- **Tested release candidate (RC2)** `dist/candidates/0.2.7-rc2/enjinmel-smtp-0.2.7.zip` (35,624 bytes). Built from `47f1386` with the FAQ change in `readme.txt`. The other 12 files match the December 20 ZIP.
- **RC2 SHA-256** `fde959033b3c3456fb0bf55082285874a3775c0a34d332107f9ba48298d6246b`
- **December 20 candidate** `dist/candidates/0.2.7/enjinmel-smtp-0.2.7.zip` from `3240308`. SHA-256 `a161dd4f8ea99e7a0b9478fcb4478ec8c0b4be41cda9e8f85d3ab81fc401e6bc`. Keep for comparison only.

- **Upgrade source** EnjinMel SMTP `0.2.5` from WordPress.org
- **Approved minimum** WordPress 5.7 and PHP 7.4
- **Prepared** 5 December 2026
- **Execution checklist** [Release tasks](todo.md)

## Outcome

All 13 files matched RC2, the [WordPress.org checksums](https://downloads.wordpress.org/plugin-checksums/enjinmel-smtp/0.2.7.json), and the GitHub tag. WordPress.org repackaged the files, so the candidate and published ZIPs have different checksums. RC2 passed fresh installation, upgrade from 0.2.5, and [one real delivery](todo.md#8-verify-real-enginemailer-delivery). See the [verification log](../docs/CHANGELOG_WORK.md#2026-12-24).

## Starting evidence

- The local patch passed 53 tests and 170 assertions on WordPress 7.2 RC5 with PHP 8.4.28. Coding standards, PHP and JavaScript syntax, and Composer validation passed. The earlier Cloud run reported the same suite result on PHP 7.4 and 8.0–8.6, plus a browser smoke test with mocked Enginemailer responses.
- WordPress 7.1.5 passed the local settings, mocked mail, and browser CSV smoke tests. WordPress 7.2 final was released on 8 December and passed the local PHP matrix and CSV browser smoke test on 10 December. [WordPress release archive](https://wordpress.org/download/releases/)
- A dry run of the PHPUnit setup on WordPress 7.1.5 passed 53 tests and 170 assertions on both PHP 7.4.33 and 8.4.28 with the updated lockfile. Following the final WordPress 7.2 tests, `readme.txt` declares `Tested up to: 7.2`.
- WordPress 5.7 with PHP 7.4.33 passed local activation, mocked Enginemailer routing through `wp_mail()`, and filtered CSV export. WordPress 5.7 introduced `pre_wp_mail`, which the plugin uses to route email. The local metadata now declares the approved minimum. [WordPress hook reference](https://developer.wordpress.org/reference/hooks/pre_wp_mail/)
- The updated local Composer lockfile cleared the three development-tool advisories. Fresh installs and lint passed on PHP 7.4.33 and 8.6.0. The audit still lists two abandoned development dependencies and found no runtime packages.

## Order of work

| Phase | Tasks | Exit condition |
| --- | --- | --- |
| Local checks complete | [1. Minimum WordPress](todo.md#1-verify-the-wordpress-support-floor), [2. Toolchain](todo.md#2-clear-development-toolchain-advisories), [3. Stable smoke test](todo.md#3-smoke-test-current-stable-wordpress) | WordPress 5.7 is verified and recorded. Toolchain and current-stable smoke checks passed. |
| Final compatibility and metadata complete | [4. WordPress 7.2 final](todo.md#4-rerun-compatibility-on-wordpress-72-final), [5. Release metadata](todo.md#5-align-release-metadata) | The 0.2.7 metadata retains the verified minimums and WordPress 7.2 support. |
| Package and delivery checks complete | [6. Package and inspect](todo.md#6-build-and-check-the-exact-zip), [7. Install and upgrade](todo.md#7-test-fresh-install-and-upgrade), [8. Real delivery](todo.md#8-verify-real-enginemailer-delivery) | RC2 passed all three checks. The inbox receipt matched the plugin log. |

## Release decision

The maintainer accepted the [inline image limitation](../RELEASE-NOTES-v0.2.7.md#known-limitation-for-inline-images) for 0.2.7 only. The FAQ and release notes describe it. The maintainer separately approved the delivery test and publication on each service. The [release checklist](todo.md#final-checkpoint) is complete.

## Checks for future releases

- Use disposable WordPress sites, test data, and a pre-upgrade database snapshot for rollback tests. Keep the verified WordPress.org 0.2.5 ZIP and the archived 0.2.6 build for comparison. See the [earlier install and upgrade checks](todo.md#7-test-fresh-install-and-upgrade).
- Record the revision, ZIP checksum, WordPress and PHP versions, test results, and outstanding approvals. For each missing check, record the reason and next action. Hold publication until required compatibility and package checks pass and any serious security or data integrity issues are resolved.
- Stop at a local release recommendation unless the maintainer approves the next step. Real email, support policy changes, Git commits or pushes, SVN writes, tags, and publication each need explicit approval.

## Package and release guidance

1. To check the published ZIP, run `(cd dist/releases/0.2.7 && shasum -a 256 -c SHA256SUMS && shasum -a 256 enjinmel-smtp.0.2.7.zip && unzip -t enjinmel-smtp.0.2.7.zip)`. Compare the ZIP hash with the published SHA-256 above. To check RC2, use its own directory, filename, and checksum. Extract the ZIP into an empty temporary directory. Compare the complete file list with the matching `manifest.sha256`. Copy that manifest beside the extracted `enjinmel-smtp/` folder and run `shasum -a 256 -c manifest.sha256` there. Stop on any difference.
2. For a new build, use Pressship in a clean copy of the reviewed commit. Include only the approved plugin files. Keep the runtime CSS and JavaScript. Exclude development files, ZIPs, directory artwork, `SECURITY.md`, and local Subversion (SVN) data. Store each new build separately and repeat [package and upgrade checks](todo.md#6-build-and-check-the-exact-zip) if the package changes.
3. Preview the WordPress.org update with `npx pressship publish . --release --dry-run` from the verified plugin directory. Pressship 0.2.2 prints a command plan only. Check the slug, version, and actual file list separately against current SVN trunk and tags. Complete the delivery check and obtain explicit approval before writing to SVN. Verify the published version and compare every file in the WordPress.org download with the tested contents. Record the official ZIP checksum separately.
4. With approval, create a GitHub draft release for a reviewed commit that matches every packaged file, including the FAQ. Attach the verified WordPress.org ZIP and compare its SHA-256 with the uploaded asset. Obtain explicit approval before publishing. After publication, confirm the tag commit and immutable status. Verify the release and asset with `gh release verify` and `gh release verify-asset`. Fix a published package with a new version.
