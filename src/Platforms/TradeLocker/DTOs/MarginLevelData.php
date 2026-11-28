<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents margin and balance information for a TradeLocker account.
 */
#[WireMapped]
final readonly class MarginLevelData
{
    public function __construct(
        public ?string $login = null,
        public ?float $balance = null,
        public ?float $credit = null,
        public ?float $equity = null,
        public ?float $margin = null,
        public ?float $margin_free = null,
        public ?float $margin_level = null,
        public ?int $leverage = null,
        public ?int $currency_digits = null,
    ) {}
}
