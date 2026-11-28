<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

#[WireMapped]
final class PlatformUserServiceData
{
    public ?string $id = null;

    public ?string $name = null;

    public ?string $created_at = null;

    public ?string $updated_at = null;
}
