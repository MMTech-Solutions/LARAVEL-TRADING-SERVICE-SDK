<?php

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

/**
 * Command to set the access rights of a TradeLocker trading account.
 *
 * Sends a POST request to /v1/tradelocker/connections/{connection_id}/users/access.
 */
class SetUserAccessCommand implements CommandInterface
{
    public function __construct(
        public readonly string $login,
        public readonly string $access,
    ) {}

    /**
     * Serialize the command to an associative array.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        return [
            'login'  => $this->login,
            'access' => $this->access,
        ];
    }
}
