<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

#[WireMapped]
final class PlatformUserServerData
{
    public ?string $id = null;

    public ?string $host = null;

    public ?int $port = null;
}
