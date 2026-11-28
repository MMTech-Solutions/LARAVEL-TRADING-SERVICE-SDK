<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

/**
 * Represents the access state of a TradeLocker trading account.
 */
final readonly class AccountStateData
{
    public function __construct(
        public ?string $login = null,
        public ?string $access = null,
    ) {}
}
