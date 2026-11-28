<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents the result returned when a specific position is closed in TradeLocker.
 */
#[WireMapped]
final readonly class ClosePositionData
{
    public function __construct(
        public ?string $order_id = null,
        public ?float $price = null,
        public ?float $volume = null,
        public ?string $deal_id = null,
        public ?string $position_id = null,
    ) {}
}
