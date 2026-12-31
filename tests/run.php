<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Finding.php';
require_once __DIR__ . '/../src/AuditReport.php';
require_once __DIR__ . '/../src/CheckoutAuditor.php';

use WooCheckoutAudit\CheckoutAuditor;
use WooCheckoutAudit\Finding;

$passed = 0;
$failed = 0;

function assertSame(mixed $expected, mixed $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        echo "PASS: {$label}\n";
        $passed++;
        return;
    }
    echo "FAIL: {$label} (expected " . json_encode($expected) . ", got " . json_encode($actual) . ")\n";
    $failed++;
}

$auditor = new CheckoutAuditor();

// 1. Healthy storefront snapshot
$healthy = $auditor->audit([
    'checkout_cache_excluded' => true,
    'autoload_bytes' => 250_000,
    'checkout_queries' => 38,
    'expired_transients' => 12,
    'failed_webhook_actions' => 0,
    'force_ssl_checkout' => true,
    'hpos_enabled' => true,
]);
assertSame(true, $healthy->isHealthy(), 'healthy snapshot reports isHealthy=true');
assertSame(7, $healthy->passCount(), 'healthy snapshot passes all 7 checks');
assertSame(0, $healthy->warnCount(), 'healthy snapshot has 0 warnings');
assertSame(0, $healthy->criticalCount(), 'healthy snapshot has 0 criticals');

// 2. Broken checkout snapshot
$broken = $auditor->audit([
    'checkout_cache_excluded' => false,
    'autoload_bytes' => 2_500_000,
    'checkout_queries' => 165,
    'expired_transients' => 1_200,
    'failed_webhook_actions' => 45,
    'force_ssl_checkout' => false,
    'hpos_enabled' => false,
]);
assertSame(false, $broken->isHealthy(), 'broken snapshot reports isHealthy=false');
assertSame(5, $broken->criticalCount(), 'broken snapshot flags 5 critical issues');
assertSame(2, $broken->warnCount(), 'broken snapshot flags 2 warnings');

// 3. Warning threshold snapshot
$warn = $auditor->audit([
    'checkout_cache_excluded' => true,
    'autoload_bytes' => 800_000,
    'checkout_queries' => 85,
    'expired_transients' => 600,
    'failed_webhook_actions' => 3,
    'force_ssl_checkout' => true,
    'hpos_enabled' => false,
]);
assertSame(true, $warn->isHealthy(), 'warning-only snapshot remains healthy');
assertSame(5, $warn->warnCount(), 'warning-only snapshot flags 5 warnings');
assertSame(Finding::SEVERITY_PASS, $warn->findings()[0]->severity, 'cache exclusion check passed');

echo "\nSummary: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
