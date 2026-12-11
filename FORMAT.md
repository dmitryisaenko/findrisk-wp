# The data of IDV-Works Site Risk Check, format 1

This is what the plugin shows under "Show all the data", saves as `idvworks-site-risk-check.json`, and sends when asked to. It is
one JSON object in UTF-8. What the plugin concludes from it (the list of problems) is **not** part of it.

`format` changes only when a reader of format 1 could no longer read the data. New fields may appear without that, so
ignore the fields you do not know.

```json
{
  "format": 1,
  "plugin": "0.2.0",
  "address": "https://example.com/",
  "collected": "2026-12-02T10:15:00Z",
  "wordpress": { "version": "7.1.5", "locale": "uk", "multisite": false },
  "server": { "php": "8.3.14", "database": "10.6.20", "mariadb": true },
  "plugins": [
    { "slug": "akismet", "name": "Akismet Anti-spam", "version": "5.3", "kind": "plugin", "active": false }
  ],
  "themes": [
    { "slug": "my-child", "name": "My Child", "version": "1.0", "parent": "twentytwentyfive", "active": true }
  ],
  "settings": {
    "debug": false, "debug_display": true, "debug_log": false, "debug_log_file": false,
    "file_editor_off": false, "updates_off": false,
    "anyone_can_register": false, "new_user_role": "subscriber", "https": true
  },
  "admins": {
    "count": 2, "named_admin": true,
    "list": [ { "login": "d***o", "created": "2024-05-17" } ]
  },
  "core_files": { "truncated": false, "files": { "wp-admin/about.php": "9e107d9d372bb6826bd81d3542a419d6" } },
  "uploads_php": { "truncated": false, "files": [ { "name": "2026/01/x.php", "empty": false } ] }
}
```

`null` means "not known". It never means "no" or "all right".

## The website

| Field | What it is |
|---|---|
| `format` | Always `1` |
| `plugin` | Version of the plugin that collected the data |
| `address` | Address of the home page |
| `collected` | When the collecting began, UTC |
| `wordpress.version` | From the file `wp-includes/version.php`: a plugin can change the variable in memory |
| `wordpress.locale` | Language of the installed package, `en_US` for the English one |
| `wordpress.multisite` | A network of websites |
| `server.php` | PHP version as PHP itself calls it, may have a suffix of the hosting |
| `server.database` | Version of the database, digits and dots only, or `null` |
| `server.mariadb` | `true` MariaDB, `false` MySQL |

## Plugins and themes

Everything that lies on the disk, switched off too. Texts are cut: `slug` and `parent` at 100 characters, `name` at 150,
`version` at 40. An empty one is `null`. The site keeps a `version` only if it starts with a digit and has nothing but
letters, digits, dots, dashes and underscores after it (`2.4.2`, `6.0-beta1`); any other (`trunk`, `v1.2`, a space)
is kept as `null`, an unknown version.

| Field | What it is |
|---|---|
| `slug` | Folder; for a plugin without a folder, its file name without `.php` |
| `kind` (plugins) | `plugin`; `mu` (must-use) and `dropin` cannot be switched off and are always `active` |
| `parent` (themes) | Folder of the parent theme, or `null` |
| `active` | For a theme: in use, by itself or as the parent of the one in use |

## Settings

| Field | What it is |
|---|---|
| `debug` | `WP_DEBUG` is on |
| `debug_display` | `WP_DEBUG_DISPLAY` is on or not set. Matters only when `debug` is on |
| `debug_log` | `WP_DEBUG_LOG` is on. The path of the log is not collected |
| `debug_log_file` | There is a file `wp-content/debug.log` |
| `file_editor_off` | `DISALLOW_FILE_EDIT` or `DISALLOW_FILE_MODS` is on |
| `updates_off` | WordPress would not install its own minor (security) releases: asked as WordPress asks it - file changes not allowed (`DISALLOW_FILE_MODS`, the `file_mod_allowed` filter), the `automatic_updater_disabled` filter with `AUTOMATIC_UPDATER_DISABLED`, then the minor releases (`WP_AUTO_UPDATE_CORE`, the `auto_update_core_minor` option, the `allow_minor_auto_core_updates` filter) |
| `anyone_can_register` | Open registration |
| `new_user_role` | The role a new user gets |
| `https` | The address of the home page begins with `https://` |

## Administrators

| Field | What it is |
|---|---|
| `count` | How many users have the role `administrator` |
| `named_admin` | One of them is called `admin` or `administrator` |
| `list` | At most 100, the newest first |
| `list[].login` | First and last character with three stars between, whatever the length. A login shorter than four characters keeps only the first |
| `list[].created` | Day the account was created |

## Files

`core_files.files` holds the PHP files of the root folder and every file of `wp-admin` and `wp-includes`: name and MD5 of
the content. `null` instead of MD5: the file is there but was not read (no rights, or bigger than 64 MB, or a copy of
`wp-config.php` such as `wp-config-old.php` or `wp-config.phps` - named, never read). It is **not** a changed file.
`wp-config.php` is never read, and links of the file system are not followed.

`uploads_php.files` holds names of PHP files in the uploads folder (`.php`, `.php5`, `.phtml`, `.phps`, `.pht`,
`.phar`). `empty`: there is no code in the file, only comments. The content of the files is not collected.

`truncated`: there were more files than the plugin takes (20 000 of WordPress, 500 000 looked through in the uploads
folder, 500 PHP files with code in the uploads folder), or a folder could not be read (`wp-admin` or `wp-includes`
missing or unreadable; the uploads folder unreadable, or a link the host does not let it follow), so the list is not
whole. A folder that is a link itself is read; links inside folders are not followed. Files with code come first in
`uploads_php.files`; files that say nothing (`empty`) follow, at most 500 of them, and never make the list truncated.

A name that is not valid UTF-8 is written as `base64:` and its bytes in base64.

## How it is sent

`POST https://findrisk.com.ua/api/inside` from the browser: the body is this JSON, the code is in the header
`X-FindRisk-Code`, no cookies. `2xx` means accepted; `403`, `404` or `410` - the code did not work; `429` - too many
attempts; anything else - not accepted. The plugin sends to no other address.
