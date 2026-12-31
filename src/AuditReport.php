<?php

declare(strict_types=1);

namespace WooCheckoutAudit;

final class AuditReport
{
    /** @var list<Finding> */
    private array $findings = [];

    public function add(Finding $finding): void
    {
        $this->findings[] = $finding;
    }

    /**
     * @return list<Finding>
     */
    public function findings(): array
    {
        return $this->findings;
    }

    public function criticalCount(): int
    {
        return count(array_filter(
            $this->findings,
            static fn (Finding $f): bool => $f->severity === Finding::SEVERITY_CRITICAL,
        ));
    }

    public function warnCount(): int
    {
        return count(array_filter(
            $this->findings,
            static fn (Finding $f): bool => $f->severity === Finding::SEVERITY_WARN,
        ));
    }

    public function passCount(): int
    {
        return count(array_filter(
            $this->findings,
            static fn (Finding $f): bool => $f->severity === Finding::SEVERITY_PASS,
        ));
    }

    public function isHealthy(): bool
    {
        return $this->criticalCount() === 0;
    }

    /**
     * @return array{
     *   healthy: bool,
     *   summary: array{pass: int, warn: int, critical: int},
     *   findings: list<array{check: string, severity: string, message: string, recommendation: string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'healthy' => $this->isHealthy(),
            'summary' => [
                'pass' => $this->passCount(),
                'warn' => $this->warnCount(),
                'critical' => $this->criticalCount(),
            ],
            'findings' => array_map(
                static fn (Finding $f): array => $f->toArray(),
                $this->findings,
            ),
        ];
    }
}
