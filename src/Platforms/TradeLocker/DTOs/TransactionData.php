<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

/**
 * Represents the result of a balance transaction in TradeLocker.
 */
final readonly class TransactionData
{
    public function __construct(
        public ?string $ticket = null,
        public ?float $new_balance = null,
    ) {}
}
