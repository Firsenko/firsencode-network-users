# Firsencode Network Users

[![CI](https://github.com/Firsenko/firsencode-network-users/actions/workflows/ci.yml/badge.svg)](https://github.com/Firsenko/firsencode-network-users/actions/workflows/ci.yml)

A WordPress multisite plugin: every user of every site in one Network Admin table, with a role
filter, search, and a bulk action that removes users from sites (accounts are kept).

On WordPress.org: <https://wordpress.org/plugins/firsencode-network-users/>. The user documentation
is in [readme.txt](readme.txt).

## Requirements

WordPress 5.8+ multisite, PHP 7.4+. Network activation only.

## Development

```bash
composer install
composer phpcs   # WordPress Coding Standards + PHPCompatibilityWP
composer test    # PHPUnit, no WordPress needed
composer build   # dist/firsencode-network-users-<version>.zip
```

The release ZIP leaves out everything listed in `.distignore`. The version must be the same in
the plugin header, `FIRSENCODE_NETWORK_USERS_VERSION` and `Stable tag` in `readme.txt`; the build
script checks this.

### Structure

| Path | Purpose |
| --- | --- |
| `firsencode-network-users.php` | Plugin header and bootstrap (multisite only) |
| `includes/class-firsencode-network-users-query.php` | Counts users per site, then loads only the rows of the current page |
| `includes/class-firsencode-network-users-remover.php` | "Remove from site" bulk action; skips super admins and yourself |
| `includes/class-firsencode-network-users-admin.php` | Menu, bulk action handler with redirect, screen |
| `includes/class-firsencode-network-users-list-table.php` | `WP_List_Table` of site memberships |
| `includes/views/admin-page.php` | Screen template |

CI (GitHub Actions) runs PHPCS, PHPUnit on PHP 7.4–8.4, the WordPress Plugin Check and builds the ZIP.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
