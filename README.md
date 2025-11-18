# Admin Team Notes

A simple dashboard widget for WordPress that allows administrators to write and save persistent plain text notes. Notes remain across sessions and page reloads, making internal team communication easier.

## Installation

1. Upload `admin-team-notes.php` to `/wp-content/plugins/`
2. Activate the plugin from the WordPress admin panel
3. Go to **Settings → Permalinks** and click **Save Changes**
4. The widget will appear on the WordPress Dashboard

## Troubleshooting

### Route Not Found Error

If you see: *"No route found matching the URL and request method"*

Try the following steps:

1. Go to **Settings → Permalinks → Save Changes**
2. Deactivate and reactivate the plugin
3. Make sure permalinks are not set to **Plain**

If still broken, use the diagnostic tool:

1. Upload `rest-api-diagnostic.php` to the WordPress root
2. Visit `https://yoursite.com/rest-api-diagnostic.php`
3. The tool will show what is wrong
4. Delete the diagnostic file after testing

For detailed guidance, see `TROUBLESHOOTING.md`.

## Features

* Plain text notes
* Auto-saves to the WordPress database
* Only visible to administrators
* Keyboard shortcut: Ctrl/Cmd + S to save
* REST API secured with nonce verification
* Debug mode included

## Usage

1. Open the **Admin Team Notes** widget on the Dashboard
2. Click **Edit** to type your note
3. Click **Save Note** or press Ctrl/Cmd + S
4. Click **Cancel** to discard changes

Notes persist when you refresh the page, log out, or navigate away.

## Requirements

* WordPress 5.0 or higher
* PHP 7.4 or higher

Note, only users with `manage_options` can view or edit notes.

## License

AGPL 3.0