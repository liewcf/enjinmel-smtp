# EnjinMel SMTP 0.2.7 release notes

The 0.2.7 release candidate prevents email addresses in display names from becoming extra To, Cc, or Bcc recipients. Turning off **Enable Logging** stops new entries for both successful and failed sends. Existing logs stay in place.

## Mail and settings

- Mail submissions no longer follow redirects. The plugin redacts the API key if the provider includes it in an error message.
- The plugin preserves custom attachment filenames and accepts file paths separated by newlines.
- Saving legacy settings no longer triggers repeated migration. The plugin keeps the daily cleanup schedule and avoids repeated database writes when reading encryption settings.

## Email logs

Email Logs CSV downloads include every row that matches the active filters, including matches on later pages. Exports preserve embedded quotes and literal backslashes and avoid the PHP 8.4 CSV deprecation warning.

The plugin reads 500 log entries at a time to reduce memory use. It finishes preparing the file before starting the download, so a failed query stops the export without sending an incomplete CSV.

## Compatibility

- Requires WordPress 5.7 or higher and PHP 7.4 or higher. WordPress 5.7 introduced the hook EnjinMel SMTP uses to route mail.
- Tested the mail and logging changes on WordPress 7.2 with PHP 7.4, 8.4, and 8.6 using mocked delivery.

## Development tooling

- Restored PHP 7.4 compatibility for the development dependencies and updated the test suite for newer PHP versions.
- Updated the coding standards tools to versions that address the advisories found in the earlier development lockfile.
