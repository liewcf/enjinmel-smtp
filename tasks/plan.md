# EnjinMel SMTP local release plan

- **Baseline** `da8a355` on local `main`
- **Upgrade source** EnjinMel SMTP `0.2.5` from WordPress.org
- **Approved minimum** WordPress 5.7 and PHP 7.4
- **Prepared** 5 December 2026
- **Execution checklist** [Release tasks](todo.md)

## Outcome

Produce a tested, WordPress-installable ZIP and a local release recommendation backed by the exact ZIP's SHA-256, compatibility results, and open issues. Use disposable local WordPress sites and databases with test data. A real Enginemailer send, changes to the advertised support policy, Git commits or pushes, and WordPress.org SVN writes or publication need maintainer authorization.

## Starting evidence

- The local patch passed 53 tests and 170 assertions on WordPress 7.2 RC5 with PHP 8.4.28. Coding standards, PHP and JavaScript syntax, and Composer validation passed. The earlier Cloud run reported the same suite result on PHP 7.4 and 8.0–8.6, plus a browser smoke test with mocked Enginemailer responses.
- WordPress 7.1.5 passed the local settings, mocked mail, and browser CSV smoke tests. Core listed 8 December as its target date for 7.2 final. Check availability again before starting the final matrix. [WordPress release archive](https://wordpress.org/download/releases/) · [WordPress 7.2 schedule](https://make.wordpress.org/core/7-2/)
- A dry run of the PHPUnit setup on WordPress 7.1.5 passed 53 tests and 170 assertions on both PHP 7.4.33 and 8.4.28 with the updated lockfile. The readme now declares `Tested up to: 7.1`.
- WordPress 5.7 with PHP 7.4.33 passed local activation, mocked Enginemailer routing through `wp_mail()`, and filtered CSV export. WordPress 5.7 introduced `pre_wp_mail`, which the plugin uses to route email. The local metadata now declares the approved minimum. [WordPress hook reference](https://developer.wordpress.org/reference/hooks/pre_wp_mail/)
- The updated local Composer lockfile cleared the three development-tool advisories. Fresh installs and lint passed on PHP 7.4.33 and 8.6.0. The audit still lists two abandoned development dependencies and found no runtime packages.

## Order of work

| Phase | Tasks | Exit condition |
| --- | --- | --- |
| Local checks complete | [1. Minimum WordPress](todo.md#1-verify-the-wordpress-support-floor), [2. Toolchain](todo.md#2-clear-development-toolchain-advisories), [3. Stable smoke test](todo.md#3-smoke-test-current-stable-wordpress) | WordPress 5.7 is verified and recorded. Toolchain and current-stable smoke checks passed. |
| Validate final compatibility | [4. WordPress 7.2 final](todo.md#4-rerun-compatibility-on-wordpress-72-final), [5. Release metadata](todo.md#5-align-release-metadata) | Final compatibility evidence determines `Tested up to`, and the candidate carries the verified minimum and chosen patch version. |
| Validate the artifact | [6. Package and inspect](todo.md#6-build-and-check-the-exact-zip), [7. Install and upgrade](todo.md#7-test-fresh-install-and-upgrade), [8. Real delivery](todo.md#8-verify-real-enginemailer-delivery) | The same ZIP passes package, install, upgrade, CSV, and authorized delivery checks. |

## Release decision

- Keep the release on hold while required compatibility or package checks, or serious security or data-integrity findings, remain open. Record missing checks as pending with the reason and next action.
- `0.2.6` is the proposed patch version. The maintainer's version decision and the WordPress 7.2 final test are pending. The temporary ZIP rehearsal used the existing `0.2.5` metadata. Build and check the release ZIP after finalizing the metadata.
- Keep the tested `0.2.5` ZIP and a disposable pre-upgrade database snapshot for a rollback rehearsal if upgrade behavior changes. Recheck affected tests whenever the release ZIP changes and record the checksum of the candidate that actually passed.
- Report the candidate revision, ZIP checksum, WordPress/PHP versions, check results, and remaining approvals. Stop at a local go/no-go recommendation.
