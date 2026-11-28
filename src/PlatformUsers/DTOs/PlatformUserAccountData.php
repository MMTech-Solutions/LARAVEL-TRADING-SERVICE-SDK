<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

#[WireMapped]
final class PlatformUserAccountData
{
    public ?string $id = null;

    public ?string $login = null;

    public ?string $broker_group = null;

    public ?string $group_updated_at = null;

    public ?PlatformUserServerData $server = null;

    /** @var PlatformUserServiceData[] */
    public array $services = [];

    public ?string $created_at = null;

    public ?string $updated_at = null;
}
