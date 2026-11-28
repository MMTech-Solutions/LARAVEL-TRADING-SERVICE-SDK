<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents the identifiers returned when a position is closed in TradeLocker.
 */
#[WireMapped]
final readonly class ClosedPositionData
{
    public function __construct(
        public ?string $position_id = null,
        public ?string $order_id = null,
        public ?string $deal_id = null,
    ) {}
}
