# EnjinMel SMTP 0.2.7 release notes

EnjinMel SMTP 0.2.7 prevents email addresses in display names from becoming extra To, Cc, or Bcc recipients. Turning off **Enable Logging** stops new entries for both successful and failed sends. Existing logs stay in place.

## Mail and settings

When EnjinMel fails to send an email, `wp_mail()` now returns `false`. This lets WordPress detect failed password reset emails and helps form plugins recognize send failures. When a test email fails, the settings page shows the error message if one is available.

If your integration checks the return value for a `WP_Error`, check for `false` instead. Use the `wp_mail_failed` action to get the `WP_Error` and its existing error codes.

- Mail submissions no longer follow redirects. The plugin redacts the API key if the provider includes it in an error message.
- The plugin preserves custom attachment filenames and accepts file paths separated by newlines.
- Saving legacy settings no longer triggers repeated migration. The plugin keeps the daily cleanup schedule and avoids repeated database writes when reading encryption settings.

## Known limitation for inline images

As in 0.2.5, EnjinMel SMTP keeps `cid:` references in the email but omits the images passed to `wp_mail()` through `$embeds`. A signature logo can be missing even when the log shows the message as sent. The plugin still includes regular file attachments in the request to Enginemailer.

## Email logs

Email Logs CSV downloads include every row that matches the active filters, including matches on later pages. Exports preserve embedded quotes and literal backslashes and avoid the PHP 8.4 CSV deprecation warning.

The plugin reads 500 log entries at a time to reduce memory use. It finishes preparing the file before starting the download, so a failed query stops the export without sending an incomplete CSV.

## Compatibility

- Requires WordPress 5.7 or higher and PHP 7.4 or higher. WordPress 5.7 introduced the hook EnjinMel SMTP uses to route mail.
- Tests with mocked delivery covered the updated mail and logging behavior on WordPress 7.2 with PHP 7.4 and 8.4.

## Development tooling

- Restored PHP 7.4 compatibility for the development dependencies and updated the test suite for newer PHP versions.
- Updated the coding standards tools to versions that address the advisories found in the earlier development lockfile.
