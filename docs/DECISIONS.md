---
title: Decisions
description: Important project, product, technical, process, or content decisions with rationale and consequences.
doc_type: decision_log
status: active
created: 2026-07-03
updated: 2026-12-25
tags:
  - project-memory
  - decisions
  - rationale
audience:
  - agent
  - maintainer
related:
  - PROJECT_CONTEXT.md
  - TASKS.md
  - CHANGELOG_WORK.md
---

# Decisions

## 2026-05-15

- Initialized standard project memory files in `docs/` and added/confirmed the `AGENTS.md` project memory requirement.
- Treat the repo as a WordPress.org-oriented plugin project: future changes should prioritize WPCS, WordPress security APIs, PHP 7.4 compatibility, and backward compatibility with `wp_mail()` behavior.
- Keep release packaging based on `git archive --worktree-attributes` unless a future release process intentionally replaces it.

## 2026-05-26

- Use the WordPress-supported PHPUnit 9 line for WordPress 7.0 plugin tests. `wp-phpunit` 7.0 still targets PHPUnit 9, so the dev stack is `phpunit/phpunit:^9.6`, `wp-phpunit/wp-phpunit:^7.0`, and `yoast/phpunit-polyfills:^4.0` rather than PHPUnit 12.

## 2026-07-03

- WordPress.org submission uses `npx pressship publish` with explicit `--ignore` globs rather than `git archive` alone. Rationale: `git archive` with `.gitattributes` `export-ignore` excludes some dev files, but tracked files like `AGENTS.md`, `CLAUDE.md`, `README.md`, `templates/`, `.gitattributes`, and `.gitignore` would still be included and flagged by Plugin Check (hidden files / application files / unexpected markdown). Pressship builds the submission zip from the working tree and runs readme validation + Plugin Check before upload. No `.pressshipignore` file exists yet; the 24 ignore globs are documented in `docs/CHANGELOG_WORK.md` (2026-07-03 entry). This partially supersedes the 2026-05-15 decision to keep release packaging based on `git archive` — `git archive` remains valid for local dist builds, but WordPress.org submission uses pressship.
- Plugin Check `DirectDB.UnescapedDBParameter` and `NonceVerification.Recommended` warnings on the log viewer/logging code are false positives and are suppressed with justified `phpcs:ignore`/`phpcs:disable` annotations rather than code changes. Rationale: the sniffer cannot trace the project-local `enjinmel_smtp_sanitize_table_name()` identifier sanitizer (MySQL placeholders cannot parameterize table names), and the `$_GET` reads in `get_logs()` are read-only list-table filter params that are sanitized and `manage_options`-gated. All write actions are nonce-protected via `check_ajax_referer`.
- The `wp_mail_succeeded` and `wp_mail_failed` hooks are intentionally fired unprefixed because they are genuine WordPress core hooks mirrored by the plugin's `pre_wp_mail` short-circuit (core never fires them when `pre_wp_mail` returns non-null). Renaming would break the plugin's own logging listeners and the integration test assertions.

## 2026-07-15

- Use one static `assets/js/settings.js` file for both settings-page interactions and enqueue it only on `toplevel_page_enjinmel_smtp`. Supply the AJAX URL, action, nonce, and translated strings with `wp_localize_script()`. Rationale: this directly addresses the manual-review requirement, avoids duplicate assets, and keeps executable JavaScript out of PHP-rendered markup.
- Keep the plugin name, slug, text domain, and version at `EnjinMel SMTP`, `enjinmel-smtp`, and `0.2.5` during the pending review. Rationale: the 2026-07-14 manual review listed only script enqueuing and external-service disclosure; changing established identifiers would add unrelated compatibility and reservation work.
- Document the default Enginemailer request data precisely in `readme.txt`, including the API key, addresses, sender, subject, body, optional identifiers, and attachment contents, together with the service's official Terms of Service and Privacy Policy links.

## 2026-12-05

- Require WordPress 5.7 for the next release. It introduced the `pre_wp_mail` hook the plugin uses for mail routing. Local smoke tests on PHP 7.4.33 confirmed successful routing through the Enginemailer mock on WordPress 5.7. WordPress 5.3 attempted the disabled local mail fallback. [WordPress hook reference](https://developer.wordpress.org/reference/hooks/pre_wp_mail/)

## 2026-12-10

- Use `0.2.6` for the local release candidate and declare `Tested up to: 7.2` in `readme.txt` based on the final compatibility tests. The README download continues to point to the published `0.2.5` package.

## 2026-12-12

- Use `0.2.7` for the reviewed source so it is distinct from the retained `0.2.6` test ZIP. Keep the published download at `0.2.5` until WordPress.org publication.

- Preserve the next scheduled cleanup on each request. Clearing the event first caused two database writes and reset the daily job to run immediately. Follow the [WordPress scheduling guidance](https://developer.wordpress.org/plugins/cron/scheduling-wp-cron-events/).
- Keep the credential format and migrate autoloaded key options only when needed. Use the WordPress autoload API where available and keep the fallback for WordPress 5.7–6.3.
- Use 500-row CSV batches. This used less memory than batches of 1,000 or 2,000 in local tests. The ID breaks ties across batches when messages share a timestamp. Complete the temporary CSV before sending headers so a failed query cannot produce a partial download.
- Preserve the plugin’s existing `WP_Error` failure contract and legacy error codes for this patch. [WordPress recommends a boolean result](https://developer.wordpress.org/reference/hooks/pre_wp_mail/). Callers that treat any truthy value as success can misread failures. Review that compatibility change separately.

## 2026-12-18

- Apply the [Enginemailer V2 attachment limit](https://enginemailer.zendesk.com/hc/en-us/articles/23132996552473-Submitting-Transactional-Emails-via-REST-API-Version-2) of 5 MB across all attachments. Keep the existing 5,242,880 raw-byte interpretation for compatibility. The guide does not specify byte units or whether Base64 overhead counts. The [service terms](https://www.enginemailer.com/legal/termsofservice) also describe a 5 MB whole-message limit, so passing this local check does not guarantee delivery.

- Validate recipient mailboxes before any character removal. `sanitize_email()` could turn an invalid address into someone else's mailbox. Keep valid recipients in mixed lists and use the existing failure path when no valid To address remains. Leave sender handling unchanged.

- Supersede the December 12 decision to return a `WP_Error` for EnjinMel failures. WordPress treated a failed password reset email as a successful send because the object evaluated to true. Return `false` after firing `wp_mail_failed` once. Keep the internal API result, error metadata, legacy codes, and earlier mail blockers unchanged.

## 2026-12-24

- Use WordPress.org for stable downloads and Git for source history. Two local ZIPs labeled 0.2.5 had different contents. Keep versioned candidates with their checksums and verify the WordPress.org files before attaching the official ZIP to a GitHub release. This supersedes the earlier guidance to distribute Git archives.
- The maintainer accepted the existing [inline image limitation](../RELEASE-NOTES-v0.2.7.md#known-limitation-for-inline-images) for 0.2.7 only. The new FAQ changed the ZIP checksum. The December 20 ZIP remains available for comparison. The revised candidate passed separate tests. A real send and each publication required separate approval.
- Compare the candidate with the WordPress.org download file by file. WordPress.org repackaged 0.2.7 without changing any of the 13 files. Keep both [ZIP checksums](../tasks/plan.md) and attach the exact WordPress.org ZIP to GitHub. Corrections to an immutable package require a new version.
