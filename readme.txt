=== GSheetConnector – Fluent Forms Google Sheets Connector, Export Fluent Form Entries ===
Contributors: westerndeal, abdullah17
Donate link: https://www.paypal.me/WesternDeal
Author URL: https://www.gsheetconnector.com/
Tags: fluent forms google sheet, google sheet, forms, fluent forms, google sheets integration
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: fluentform
Stable tag: 1.1.5
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

This addon plugin helps to send your Fluent form submissions directly to your selected Google Sheet.

== Description ==

GSheetConnector for FluentForm is an addon plugin—a bridge between your [WordPress](https://wordpress.org/) based [Fluent Form](https://wordpress.org/plugins/fluentform/) forms and [Google Sheets](https://www.google.com/sheets/about/).

When a visitor submits a Fluent Form on your website, their data is also sent to your connected Google Sheet.

= 📝 Fluent Form ➜ to ✍️ Google Sheets =
Easily connect your Fluent Forms to Google Sheets without writing code. This plugin helps you avoid manual errors by guiding you through the setup of sheet names and column headers step-by-step.

= ⚡️ How to Use this Plugin =

* **Step 1: In Google Sheets**
➜ Log into your Google Account and open Google Sheets.
➜ Create a new Sheet and name it.
➜ Use or rename the default tab.
➜ Copy the Sheet Name, Sheet ID, Tab Name, and Tab ID (Refer to Screenshots)

* **Step 2: In WordPress Admin**
➜ Create or edit the Fluent Form you want to sync.
➜ Navigate to the "Google Sheets" tab.
➜ Paste the copied Sheet and Tab names and click "Save".

* **Step 3: Set up Google Sheet Columns**
➜ In Row 1 of your Google Sheet, use "date" as the first column.
➜ Use Fluent Form field names (submission tags) as headers for the remaining columns.

= 🔗 Webhooks =
Send new Fluent Form submissions to an external HTTPS URL, such as an automation service or your own application. Go to `Fluent Form > Google Sheets > Settings > Webhooks`, choose a form, enter the webhook URL, map the form fields and enable the feed. The free version supports one webhook feed.

= 📦 Feed Import and Export =
Export a feed to a JSON file and import it again, on the same site or another one. The target site needs a form with the same name and field labels.

= Important Notes =

➜ Ensure names and spellings match exactly between your Sheet and form settings. Mismatches may result in sync failure.

== Installation ==

1. Upload `gsheetsconnector-for-fluentform` to `/wp-content/plugins/`, or install via Plugins > Add New > Search.
2. Activate the plugin via the 'Plugins' screen.
3. Go to `Fluent Form > Google Sheets` and click "Get Code" to authorize and connect to Google Sheets.
4. Paste the Access Code and save.

== Screenshots ==

1. Google Sheet Integration Shown with Authentication along with Permissions.
2. How to create feeds and display the Sheet name and Tab name.
3. Entering the Field Header Names Manually in the Connected Sheet and Submitting the form.
4. General Settings.
5. Role Settings.
6. Beta features view.
7. System Status.

== Frequently Asked Questions ==

= Why isn't the data sent to the spreadsheet? Fluent Form is just spinning. =

If it spins indefinitely and doesn’t send, check:

1. Access Code is correct (see debug log)
2. Sheet or Tab name spelling is correct
3. Column headers follow the naming rules (use lowercase letters, no spaces, special characters, etc.)

= How do I get the Google Access Code? =

* Go to `Fluent Form > Google Sheets`, click "Get Code"
* Allow access via your Google account
* Copy the generated code and paste it back into the plugin settings.

= Why can't I enable a feed? =

A feed can be enabled only after its Google Sheet is connected. Click "Connect Feed" in the popup, add the sheet details on the Edit Feed page and save.

= How many webhooks can I create? =

The free version supports one webhook feed. The URL must be a public HTTPS address.

== External services ==

This plugin connects Fluent Forms with Google Sheets using Google APIs.

1. Google APIs (Sheets & Drive)
- Purpose: Send form submissions to Google Sheets.
- Data: Selected form submission data is sent. Tokens (and sheet details in Pro) are stored only in the site’s own database.
- Scopes: spreadsheets, drive.file
- Terms: https://policies.google.com/terms
- Privacy: https://policies.google.com/privacy

2. Google OAuth 2.0
- Purpose: Secure authentication with Google.
- Data: Authentication requests and tokens (stored locally).
- Terms: https://developers.google.com/terms
- Privacy: https://policies.google.com/privacy

3. GSheetConnector Auth Service
- Purpose: Facilitate Google OAuth connection.
- Data: Only site URL and plugin ID during authentication. No form data stored.
- Terms: https://www.gsheetconnector.com/terms-condition
- Privacy: https://www.gsheetconnector.com/privacy-policy

4. Webhooks (optional, configured by the site administrator)
- Purpose: Send form submissions to an external URL chosen by the site administrator.
- Data: The mapped form fields are sent to that URL on each new submission while the webhook is enabled. Sample values are sent when the webhook is tested. Nothing is sent until a webhook is set up and enabled.
- Terms and Privacy: Determined by the service that receives the data. Please review its policies before enabling the webhook.

== Changelog ==

= 1.1.5 (26-12-2026) =
* Added: Import and Export for Google Sheet feeds.
* Added: Webhooks to send form submissions to an external HTTPS URL, in JSON or WordWrap format (one webhook feed in the free version).
* Added: "Google Sheet Connection Required" popup when enabling a feed that is not connected.
* Improved: Disabled feeds now keep their normal appearance in the feeds table and send no entries, including queued retries.
* Improved: UI of the feeds table and the Google API Setting dropdown.
* Changed: GDPR Notice, "Powered by GSheetConnector" Credit and Privacy Policy Notice are now disabled by default on new installations.
* Fixed: Added missing permission checks to plugin installation and upgrade from the Extensions tab.
* Fixed: The Extensions tab now installs plugin packages from WordPress.org only.
* Fixed: Replaced the generic grey plug icon on the Freemius opt-in screen with the official GSheetConnector for FluentForm icon.

= 1.1.4 (27-11-2026) =
* Added: JetFormBuilder extension support for array-based configurations.
* Improved: System Status now clearly shows whether each required plugin is active or inactive.
* Improved: Renamed Edit Feed labels to "Google Spreadsheet Name", "Google Spreadsheet ID", "Google Spreadsheet Tab Name", and "Google Spreadsheet Tab ID" for better clarity.
* Fixed: Entries Over Time chart now correctly displays data for the last 30 days.

= 1.1.3 (31-10-2026) =
* Added: Graph functionality to the dashboard.
* Added: GDPR privacy policy branding.
* Added: Freeze Column option to showcase Pro features.
* Added: Admin notice displayed on WordPress admin pages.
* Improved: Added credential encryption and decryption support for enhanced security.
* Fixed: Manual field toggle now stays enabled after editing a feed and after migrating from the Free version.
* Fixed: Fixed an issue with Freemius redirects after plugin activation on multisite installations.

= 1.1.2 (09-10-2026) =
* Updated: Updated Freemius integration code and related files.

= 1.1.1 (05-08-2026) =
* Added: Introduced a Connected Feeds table in the Dashboard for quick feed management.
* Improved: Added WordPress debug.log logging to simplify troubleshooting.
* Improved: Displayed the spreadsheet connection status (Connected/Not Connected) in the feed list.
* Improved: Updated timestamp display to follow the WordPress timezone settings.
* Fixed: Resolved the redirect_uri_mismatch issue during Google OAuth authentication.
* Fixed: Prevented authentication tokens from failing to save when the authentication process encountered an error.
* Fixed: Corrected tab routing on the Edit Feed page to ensure the appropriate tab loads.
* Fixed: Resolved an issue where form data was not updating in the database due to incorrect array sanitization.
* Fixed: Corrected a nonce key mismatch that prevented the Edit Feed page from opening.
* Fixed: Resolved an issue where commas in text, radio button, and checkbox field values were not transferred correctly to Google Sheets.

= 1.1.0 (03-03-2026) =
* Improved: Major UI redesign for better usability and cleaner interface.
* Added: Custom database table for storing feed settings.
* Added: Migration process from post meta to the custom database table.

= 1.0.11 (22-11-2025) =
* Fixed: Responsive CSS.

= 1.0.10 (03-11-2025) =
* Fixed: Resolved an issue where entry data was missing in some cases.

= 1.0.9 (09-10-2025) =
* Updated: Lib folder compatibility changes for PHP 7.4
* Added: Debug log in System Info.
* Added: Extension tab.
* Removed: Service Account.
* Fixed: Warnings and errors reported by Plugin Check.

= 1.0.8 (27-09-2025) =
* Added: Add Freemius Integration.

= 1.0.7 =
* Fixed: Removed heredoc in Batch.php to comply with coding standards.

= 1.0.6 =
* Fixed: Update the library files to the latest google-api-php-client v2.18.3 for PHP 8.3.

= 1.0.5 =
* Fixed: update library files to resolve compatibility issue.

= 1.0.4 =
* Fixed: Warnings and errors reported by Plugin Check.

= 1.0 =
* First public release
* Integrates Fluent Form with Google Sheets
