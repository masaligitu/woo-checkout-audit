<?php

declare(strict_types=1);

namespace WooCheckoutAudit;

final class Finding
{
    public const SEVERITY_PASS = 'pass';
    public const SEVERITY_WARN = 'warn';
    public const SEVERITY_CRITICAL = 'critical';

    public function __construct(
        public readonly string $check,
        public readonly string $severity,
        public readonly string $message,
        public readonly string $recommendation = '',
    ) {
    }

    /**
     * @return array{check: string, severity: string, message: string, recommendation: string}
     */
    public function toArray(): array
    {
        return [
            'check' => $this->check,
            'severity' => $this->severity,
            'message' => $this->message,
            'recommendation' => $this->recommendation,
        ];
    }
}
