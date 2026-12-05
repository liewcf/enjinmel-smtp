# EnjinMel SMTP release tasks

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
- [ ] Check that WordPress 7.2 final is available before starting task 4. The official release archive still listed 7.1.5 on 5 December 2026. The scheduled target is 8 December. [WordPress release archive](https://wordpress.org/download/releases/) · [WordPress 7.2 schedule](https://make.wordpress.org/core/7-2/)

## 4. Rerun compatibility on WordPress 7.2 final

Use the final WordPress build and matching test library with an isolated test database. Repeat the claimed PHP coverage where supported.

- [x] Rehearse the PHPUnit setup on WordPress 7.1.5 with the matching `wordpress-develop` tag and updated Composer lockfile. The full suite passed on PHP 7.4.33 and 8.4.28 with 53 tests and 170 assertions each.

- [ ] Run the full suite on PHP 7.4 and 8.0–8.6, or record exactly which combinations could be tested and agree on any revised coverage before making the release claim.
- [ ] Review the suite output for failures, risky tests, and plugin warnings or deprecations. Repeat the filtered CSV browser smoke test on 7.2 final.

- **Verification** Use the released WordPress core and the matching `wordpress-develop` tag's `tests/phpunit` as `WP_TESTS_DIR`. Set `ABSPATH` to the disposable core with a writable `wp-content/uploads`. Run `./vendor/bin/phpunit` in each isolated PHP environment. Record version pairs and counts. The patch baseline is 53 tests and 170 assertions.
- **Dependencies** Task 2, the stable smoke baseline in task 3, and WordPress 7.2 final availability.
- **Scope** Small. The current test suite and temporary matrix environments.

## 5. Align release metadata

Prepare the approved patch version and support claims based on tasks 1 and 4. Keep the README download link pointed at the published WordPress.org ZIP.

- [x] Record WordPress 5.7 as the local minimum and note the change in the unreleased changelog.
- [x] Draft the unreleased CSV and PHP compatibility changelog entries.
- [x] Update the README download target and verify the exact published WordPress.org ZIP. It returned HTTP 200, passed ZIP integrity checking, and its plugin header reports `0.2.5`.
- [x] Set `Tested up to` to 7.1 in `readme.txt` using the WordPress 7.1.5 test results. Remove the duplicate from the plugin PHP header for Plugin Check.
- [ ] Match the approved plugin version, `Stable tag`, and PHP minimum wherever documented. Set `Tested up to` in `readme.txt` after task 4 and carry the unreleased entries into the release notes.

- **Verification** Compare the version and minimums in the plugin header and `readme.txt`. Verify `Tested up to` exists only in `readme.txt` and matches the test evidence. Check the README link and changelog in the candidate source.
- **Dependencies** Tasks 1 and 4, plus the maintainer's version decision.
- **Scope** Medium. `enjinmel-smtp.php`, `readme.txt`, `README.md`, and `CHANGELOG.md`.

### Checkpoint after tasks 4–5

- [ ] The candidate source has the approved metadata, full verification results, and no unresolved release-blocking finding.

## 6. Build and check the exact ZIP

Build a local candidate using the repository's Pressship workflow and release exclusions. Save the ZIP in a temporary path and unpack the same file for inspection.

- [x] Rehearse local packaging with the current metadata. The temporary ZIP contained exactly 13 expected files under `enjinmel-smtp`, matched their working-tree contents, and passed ZIP integrity checking.
- [x] Verify the unpacked rehearsal ZIP locally. Readme checks found no issues and Plugin Check completed with no errors. Pressship labeled Plugin Check's success message as an unparsed-output warning.
- [ ] Confirm the finalized ZIP has the `enjinmel-smtp` directory, required runtime files and assets, and `readme.txt`. In addition to the repository's documented development exclusions, exclude `tasks/**`, `.pressship-svn/**`, and `assets/images/**` so planning files, local SVN copies, and Plugin Directory artwork stay outside the runtime ZIP.
- [ ] Run WordPress.org Plugin Check on the exact package or its unpacked contents. Record the candidate source revision, ZIP SHA-256, and any unresolved finding.

- **Verification** Run `npx pressship pack` with a temporary `--output-dir` and the release exclusions. Inspect `unzip -l` output and run `npx pressship verify` on the unpacked plugin. Use `--skip-readme-validator` for local-only runs. This keeps local readme validation and Plugin Check enabled. [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- **Dependencies** Tasks 2 and 5.
- **Scope** Small. Temporary ZIP and verification output.

## 7. Test fresh install and upgrade

Install the checked ZIP on one disposable site. On a second site, upgrade the published `0.2.5` plugin with representative settings and synthetic email logs already in place.

- [ ] Confirm both sites activate and show the candidate version. Confirm the upgrade preserves the configured sender, stored test credential, and existing logs, and that `wp_mail()` still reaches the mocked Enginemailer API.
- [ ] Confirm CSV filters, matching row counts across pages, and spreadsheet formula protection in the downloaded file. Confirm a non-admin user and an invalid nonce cannot download logs.

- **Verification** Capture before-and-after settings and log counts without recording the credential. Record the browser smoke and access-control results against the ZIP SHA-256.
- **Dependencies** Task 6.
- **Scope** Small. Two disposable local sites and synthetic fixtures.

## 8. Verify real Enginemailer delivery

Run one authorized send from the installed candidate on a disposable local site to a controlled inbox using approved test credentials.

- [ ] Confirm the inbox receives the message and the plugin logs a matching successful delivery.

- **Verification** Record the test time, candidate checksum, inbox receipt, and plugin log outcome. Leave the item pending if the send, credentials, or network route is unavailable.
- **Dependencies** Task 7 and explicit permission for the send and test credential use.
- **Scope** Small. One controlled email and its log entry.

### Final checkpoint

- [ ] Record pass, fail, or pending for each check and identify the exact tested ZIP. Summarize any outstanding issue or owner decision and give a local go/no-go recommendation.
