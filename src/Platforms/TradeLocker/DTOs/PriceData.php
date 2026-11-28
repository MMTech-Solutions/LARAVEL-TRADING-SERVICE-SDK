<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents the current market price snapshot for a symbol in TradeLocker.
 */
#[WireMapped]
final readonly class PriceData
{
    public function __construct(
        public ?string $symbol = null,
        public ?float $bid = null,
        public ?float $ask = null,
        public ?float $last = null,
        public ?int $timestamp = null,
    ) {}
}
