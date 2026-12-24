---
title: Work Changelog
description: Dated notes on changed files, deliverables, tooling, checks, and verification.
doc_type: work_log
status: active
created: 2026-07-03
updated: 2026-12-25
tags:
  - project-memory
  - changelog
  - work-log
  - verification
audience:
  - agent
  - maintainer
related:
  - PROJECT_CONTEXT.md
  - DECISIONS.md
  - TASKS.md
---

# Work Changelog

## 2026-12-25

### Local release records

- Verified a complete backup by restoring it separately. Fast-forwarded local `main` from `47f1386` to `f3493b0`. The release already included the installation guidance, FAQ, and inline image warning. Updated six local release records and the documentation and package indexes.
- Saved the [official ZIP and checksums](../tasks/plan.md) separately from both candidates. All 13 local plugin files matched the tag and both published downloads. This local work sent no email and made no remote changes.

## 2026-12-24

### Delivery and publication

- The authorized [RC2 test email](../tasks/todo.md#8-verify-real-enginemailer-delivery) reached the inbox seven seconds after the plugin logged it as sent.
- Published EnjinMel SMTP 0.2.7 on WordPress.org in SVN revision `3889419`. Trunk and [the version tag](https://plugins.svn.wordpress.org/enjinmel-smtp/tags/0.2.7/) matched all 13 RC2 files. The directory artwork and 0.2.5 tag stayed unchanged. In isolated checks, WordPress 7.2 offered 0.2.7 to installations running 0.2.5 and no update to those running 0.2.7.
- Published [immutable v0.2.7](https://github.com/liewcf/enjinmel-smtp/releases/tag/v0.2.7) at `f3493b0`. GitHub verified the release and asset. The attached ZIP matched the WordPress.org download byte for byte.

### Candidate checks before publication

- Documented the accepted inline image limitation in `readme.txt` and the 0.2.7 release notes. Only the readme changed inside the [RC2 ZIP](../tasks/plan.md). Preserved the December 20 candidate.
- Verified all 13 installed files on two disposable WordPress 7.2 sites with PHP 8.4.28 and MySQL 8.4.11. The upgrade from WordPress.org 0.2.5 kept the plugin active and preserved the full settings, encrypted test value, and 20 log rows. Both versions omitted the inline image and kept the ordinary attachment in simulated requests.
- The filtered export returned 13 matching rows. The invalid nonce and subscriber checks both blocked downloads. Isolated Chrome checked the controls using sanitized admin markup and the packaged scripts. WordPress update checks warned about blocked outbound requests.
- Pressship 0.2.2 reported no local readme issues. The wrapper flagged unparsed WP-CLI output. WP-CLI emitted PHP 8.6 deprecation notices. On PHP 8.4, Plugin Check 2.2.0 passed in both update and new plugin modes. The remote readme validator did not run.
- The WordPress.org dry run printed a plan for `tags/0.2.7`. An independent comparison with SVN trunk found 10 changed files, three unchanged files, and four removed copies of directory artwork. The dry run sent no email and made no SVN changes.

### Initial local backup and package review

- Backed up the checkout, SVN working copy, ZIPs, and test evidence. Verified a separate restore. Fast-forwarded `main` from `3240308` to `47f1386`. Only `SECURITY.md` changed upstream.
- Preserved the [December 20 ZIP](../tasks/plan.md) and its checksums. All 13 files in that ZIP matched both commits. Archived the earlier ZIPs and updated the release guidance. The former root ZIP lacked `assets/js/settings.js` and differed from WordPress.org in six other files. The former `dist/enjinmel-smtp.zip` matched all 17 published files.
- This initial review left plugin code unchanged and involved no sends or publication.

## 2026-12-20

- The 0.2.7 suite passed on WordPress 7.2 with PHP 7.4 and 8.0 through 8.6 (81 tests and 394 assertions per version). Package checks, fresh installation, upgrade from 0.2.5, and browser checks passed with simulated email. Inline images remained missing in both versions.

## 2026-12-18

- Fixed whitespace splitting in plain recipient strings. The new regression test failed before the correction. With outbound networking blocked on WordPress 7.0, PHP 8.4 and MySQL 8.4, both fixes passed 20 focused tests (211 assertions) and the full suite (81 tests, 394 assertions). PHPCS, PHP lint and diff checks passed.

- Updated the API client and its unit tests. Oversized sets now return `enjinmel_attachments_too_large` before dispatch. Preserved the single-file error. Four regression cases failed on the previous client and passed after the change. The exact limit passed. With outbound networking blocked, WordPress 7.0 on PHP 8.4 and MySQL 8.4 passed 17 focused tests (185 assertions) and all 80 tests (388 assertions). PHPCS, PHP lint and diff checks passed.
- Standalone PHP 8.6 probe with mocked HTTP and six references to one 4 MiB file exhausted a 64 MiB limit during JSON encoding before the fix (68.08 MiB peak with 128 MiB available). The fixed client rejected the set at 4 MiB peak on PHP 8.6 and 6 MiB on PHP 7.4.33. One 4 MiB file reached the mock on both. These peaks exclude a full WordPress bootstrap. No live delivery.

- Changed recipient parsing in `includes/class-enjinmel-smtp-api-client.php`. Six checks failed before the fix. The mock transport received invalid addresses and both the payload and log showed rewritten mailboxes. API client, logging and integration tests cover malformed and Unicode domains, combined mailboxes in one array entry, quoted names, plus tags, duplicates and mixed To, Cc and Bcc lists.
- With external networking disabled, the focused tests passed (14 tests, 183 assertions) and the full suite passed (75 tests, 366 assertions) on WordPress 7.0, PHP 8.4 and MySQL 8.4. PHPCS and PHP lint passed. No live delivery or packaging.

- Updated the mail filter in `enjinmel-smtp.php` to return `false` on failure. The settings page captures the matching error during the test send and removes its listener in `finally`. The settings script displays JSON error messages as text even on HTTP 500.
- Added regression coverage in the API client, AJAX handler, and logging tests. Nine checks failed before the fix, including the WordPress password reset test. The full suite passed on WordPress 7.2, MySQL 8.4.11, and PHP 7.4.33 and 8.4.28 (71 tests and 310 assertions each). PHPCS, PHP lint, JavaScript syntax, and a Node check of the HTTP 500 message and fallback passed.
- With outbound traffic blocked, WordPress 5.7 on PHP 7.4.33 and the mail paths in Contact Form 7 6.2.6 and WooCommerce 10.9.1 and 11.1.0 on WordPress 7.2 with PHP 8.4.28 returned `false` and fired one failure hook for missing configuration. These checks exercised mail calls only. The full PHP matrix, browser checks, packaging, and live delivery remain pending for this revision.

## 2026-12-12

- Reviewed local `0.2.6` against WordPress 7.2 Core and the matching `wordpress-develop` 7.2.0 test library. The baseline passed 53 tests and 170 assertions on PHP 8.4.28. New tests reproduced extra recipients from email-like display names, ignored logging opt-outs, repeated cron writes, a dropped search for `0`, and recursive settings migration. Mock responses also confirmed that echoed API keys reached failure details.
- Updated the bootstrap and five classes in `includes/`. The API client and logger now use the same recipient parser. The client preserves named and newline-separated attachments, prevents redirects, and redacts echoed keys in provider errors. The settings form submits an explicit zero when unchecked. The sanitizer reads stored settings without restarting migration. Cleanup and key reads avoid repeated writes. The log list and CSV share filters and a stable order. A simulated database error in batch two returned HTTP 500 with no partial CSV. Quoted names with commas and escaped quotes passed mocked delivery tests.
- Added tests in `tests/unit/` for the API client, activation, settings, and logging. PHPUnit passed 61 tests and 195 assertions each on PHP 7.4.33, 8.4.28, and 8.6.0. PHPCS and Composer validation passed. Plugin Check 2.2.0 reported no errors. Composer’s locked audit found no advisories and exited with code 1 for two abandoned development packages (`sebastian/code-unit` and `sebastian/code-unit-reverse-lookup`). The lockfile contains no runtime packages.
- WordPress 5.7 with PHP 7.4 and WordPress 7.2 with PHP 8.4 passed mocked mail, error, attachment, stored-key migration, and logging checks. Calling `enjinmel_smtp_activate()` directly on WordPress 7.2 preserved all 10,000 synthetic rows. A temporary 13-file package passed a fresh install and a separate upgrade from the local 0.2.5 tag. The fresh install saved the rendered logging control in both states. The upgrade preserved all 16 rows and settings. The installed files matched the working copy. The export handler denied invalid nonces and insufficient permissions. The authorized export returned 16 of 16 matches. WordPress update checks warned because the containers blocked external HTTP.
- Compared the December 10 ZIP with the working copy on WordPress 7.2, PHP 8.4.28, and MySQL 8.4.11. Timings below cover plugin work after WordPress loaded, excluding delivery and page rendering. Used `hrtime()`, query counts, and peak PHP memory above the starting level. Medians exclude one warm-up per operation. Mail and log inserts ran inside a transaction. CSV timing alternated both copies with output sent to `/dev/null` to exclude destination disk speed.

| Operation | Samples | Before | After | SQL statements before → after |
| --- | ---: | ---: | ---: | ---: |
| Frontend initialization | 10 | 1.88 ms | 1.03 ms | 3 → 0 |
| Initialization and admin notice | 10 | 2.23 ms | 1.58 ms | 7 → 3 |
| Mocked send with logging | 40 | 0.246 ms | 0.223 ms | 3 → 2 |
| Log insert | 40 | 0.186 ms | 0.191 ms | 2 → 2 |
| List 20 failed messages | 20 | 0.404 ms | 0.413 ms | 2 → 2 |
| Export 10,000 rows | 5 | 15.43 ms | 21.76 ms | 1 → 21 |
| Export 5,000 filtered rows | 5 | 9.71 ms | 11.61 ms | 1 → 11 |

- Frontend and admin initialization issued zero writes, down from two and three respectively. Peak extra PHP memory for the full CSV fell from 11.22 MiB to 0.80 MiB. The temporary stream uses local disk above 256 KiB and closes after download. The full and filtered exports matched all 10,000 and 5,000 expected IDs with no duplicates. More queries may cost more on remote databases.
- Bumped the candidate to `0.2.7` in the plugin header, settings script version, translation template, and WordPress readme. Updated the changelog, [draft release notes](../RELEASE-NOTES-v0.2.7.md), and release plan. The README still links to the published `0.2.5` download.
- After the bump, PHPCS passed and PHPUnit passed 61 tests and 195 assertions on WordPress 7.2 with PHP 8.4.28 and outbound mail blocked. The retained `0.2.6` ZIP still has the December 10 checksum and lacks the latest fixes. Packaging, browser checks, real delivery, and publication for `0.2.7` remain pending. See [next steps](TASKS.md#recommended-next-action).

## 2026-12-10

- Completed release plan task 4 for `4a44905`. Used the WordPress 7.2 final distribution mirror tag `7.2` (`911ec97ba04253128a0d7c90a0dad65341a33ca4`) and the matching `wordpress-develop` test library tag `7.2.0` (`790d8bafc313b3d151e7bb8f0e87749a56c2038e`). PHP 7.4.33, 8.0.30, 8.1.34, 8.2.36, 8.3.37, 8.4.28, 8.5.13, and 8.6.0 each passed 53 tests and 170 assertions with no risky tests, PHP warnings, or deprecations. PHPCS passed.
- Repeated the filtered CSV smoke test in isolated Chrome against WordPress 7.2 final and PHP 8.4.28. The page showed 10 rows and the actual download contained all 13 matches across two dates with zero extras. Search text containing `+` and `&`, status and date filtering, embedded quotes, and literal backslashes verified correctly. The test sites used an internal Docker network and disabled system mail. Task 5 and the final ZIP checks are pending.
- Completed task 5 locally for the approved `0.2.6`. Updated the plugin version, settings script version, translation template, WordPress readme, and draft release notes. The plugin version and stable tag match, the minimums remain WordPress 5.7 and PHP 7.4, and `Tested up to: 7.2` appears only in `readme.txt`. Metadata checks, PHP lint, PHPCS, and Composer validation passed. The exact published `0.2.5` README download returned HTTP 200 and passed ZIP integrity and version checks. Task 6 still needs the final `0.2.6` ZIP.
- Completed task 6. Pressship 0.2.2 built `dist/enjinmel-smtp-0.2.6.zip` from `4a44905` plus the three uncommitted package files listed in the [task 6 record](../tasks/todo.md#6-build-and-check-the-exact-zip). The 33,395-byte ZIP contains 13 runtime files and matched the working tree byte for byte. ZIP integrity, PHP and JavaScript syntax, and packaged metadata passed. SHA-256 `2ca24614302a1a0b26451177a5eb97a392f49824e0563f7eb01280ce1f63a7aa`.
- Local readme validation and WordPress.org Plugin Check 2.2.0 passed on the exact unpacked ZIP in local WordPress 7.2. Pressship's automatic SQLite download failed and was recovered by downloading the public checker dependencies directly into the disposable environment. Pressship misclassified Plugin Check's success line as an unparsed-output warning. A direct Plugin Check run exited successfully with no errors. The remote readme validator was skipped. The retained ZIP is ready for task 7.
- Completed task 7 with the exact ZIP recorded in task 6 and the official WordPress.org `0.2.5` ZIP. WordPress's local upgrader installed or replaced the plugin on two disposable WordPress 7.2 and PHP 8.4.28 sites. Both were active on `0.2.6` and their installed files matched the candidate ZIP. Upgrade preserved the sender settings, encrypted fixture credential, and all 16 original log rows. Mocked success and rejection added one `sent` and one `failed` row on each site. WordPress update checks warned about the blocked WordPress.org connection during setup. No real email was sent.
- Chrome downloaded 13 of 13 matching CSV rows with zero extras from the upgraded site, with 10 rows visible on page one. Quotes and backslashes survived, and a formula-like subject was escaped as text. An invalid-nonce administrator request returned HTTP 403 and a subscriber with a valid session nonce received `Unauthorized.` without a CSV. Real Enginemailer delivery still requires separate authorization.

## 2026-12-05

- Ran [release plan](../tasks/plan.md) tasks 1–3 against local `da8a355` using disposable Docker sites with external HTTP and system mail disabled. WordPress 5.3 and 5.7 on PHP 7.4.33 activated and exported 13 of 13 filtered rows. WordPress 5.3 skipped the Enginemailer mock and attempted the disabled local fallback. WordPress 5.7 reached the mock and logged success.
- Updated the local `composer.lock` to PHP_CodeSniffer 3.13.6, PHPCSUtils 1.2.3, WordPress Coding Standards 3.4.1, and PHPCSExtra 1.5.1. Fresh installs and lint passed on PHP 7.4.33 and 8.6.0. Composer validation passed and the audit reported zero security advisories, two existing abandoned development packages, and no runtime Composer packages.
- On WordPress 7.1.5 and PHP 8.4.28, settings saved in the browser and mocked `wp_mail()` success and rejection produced `sent` and `failed` logs. The browser export included 13 of 13 expected rows with no extras even though page one showed 10. Search punctuation, quotes, and backslashes survived the CSV round trip. No real email was sent or release action taken.
- Raised the local minimum to WordPress 5.7 in the plugin header and both readmes, and recorded the decision in the unreleased changelog and release plan.
- Prepared the remaining release work while WordPress 7.2 final was pending. The full local suite passed on stable WordPress 7.1.5 with PHP 7.4.33 and 8.4.28 using the updated lockfile. Both runs reported 53 tests and 170 assertions. Added the CSV and PHP compatibility notes to the unreleased changelog. Pointed the README download link to the official `0.2.5` ZIP and verified HTTP 200, ZIP integrity, and the installed-version header.
- Plugin Check flagged the outdated `Tested up to: 7.0` value and its duplication in the PHP header. Set `Tested up to: 7.1` in `readme.txt` and removed the duplicate. The temporary Pressship rehearsal ZIP contained 13 matching runtime files and excluded development files, local SVN files, and directory artwork. SHA-256 `b933387bacb70cd9d4091fd77f3564a86b19c0239fdd072173880b944843f98f`. Local verification of the unpacked ZIP passed. Pressship reported an unparsed-output warning for Plugin Check's success message. The remote readme validator was skipped for the local-only run. The final release ZIP still needs to be built after task 4 and the version decision.

## 2026-08-19

- Verified EnjinMel SMTP `0.2.5` against WordPress `7.1-RC4` (final 7.1 release scheduled 2026-08-19; latest stable at test time was 7.0.4).
- Research: reviewed the 7.1 field guide/dev notes surface (Icons API, speculative loading config, media library infinite scroll, jQuery UI 1.14.2, KSES `autofocus` on `dialog`); none touch the plugin's integration points (`pre_wp_mail`, WP HTTP API, Settings API, `dbDelta`, admin menus, `wp_ajax_*`).
- Test environment: Docker (OrbStack) with `wordpress:beta-php8.3` (7.1-RC4, PHP 8.3.33) and `mysql:8.4`.
- Live-site smoke tests all passed: plugin activation with `WP_DEBUG` on and zero notices/warnings in `debug.log`; log table `wp_enjinmel_smtp_logs` created on activation; settings sanitize + `v2:` encryption round-trip; settings page and Email Logs page render over HTTP with localized script data and nonces; Send Test Email AJAX flow returns the expected API-rejection error (fake key reaches the real Enginemailer endpoint and the error is surfaced through `wp_send_json_error`); failed sends logged with correct statuses; CSV export and Clear All Logs AJAX actions work.
- PHPUnit against 7.1-RC4: `51 tests, 164 assertions, 0 failures` — identical counts to the WordPress 7.0 verification. 8 tests flagged risky due to a PHP 8.2+ dynamic-property deprecation in test code only (`tests/unit/AJAX_Handler_Test.php` assigns an undeclared `$admin_user` property); not a WordPress 7.1 incompatibility and no plugin code is affected.
- Test library setup note: `wp-phpunit/wp-phpunit` has no 7.1 package yet, so the WordPress test library was built from the `wordpress-develop` `7.1` branch (`7.1-RC4-63322-src`) with `ABSPATH` pointed at the RC4 core inside the container.
- Verification run: full PHPUnit (Docker-backed), PHPCS clean, live-site HTTP/AJAX/DB probes. No code changes required.
- Fixed the test-only PHP 8.2+ dynamic-property deprecation: declared `public $admin_user;` (with PHPDoc) in `tests/unit/AJAX_Handler_Test.php`. Re-ran the full suite against WordPress 7.1-RC4/PHP 8.3: `OK (51 tests, 164 assertions)` with zero risky tests (previously 8); `--filter AJAX_Handler_Test` confirmed `OK (8 tests, 33 assertions)` with no deprecation output. `php -l` and PHPCS clean on the edited file. Test-only change; no plugin code touched.

## 2026-07-16

- Confirmed EnjinMel SMTP `0.2.5` is published on WordPress.org.
- Diagnosed absent directory artwork: display assets must be committed to the Plugin Directory SVN checkout's top-level `assets/` directory, not the plugin's `trunk/assets/` runtime directory or the release ZIP.
- Prepared and committed `assets/icon.svg`, `assets/screenshot-1.png`, and `assets/screenshot-2.png` in WordPress.org SVN revision `3609733`.
- Prepared valid PNG fallbacks and headers in the same checkout: `banner-1544x500.png` (1544x500), `banner-772x250.png` (772x250), and `icon-256x256.png` (256x256). They are staged locally but not yet committed; public banner and PNG fallback verification is therefore pending.

## 2026-07-15

- Read the 2026-07-14 manual WordPress.org review for the `0.2.5` submission. The remaining findings were two PHP-rendered settings-page `<script>` blocks and an incomplete Enginemailer external-service disclosure.
- Added `assets/js/settings.js` for the API-key visibility and Send Test Email interactions. `enjinmel-smtp.php` now enqueues it only on the plugin settings screen and localizes the AJAX URL, action, nonce, and translated strings. Removed both inline script blocks and the hidden nonce input from PHP markup.
- Added a complete `== External services ==` section to `readme.txt` covering when the Enginemailer API is contacted, the default data sent, attachment handling, purpose, and official Terms of Service and Privacy Policy links.
- Added `tests/unit/Admin_Assets_Test.php` with coverage for settings-screen-only enqueuing, localized runtime data, and script-free rendered settings markup.
- Verification: full PHPCS clean; PHP syntax clean for edited PHP and the new test; `node --check assets/js/settings.js` clean; Docker-backed WordPress 7.0/PHP 8.1/MySQL 8.4 PHPUnit run passed `51 tests, 164 assertions` with `WP_DEBUG` enabled.
- Browser verification on a clean disposable WordPress 6.9/PHP 8.1 site with `WP_DEBUG` enabled confirmed `settings.js?ver=0.2.5` loaded with HTTP 200, Show/Hide toggled the API-key field, and Send Test Email completed its AJAX flow and displayed the expected missing-API-key failure state without a JavaScript exception.
- Rebuilt and inspected `dist/enjinmel-smtp.zip`. ZIP integrity passed, no dev/hidden files were present, both cited PHP files contained no script/style tags, and the external-services section and legal links were present. Exact artifact: 205,903 bytes; SHA-256 `c2f72fd4bcfe5748476e3470f933ac6f59ea8e882f41c26e51414c53545dfd01`.
- Extracted the exact ZIP and ran `npx pressship verify` against the plugin directory. Readme validation had no findings and Plugin Check ended with `Success: Checks complete. No errors found.` The only warning was a deprecation in Pressship's bundled WP-CLI dependency, not a plugin finding.

## 2026-07-13

- Investigated the failed WordPress.org automated scan and confirmed the uploaded `dist/enjinmel-smtp.zip` was a stale 2025 archive. It contained `.gitattributes`, `.gitignore`, `Tested up to: 6.8`, and the older log-viewer SQL-warning annotations.
- Rebuilt `dist/enjinmel-smtp.zip` from commit `3d49872` using only production plugin paths under the `enjinmel-smtp/` directory.
- Verified the replacement ZIP contains no hidden files, declares `Tested up to: 7.0`, includes the justified `PluginCheck.Security.DirectDB.UnescapedDBParameter` annotations, passes `unzip -t`, and passes PHPCS.
- Extracted the exact replacement ZIP and ran `npx pressship verify` against it. Readme validation had no findings and Plugin Check reported: `Success: Checks complete. No errors found.` The only warning was a deprecation notice from Pressship's bundled WP-CLI dependency, not from the plugin.
- Replacement artifact: `dist/enjinmel-smtp.zip` (204,616 bytes; SHA-256 `10008c499904f7f9a8a1b15b9dd9d96bbb069828b7ce06d2c135fa530d9f1554`).

## 2026-07-03

- Resolved 27 WordPress.org Plugin Check warnings for the `0.2.5` submission (commit `3d49872`, pushed to `origin/main`):
  - `includes/class-enjinmel-smtp-log-viewer.php`: added `phpcs:disable`/`phpcs:enable` block around read-only `$_GET` filter/pagination reads in `get_logs()` (matching the existing `render_filters()` pattern); appended `PluginCheck.Security.DirectDB.UnescapedDBParameter` to 6 existing `phpcs:ignore` comments.
  - `enjinmel-smtp.php`: moved the `wp_mail_succeeded` `NonPrefixedHooknameFound` ignore inline onto the hookname line (the multi-line suppression was covering `do_action(` but not the flagged hookname token); appended the DirectDB code to 3 existing ignores.
  - `includes/class-enjinmel-smtp-logging.php`: appended the DirectDB code to 4 existing ignores.
  - `uninstall.php`: appended the DirectDB code to 1 existing ignore.
  - `readme.txt`: trimmed the `0.2.3` upgrade notice from 306 to 255 chars (under the 300-char limit).
  - No executable PHP logic changed; comment-only plus a readme text trim.
- Submitted `0.2.5` to WordPress.org via `npx pressship publish` (slug `enjinmel-smtp`, Plugin ID 335769, status: Awaiting Review). Used 24 `--ignore` globs to exclude dev-only files (`vendor/`, `tests/`, `specs/`, `scripts/`, `docs/`, `templates/`, `.github/`, `dist/`, `node_modules/`, `composer.json`, `composer.lock`, `phpunit.xml`, `phpcs.xml.dist`, `.phpunit.result.cache`, `.DS_Store`, `.gitattributes`, `.gitignore`, `AGENTS.md`, `CLAUDE.md`, `README.md`, `CHANGELOG.md`, `RELEASE-NOTES-*.md`, `WORDPRESS_ORG_SUBMISSION_CHECKLIST.md`). Package: 198.9 KB, 16 files.
- Repaired project memory structure: added Project Memory Metadata v1 frontmatter to all 4 `docs/*.md` memory files via the bundled `repair_metadata.py` script; deduped `PROJECT_CONTEXT.md` Development Workflow section (commands now point to `AGENTS.md`).
- Verification run: `./vendor/bin/phpcs` (clean), `php -l` on all edited PHP files (no syntax errors), `npx pressship verify .` (passed, all code-level warnings gone), `npx pressship publish . --dry-run` ("Success: Checks complete. No errors found."), `npx pressship status .` (confirmed Awaiting Review). PHPUnit could not run (no MySQL/Docker in this environment); changes were comment-only so regression risk was nil.

## 2026-05-26

- Verified the plugin against WordPress 7.0 using Docker containers for WordPress 7.0/PHP 8.3 and MySQL 8.4.
- Removed `enjinmel-smtp.php` from Composer `autoload.files` so Composer dev tools execute outside WordPress.
- Aligned test tooling to WordPress 7.0: `wp-phpunit` 7.0, PHPUnit 9.6, and PHPUnit Polyfills 4.0.
- Renamed PHPUnit tests to `*_Test.php` / `*_Test` names for reliable discovery.
- Restored legacy EngineMail compatibility helpers and metadata while keeping the current EnjinMel API payload shape.
- Hardened Send Test Email recipient validation and made table-existence checks work with both persistent and temporary tables.
- Updated `Tested up to` metadata to WordPress 7.0.
- Bumped release metadata and docs to `0.2.5` across plugin header, WordPress readme, README, changelog, POT header, docs index, and release notes.
- Verification run: Docker-backed `./vendor/bin/phpunit` against WordPress 7.0, `./vendor/bin/phpcs`, PHP syntax lint, live WP-CLI plugin activation checks, mocked `wp_mail()` success/error probes, host HTTP 200 check, and Composer audit checks.

## 2026-05-15

- Initialized project memory via `project-memory` setup.
- Created `docs/PROJECT_CONTEXT.md`, `docs/DECISIONS.md`, `docs/TASKS.md`, and `docs/CHANGELOG_WORK.md`.
- Updated/confirmed `AGENTS.md` includes the project memory maintenance requirement.
- Populated memory with verified project facts from `enjinmel-smtp.php`, `README.md`, `CHANGELOG.md`, `composer.json`, `phpcs.xml.dist`, `phpunit.xml`, `.gitattributes`, tests, specs, and recent git history.
- Fixed security scan findings:
  - `enjinmel-smtp.php` now preserves any non-null `pre_wp_mail` return value, including `WP_Error`, before sending through EnjinMel.
  - `enjinmel-smtp.php` now inserts dynamic test-email failure messages as text instead of HTML.
  - `includes/class-enjinmel-smtp-log-viewer.php` now neutralizes spreadsheet formula prefixes in CSV exports.
  - `composer.json` / `composer.lock` now use patched PHPUnit `12.5.25`.
- Added regression coverage for prior `WP_Error` preservation and CSV formula neutralization.
- Verification run: `./vendor/bin/phpunit`, filtered PHPUnit tests for both fixes, `./vendor/bin/phpcs`, PHP lint for changed PHP files, `composer audit --locked`, and `composer audit --locked --no-dev`.
- Updated `CHANGELOG.md`, `README.md`, and `readme.txt` with unreleased security-fix notes.
- Bumped release metadata and docs to `0.2.4` across plugin header, WordPress readme, README, changelog, POT header, docs index, and release notes.
- Committed and pushed the `0.2.4` security release changes to `origin/main` as `8bcc31d` (`Release 0.2.4 security fixes`).
