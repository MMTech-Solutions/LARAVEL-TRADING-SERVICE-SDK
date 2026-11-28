<?php

declare(strict_types=1);

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

/**
 * Represents the result of a password verification request in TradeLocker.
 */
#[WireMapped]
final readonly class CheckPasswordData
{
    public function __construct(
        public ?bool $password_correct = null,
    ) {}
}
