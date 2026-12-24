---
title: Project Context
description: Stable project facts, structure, workflows, resources, and constraints.
doc_type: context
status: stable
created: 2026-07-03
updated: 2026-12-25
tags:
  - project-memory
  - context
  - durable-knowledge
audience:
  - agent
  - maintainer
related:
  - DECISIONS.md
  - TASKS.md
  - CHANGELOG_WORK.md
---

# Project Context

## Overview

- Project purpose: WordPress plugin that intercepts `wp_mail()` and sends mail through the Enginemailer REST API for EnjinMel SMTP.
- Primary users: WordPress site owners/admins who need transactional email delivery via Enginemailer; future maintainers preparing WordPress.org-compatible releases.
- [WordPress.org](https://wordpress.org/plugins/enjinmel-smtp/) distributes stable releases and updates (plugin ID `335769`, slug `enjinmel-smtp`). GitHub `main` holds development code. The immutable [v0.2.7 release](https://github.com/liewcf/enjinmel-smtp/releases/tag/v0.2.7) includes the WordPress.org ZIP. See [current tasks](TASKS.md) for release status.

## Architecture

- In `enjinmel-smtp.php`, EnjinMel returns `true` or `false` for its own sends and passes earlier non-null `pre_wp_mail` results through unchanged. The API client returns an array or `WP_Error` internally. Integrations receive failure details through `wp_mail_failed`.
- Core classes live in `includes/`:
  - `EnjinMel_SMTP_API_Client` normalizes `wp_mail()` arguments and builds/sends REST payloads.
  - Delivery and logging share `parse_addresses()`. It splits strings on commas outside quoted names, validates original mailboxes with `is_email()`, skips invalid entries and removes duplicates. Each recipient array element represents one mailbox.
  - The client checks a combined 5,242,880 raw bytes across disk and in-memory attachments before encoding. It counts repeated files each time and bounds file reads by the remaining budget plus one byte to detect growth.
  - `EnjinMel_SMTP_Encryption` encrypts/decrypts stored API keys.
  - `EnjinMel_SMTP_Settings_Page` owns admin settings and test email AJAX flow.
  - `EnjinMel_SMTP_Logging` records mail results when logging is enabled and schedules daily cleanup only when missing.
  - `EnjinMel_SMTP_Log_Viewer` uses the same filters and sort order for the log list and CSV export. The export reads 500 rows per batch, ordered by timestamp and ID.
- The plugin is not namespaced. New functions use the `enjinmel_smtp_` prefix; legacy EngineMail/Enginemailer naming may appear for compatibility.
- Runtime data includes the WordPress option key `enjinmel_smtp_settings` and log table name from `enjinmel_smtp_log_table_name()`.
- Settings-page interactions are implemented in `assets/js/settings.js`, enqueued only on the EnjinMel settings screen, with AJAX configuration and translated strings supplied by WordPress.
- EnjinMel SMTP 0.2.7 omits images supplied through the `$embeds` argument of `wp_mail()`. The HTML retains the `cid:` reference. A sent log entry does not confirm that a recipient can see the image. Ordinary attachments use a separate path.

## Development Workflow

- Dev tooling: Composer (dev dependencies only; no runtime deps). Run commands via `vendor/bin/`.
- Coding standards: WordPress Coding Standards configured in `phpcs.xml.dist`.
- Test stack: PHPUnit `^9.6` with unit and integration suites (`phpunit.xml`); WordPress 7.0 testing uses `wp-phpunit` `^7.0` and PHPUnit Polyfills `^4.0`.
- Test bootstrap: `tests/bootstrap.php` reads `WP_TESTS_DIR`, falling back to `/tmp/wordpress-tests-lib` on macOS.
- Optional local WP environment: `@wordpress/env` (`wp-env`) is documented in the README.
- Follow the [release plan](../tasks/plan.md) for Pressship packaging and immutable GitHub releases. Keep official ZIPs in `dist/releases/`, tested candidates in `dist/candidates/`, and older builds in `dist/archive/`. Git ignores all three directories.
- WordPress.org display assets are not part of the release ZIP. In the Plugin Directory SVN checkout, add them to the top-level `assets/` directory beside `trunk` and `tags`, using the documented filenames (for example, `banner-772x250.png`, `banner-1544x500.png`, `icon-256x256.png`, `icon.svg`, and `screenshot-1.png`).
- Feature planning files/scripts live under `specs/`, `scripts/`, and `templates/`.
- See `AGENTS.md` for local lint and test commands.

## Constraints

- Target PHP compatibility is 7.4+; avoid newer PHP syntax.
- The local plugin header and WordPress readme declare `Requires at least: 5.7` and `Requires PHP: 7.4`. The WordPress 5.7 minimum matches the introduction of `pre_wp_mail` and the verified local smoke test. `Tested up to: 7.2` appears only in `readme.txt` and is backed by the WordPress 7.2 final checks.
- Follow WordPress Coding Standards and the security guidance in `AGENTS.md`.
- Use WordPress APIs for HTTP, options, sanitization, escaping, admin actions, and database access where applicable.
- Do not store secrets, API keys, credentials, database dumps, or sensitive personal data in project memory.
- Preserve backward compatibility for core `wp_mail_*` hooks and any legacy `enginemail_*` identifiers that tests or upgrade paths depend on.
