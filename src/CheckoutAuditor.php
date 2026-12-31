<?php

declare(strict_types=1);

namespace WooCheckoutAudit;

/**
 * Evaluates a WooCommerce site snapshot (from WP-CLI, monitoring, or JSON export)
 * against common checkout failure modes and performance bottlenecks.
 */
final class CheckoutAuditor
{
    public const MAX_AUTOLOAD_BYTES = 1_048_576; // 1 MiB
    public const WARN_AUTOLOAD_BYTES = 716_800;  // 700 KiB
    public const MAX_CHECKOUT_QUERIES = 120;
    public const WARN_CHECKOUT_QUERIES = 70;
    public const MAX_EXPIRED_TRANSIENTS = 500;
    public const MAX_FAILED_ACTIONS = 20;

    /**
     * @param array<string, mixed> $snapshot
     */
    public function audit(array $snapshot): AuditReport
    {
        $report = new AuditReport();

        $this->checkCacheExclusion($snapshot, $report);
        $this->checkAutoloadSize($snapshot, $report);
        $this->checkCheckoutQueries($snapshot, $report);
        $this->checkExpiredTransients($snapshot, $report);
        $this->checkFailedWebhooks($snapshot, $report);
        $this->checkSsl($snapshot, $report);
        $this->checkHpos($snapshot, $report);

        return $report;
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkCacheExclusion(array $snapshot, AuditReport $report): void
    {
        $excluded = (bool) ($snapshot['checkout_cache_excluded'] ?? false);
        if (!$excluded) {
            $report->add(new Finding(
                'checkout_cache_exclusion',
                Finding::SEVERITY_CRITICAL,
                'Checkout, cart, or my-account routes are not explicitly excluded from full-page caching.',
                'Exclude /cart/, /checkout/, and /my-account/ plus define DONOTCACHEPAGE on checkout requests.',
            ));
            return;
        }

        $report->add(new Finding(
            'checkout_cache_exclusion',
            Finding::SEVERITY_PASS,
            'Checkout and cart routes are excluded from page caching.',
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkAutoloadSize(array $snapshot, AuditReport $report): void
    {
        $bytes = (int) ($snapshot['autoload_bytes'] ?? 0);
        if ($bytes > self::MAX_AUTOLOAD_BYTES) {
            $report->add(new Finding(
                'autoload_options_size',
                Finding::SEVERITY_CRITICAL,
                sprintf('wp_options autoload size is %d bytes (> 1 MiB).', $bytes),
                'Audit largest autoloaded options and move stale plugin settings to autoload=no.',
            ));
        } elseif ($bytes > self::WARN_AUTOLOAD_BYTES) {
            $report->add(new Finding(
                'autoload_options_size',
                Finding::SEVERITY_WARN,
                sprintf('wp_options autoload size is %d bytes (> 700 KiB).', $bytes),
                'Trim unused plugin options before crossing 1 MiB.',
            ));
        } else {
            $report->add(new Finding(
                'autoload_options_size',
                Finding::SEVERITY_PASS,
                sprintf('wp_options autoload size is healthy (%d bytes).', $bytes),
            ));
        }
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkCheckoutQueries(array $snapshot, AuditReport $report): void
    {
        $queries = (int) ($snapshot['checkout_queries'] ?? 0);
        if ($queries > self::MAX_CHECKOUT_QUERIES) {
            $report->add(new Finding(
                'checkout_db_queries',
                Finding::SEVERITY_CRITICAL,
                sprintf('Checkout executed %d DB queries (> %d).', $queries, self::MAX_CHECKOUT_QUERIES),
                'Profile duplicate shipping, tax, and plugin hooks on staging using Query Monitor.',
            ));
        } elseif ($queries > self::WARN_CHECKOUT_QUERIES) {
            $report->add(new Finding(
                'checkout_db_queries',
                Finding::SEVERITY_WARN,
                sprintf('Checkout executed %d DB queries (> %d).', $queries, self::WARN_CHECKOUT_QUERIES),
                'Inspect non-essential plugins loading assets or queries on checkout.',
            ));
        } else {
            $report->add(new Finding(
                'checkout_db_queries',
                Finding::SEVERITY_PASS,
                sprintf('Checkout DB query count is healthy (%d).', $queries),
            ));
        }
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkExpiredTransients(array $snapshot, AuditReport $report): void
    {
        $count = (int) ($snapshot['expired_transients'] ?? 0);
        if ($count > self::MAX_EXPIRED_TRANSIENTS) {
            $report->add(new Finding(
                'expired_transients',
                Finding::SEVERITY_WARN,
                sprintf('Found %d expired transients in wp_options.', $count),
                'Run "wp transient delete --expired" and ensure WP-Cron or system cron runs reliably.',
            ));
            return;
        }

        $report->add(new Finding(
            'expired_transients',
            Finding::SEVERITY_PASS,
            sprintf('Expired transient count is healthy (%d).', $count),
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkFailedWebhooks(array $snapshot, AuditReport $report): void
    {
        $failed = (int) ($snapshot['failed_webhook_actions'] ?? 0);
        if ($failed > self::MAX_FAILED_ACTIONS) {
            $report->add(new Finding(
                'failed_webhook_actions',
                Finding::SEVERITY_CRITICAL,
                sprintf('Action Scheduler shows %d failed webhook deliveries.', $failed),
                'Inspect Action Scheduler logs and verify downstream endpoint timeouts and idempotency keys.',
            ));
            return;
        }
        if ($failed > 0) {
            $report->add(new Finding(
                'failed_webhook_actions',
                Finding::SEVERITY_WARN,
                sprintf('Action Scheduler shows %d failed webhook delivery(ies).', $failed),
                'Review failed actions to prevent missed order updates.',
            ));
            return;
        }

        $report->add(new Finding(
            'failed_webhook_actions',
            Finding::SEVERITY_PASS,
            'No failed webhook actions detected.',
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkSsl(array $snapshot, AuditReport $report): void
    {
        $https = (bool) ($snapshot['force_ssl_checkout'] ?? true);
        if (!$https) {
            $report->add(new Finding(
                'force_ssl_checkout',
                Finding::SEVERITY_CRITICAL,
                'HTTPS is not enforced on checkout.',
                'Enable TLS across the entire storefront and redirect HTTP traffic to HTTPS.',
            ));
            return;
        }

        $report->add(new Finding(
            'force_ssl_checkout',
            Finding::SEVERITY_PASS,
            'HTTPS is enforced on checkout.',
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function checkHpos(array $snapshot, AuditReport $report): void
    {
        $hpos = (bool) ($snapshot['hpos_enabled'] ?? false);
        if (!$hpos) {
            $report->add(new Finding(
                'hpos_enabled',
                Finding::SEVERITY_WARN,
                'High-Performance Order Storage (HPOS) is disabled.',
                'Verify plugin compatibility on staging, then plan migration to HPOS to reduce wp_postmeta bloat.',
            ));
            return;
        }

        $report->add(new Finding(
            'hpos_enabled',
            Finding::SEVERITY_PASS,
            'High-Performance Order Storage (HPOS) is enabled.',
        ));
    }
}
