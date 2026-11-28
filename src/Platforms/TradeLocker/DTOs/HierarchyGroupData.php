<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents a node in the TradeLocker group hierarchy tree,
 * which may contain nested child group categories.
 */
#[WireMapped]
final readonly class HierarchyGroupData
{
    public function __construct(
        public ?string $name = null,
        public ?bool $enabled = null,
        public ?string $currency = null,
        public mixed $categories = null,
    ) {}
}
