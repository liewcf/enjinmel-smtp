# EnjinMel SMTP release tasks

> **0.2.7 is published.** All eight tasks are complete. See the [release record](plan.md) for the official ZIP and the separate RC2 checksum.

Start with the [release plan](plan.md). Use temporary test installations, synthetic logs, and mocked Enginemailer responses for the local suite and browser checks.

## 1. Verify the WordPress support floor

Verify the WordPress minimum using `wp_mail()` through the normal plugin path with a mocked Enginemailer request.

- [x] Record activation, mocked Enginemailer interception, and log export results on WordPress 5.3 and 5.7 with PHP 7.4.33. Both activated and exported 13 of 13 matching rows. WordPress 5.3 made zero Enginemailer calls and attempted the disabled local mail fallback. WordPress 5.7 reached the mock, returned success, and wrote a `sent` log entry.
- [x] Record the maintainer's decision to require WordPress 5.7 and update the plugin header, WordPress.org readme, and GitHub README.

- **Verification** Local WordPress 5.7 smoke test passed. Confirm all three declarations match the verified minimum.
- **Dependencies** None.
- **Scope** Local smoke test and compatibility metadata.

## 2. Clear development-toolchain advisories

Recheck the three affected packages. Evaluate patched versions against the PHP 7.4 dependency setup. If needed, keep lint tooling on a supported newer PHP runtime while preserving the PHP 7.4 application and test path.

- [x] Update the affected tooling. The local `composer.lock` pins PHPCSUtils 1.2.3, PHP_CodeSniffer 3.13.6, and WordPress Coding Standards 3.4.1, with PHPCSExtra 1.5.1. The audit found zero security advisories and still reports two previously abandoned PHPUnit transitive packages.
- [x] Install the updated lockfile in disposable directories on PHP 7.4.33 and 8.6.0. Both installs and lint passed. The runtime-only audit found no packages. Task 6 separately verifies the ZIP contents.

- **Verification** Run `composer audit --locked`, `composer audit --locked --no-dev`, `composer validate`, and `./vendor/bin/phpcs` with the proposed toolchain.
- **Dependencies** None.
- **Scope** Small. Typically `composer.json` and `composer.lock` if a dependency update is needed.

## 3. Smoke-test current stable WordPress

Run the patch on a disposable site using the current stable WordPress release. At planning time this was 7.1.5.

- [x] On WordPress 7.1.5 with PHP 8.4.28, load and save settings in the browser, then verify `wp_mail()` reaches the mock and logs success as `sent` and rejection as `failed`.
- [x] Filter by search text containing `+` and `&`, status, and date range. The first page showed 10 rows and the browser CSV contained all 13 expected matching rows with zero extras. Quotes and backslashes survived in the parsed download.

- **Verification** Save the tested WordPress/PHP versions, the browser smoke result, and expected versus actual CSV row counts.
- **Dependencies** None. Task 2 is required before running lint with the release toolchain.
- **Scope** Small. Disposable local site and synthetic fixtures.

### Checkpoint after tasks 1–3

