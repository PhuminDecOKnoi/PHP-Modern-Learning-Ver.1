# Executable course labs

Run from repository root after `composer install`:

```bash
composer examples
composer check
```

- `core/`: PHP 8.5 and 8.6. Install pdo_sqlite for capstone.
- `php86/`: only PHP 8.6. Never parse these scripts on 8.5.
- Linux CI runs local socket pairs and isolated SQLite memory DB. No live services, no real personal data.
- Each lab checks its own expected invariant and fails with nonzero exit on mismatch. PHPUnit covers domain regression separately.
- ReactPHP/AMPHP and external database/storage services are optional learning exercises, not part of these smoke tests.
