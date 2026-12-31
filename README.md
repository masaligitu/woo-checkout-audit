# woo-checkout-audit

[![CI](https://github.com/masaligitu/woo-checkout-audit/actions/workflows/ci.yml/badge.svg)](https://github.com/masaligitu/woo-checkout-audit/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)
[![Zero Dependencies](https://img.shields.io/badge/dependencies-0-brightgreen?style=flat-square)](composer.json)

A lightweight, **zero-dependency** PHP & CLI diagnostic tool to audit WooCommerce checkout bottlenecks, page-caching misconfigurations, `wp_options` autoload bloat, expired transients, and failed Action Scheduler webhooks.

---

## Audit Checks

```mermaid
flowchart LR
    A["Store Snapshot (JSON)"] --> B["CheckoutAuditor"]
    B --> C["Cache Exclusion (/cart, /checkout)"]
    B --> D["wp_options Autoload Size"]
    B --> E["Checkout DB Query Count"]
    B --> F["Expired Transients"]
    B --> G["Failed Webhook Actions"]
    B --> H["HTTPS / SSL Enforcement"]
    B --> I["HPOS Enabled"]
    C & D & E & F & G & H & I --> J["AuditReport (text / --json)"]
```

| Check | Warn | Critical |
| :--- | :--- | :--- |
| `checkout_cache_exclusion` | — | Not excluded from page caching |
| `autoload_options_size` | `> 700 KiB` | `> 1 MiB` |
| `checkout_db_queries` | `> 70` | `> 120` |
| `expired_transients` | `> 500` | — |
| `failed_webhook_actions` | `> 0` | `> 20` |
| `force_ssl_checkout` | — | HTTPS disabled |
| `hpos_enabled` | HPOS disabled | — |

---

## CLI Usage

```bash
# Human-readable output (exits 1 if any critical issue is detected)
php bin/woo-checkout-audit examples/snapshot.sample.json

# Structured JSON output for CI or monitoring pipelines
php bin/woo-checkout-audit examples/snapshot.sample.json --json
```

Sample output:

```text
[CRITICAL] checkout_cache_exclusion: Checkout, cart, or my-account routes are not explicitly excluded from full-page caching.
   -> Fix: Exclude /cart/, /checkout/, and /my-account/ plus define DONOTCACHEPAGE on checkout requests.
[CRITICAL] autoload_options_size: wp_options autoload size is 1450000 bytes (> 1 MiB).
   -> Fix: Audit largest autoloaded options and move stale plugin settings to autoload=no.
...
Summary: 1 pass, 4 warn, 2 critical
```

---

## Library Usage

```php
<?php

use WooCheckoutAudit\CheckoutAuditor;

$auditor = new CheckoutAuditor();
$report = $auditor->audit([
    'checkout_cache_excluded' => true,
    'autoload_bytes' => 320_000,
    'checkout_queries' => 42,
    'expired_transients' => 15,
    'failed_webhook_actions' => 0,
    'force_ssl_checkout' => true,
    'hpos_enabled' => true,
]);

var_dump($report->isHealthy(), $report->toArray());
```

---

## Running Tests

```bash
php tests/run.php
# or via Composer
composer test
```

---

## Known Limitations

- Evaluates an exported snapshot JSON rather than connecting directly to a live WordPress database, keeping staging/production audits read-only and safe.
- Thresholds are sensible defaults; high-volume stores may customize constants before integrating into automated alerting.

---

## Author & Contact

- **Author:** Ali Furqon (`@masaligitu`)
- **Verified AI & Cloud Credentials:** [certificate.masali.dev](https://certificate.masali.dev)
- **Email:** `masali.dev91@gmail.com`

## License

MIT (c) Ali Furqon (`@masaligitu`)
