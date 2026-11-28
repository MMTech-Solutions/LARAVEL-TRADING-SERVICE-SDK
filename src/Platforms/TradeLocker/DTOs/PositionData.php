<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents an open trading position in TradeLocker.
 */
#[WireMapped]
final readonly class PositionData
{
    public function __construct(
        public ?string $id = null,
        public ?string $login = null,
        public ?string $symbol = null,
        public ?float $volume = null,
        public ?float $open_price = null,
        public ?float $current_price = null,
        public ?float $sl = null,
        public ?float $tp = null,
        public ?float $swap = null,
        public ?float $profit = null,
        public ?string $comment = null,
        public ?string $time = null,
    ) {}
}
