<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents historical price data (OHLCV points) for a symbol in TradeLocker.
 */
#[WireMapped]
final readonly class PriceHistoryData
{
    public function __construct(
        public ?string $symbol = null,
        public mixed $points = null,
    ) {}
}
