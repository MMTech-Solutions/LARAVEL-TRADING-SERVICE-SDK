<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\DTOs;

use Mmt\TradingServiceSdk\WireHydration\Attributes\WireMapped;

#[WireMapped]
final class PlatformUserData
{
    /** @var PlatformUserAccountData[] */
    public array $accounts = [];

    /** @var array<string, mixed>|null Platform-specific credentials returned as stored by the API. */
    public ?array $credentials = null;

    public ?string $id = null;

    public ?string $broker_id = null;

    public ?string $email = null;

    public ?string $external_user_id = null;

    public ?string $created_at = null;

    public ?string $updated_at = null;
}
