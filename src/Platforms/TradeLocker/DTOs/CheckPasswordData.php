<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

/**
 * Represents the result of a password verification request in TradeLocker.
 */
final readonly class CheckPasswordData
{
    public function __construct(
        public ?bool $password_correct = null,
    ) {}
}