- [x] Record the WordPress 5.7 minimum and the passing toolchain and current-stable smoke checks.
- [x] Confirm WordPress 7.2 final is available. WordPress.org lists it as released on 8 December 2026. [WordPress release archive](https://wordpress.org/download/releases/)

## 4. Rerun compatibility on WordPress 7.2 final

Use the final WordPress build and matching test library with an isolated test database. Repeat the claimed PHP coverage where supported.

- [x] Rehearse the PHPUnit setup on WordPress 7.1.5 with the matching `wordpress-develop` tag and updated Composer lockfile. The full suite passed on PHP 7.4.33 and 8.4.28 with 53 tests and 170 assertions each.

- [x] Run the full suite on WordPress 7.2 final. PHP 7.4.33, 8.0.30, 8.1.34, 8.2.36, 8.3.37, 8.4.28, 8.5.13, and 8.6.0 each passed 53 tests and 170 assertions.
- [x] Review the suite output and repeat the filtered CSV browser smoke test. The runs produced no failures, risky tests, PHP warnings, or deprecations. In Chrome on PHP 8.4.28, the first page showed 10 rows and the downloaded CSV contained all 13 expected rows with zero extras. Search, status, and date filters applied, and quotes and backslashes survived parsing.

- **Verification** Use the released WordPress core and the matching `wordpress-develop` tag's `tests/phpunit` as `WP_TESTS_DIR`. Set `ABSPATH` to the disposable core with a writable `wp-content/uploads`. Run `./vendor/bin/phpunit` in each isolated PHP environment. Record version pairs and counts. The patch baseline is 53 tests and 170 assertions.
- **Dependencies** Task 2, the stable smoke baseline in task 3, and WordPress 7.2 final availability.
- **Scope** Small. The current test suite and temporary matrix environments.

## 5. Align release metadata

Prepare the approved patch version and support claims based on tasks 1 and 4. Keep the README download link pointed at the published WordPress.org ZIP.

- [x] Record WordPress 5.7 as the local minimum and note the change in the unreleased changelog.
- [x] Draft the unreleased CSV and PHP compatibility changelog entries.
- [x] Update the README download target and verify the exact published WordPress.org ZIP. It returned HTTP 200, passed ZIP integrity checking, and its plugin header reports `0.2.5`.
- [x] Set `Tested up to` to 7.1 in `readme.txt` using the WordPress 7.1.5 test results. Remove the duplicate from the plugin PHP header for Plugin Check.
- [x] Match the approved `0.2.6` version and `Stable tag`, keep the WordPress 5.7 and PHP 7.4 minimums, and set `Tested up to: 7.2` in `readme.txt`. Confirm the version in the settings asset and translation template, and carry the unreleased entries into the release notes draft.
- [x] After the December 12 review, the candidate moved to `0.2.7`. The public download remained at `0.2.5` until the [0.2.7 release](../RELEASE-NOTES-v0.2.7.md) on December 24.

- **Verification** Compare the version and minimums in the plugin header and `readme.txt`. Verify `Tested up to` exists only in `readme.txt` and matches the test evidence. Check the README link and changelog in the candidate source.
- **Dependencies** Tasks 1 and 4, plus the maintainer's version decision.
- **Scope** Candidate metadata, WordPress and GitHub readmes, translation template, and release notes.

### Checkpoint after tasks 4–5

- [x] The 0.2.7 source retains the verified minimums. See task 6 for the tested package.

## 6. Build and check the exact ZIP

Build a local candidate using the repository's Pressship workflow and release exclusions. Inspect the exact ZIP and retain the verified copy for task 7.

- [x] Rehearse local packaging with the 0.2.5 metadata. The temporary ZIP contained exactly 13 expected files under `enjinmel-smtp`, matched their working-tree contents, and passed ZIP integrity checking.
- [x] Verify the unpacked rehearsal ZIP locally. Readme checks found no issues and Plugin Check completed with no errors. Pressship labeled Plugin Check's success message as an unparsed-output warning.
- [x] Verify the exact local `dist/archive/enjinmel-smtp-0.2.6.zip` contains the 13 expected files under `enjinmel-smtp`. The files match the candidate working tree byte for byte. ZIP integrity, PHP and JavaScript syntax, and packaged metadata passed. Development files, local SVN copies, and Plugin Directory artwork are excluded.
- [x] Verify the unpacked ZIP with Pressship 0.2.2 and WordPress.org Plugin Check 2.2.0 on local WordPress 7.2. Local readme validation and the direct Plugin Check run found no issues. Pressship labeled Plugin Check's success message as an unparsed-output warning. The remote readme validator was skipped for the local-only check.

- [x] Verify the [December 20 ZIP and checksum](plan.md). On December 20, all 13 files matched `3240308`. Local readme validation and direct Plugin Check passed. Pressship reported an unparsed success message.

- [x] On December 24, verified the revised 0.2.7 ZIP against the [recorded checksum](plan.md). Only `readme.txt` changed. Pressship previewed `tags/0.2.7` without writing to SVN. See the [validation results](../docs/CHANGELOG_WORK.md#2026-12-24).

- **0.2.6 source** `4a44905` plus the uncommitted `0.2.6` changes to `enjinmel-smtp.php`, `readme.txt`, and `languages/enjinmel-smtp.pot`.
- **0.2.6 ZIP** `dist/archive/enjinmel-smtp-0.2.6.zip`, 33,395 bytes. SHA-256 `2ca24614302a1a0b26451177a5eb97a392f49824e0563f7eb01280ce1f63a7aa`.

- **Verification** Run `npx pressship pack` with a temporary `--output-dir` and the release exclusions. Inspect `unzip -l` output and run `npx pressship verify` on the unpacked plugin. Use `--skip-readme-validator` for local-only runs. This keeps local readme validation and Plugin Check enabled. [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- **Dependencies** Tasks 2 and 5.
- **Scope** Local packaging, unpacked verification, and the retained candidate ZIP.

## 7. Test fresh install and upgrade

Install the checked ZIP on one disposable site. On a second site, upgrade the published `0.2.5` plugin with representative settings and synthetic email logs already in place.

- [x] Install the exact task 6 ZIP on a fresh WordPress 7.2 site and upgrade a separate site from the published `0.2.5` ZIP using the WordPress upgrader. Both sites show active `0.2.6`, and all 13 installed files match the candidate ZIP. The upgrade preserved sender settings, the encrypted test credential, and all 16 existing log rows. On both sites, mocked `wp_mail()` success and rejection wrote the expected `sent` and `failed` entries.
- [x] Verify in Chrome that the upgraded site's CSV contains all 13 matching rows with zero extras despite a 10-row first page. Search, status, and date filters applied. A formula-like subject was escaped as text, and embedded quotes and backslashes survived. An admin request with an invalid nonce returned HTTP 403. A subscriber with a valid session nonce received `Unauthorized.` and no download.

- [x] Repeat the fresh install, upgrade, and browser checks with 0.2.7. On December 20, both installations matched the 13 files. The upgrade from 0.2.5 preserved settings and all 18 existing test log entries. Mocked delivery and browser checks passed.

- [x] On December 24, verified the revised candidate on fresh and upgraded WordPress 7.2 sites. The upgrade preserved settings and all 20 test rows, including two from simulated sends.

- **0.2.6 evidence** WordPress 7.2, PHP 8.4.28, and candidate SHA-256 `2ca24614302a1a0b26451177a5eb97a392f49824e0563f7eb01280ce1f63a7aa`. The install and upgrade used disposable sites with external HTTP and system mail blocked. WordPress update checks warned about the blocked WordPress.org connection during setup.

- **Verification** Capture before-and-after settings and log counts without recording the credential. Record the browser smoke and access-control results against the ZIP SHA-256.
- **Dependencies** Task 6.
- **Scope** Small. Two disposable local sites and synthetic fixtures.

## 8. Verify real Enginemailer delivery

- [x] On December 24, 2026, one authorized send from a disposable installation of [RC2](plan.md) reached the controlled inbox. The plugin logged `sent` at 09:14:03 UTC with no error. The message arrived at 09:14:10 UTC. The recipient and subject matched the log.

Any further send requires separate permission for the test, credential use, and recipient.

### Final checkpoint

- [x] RC2 passed the release checks. The maintainer accepted the documented [inline image limitation](../RELEASE-NOTES-v0.2.7.md#known-limitation-for-inline-images) for this version.
- [x] Verified the WordPress.org listing and SVN tag. In an isolated check, WordPress 7.2 offered 0.2.7 to installations running 0.2.5.
- [x] Verified the immutable GitHub release and attached ZIP. All 13 published files match RC2. See the [release record](plan.md) and [verification results](../docs/CHANGELOG_WORK.md#2026-12-24).
