<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

/**
 * Query filters for GET /v1/admin/platform-users.
 *
 * All filters are optional and combine. Pass login as catalogued
 * (TradeLocker values such as L#801407); the HTTP transport encodes it.
 * A login can repeat across brokers, so pair it with broker_id when needed.
 */
final class ListPlatformUsersCommand implements CommandInterface
{
    public function __construct(
        public readonly ?string $broker_id = null,
        public readonly ?string $email = null,
        public readonly ?string $account_id = null,
        public readonly ?string $login = null,
    ) {}

    /** @return array<string, mixed> */
    #[Override]
    public function toArray(): array
    {
        return array_filter([
            'broker_id' => $this->broker_id,
            'email' => $this->email,
            'account_id' => $this->account_id,
            'login' => $this->login,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
