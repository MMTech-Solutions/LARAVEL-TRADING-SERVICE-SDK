<?php

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands;

use Mmt\TradingServiceSdk\Contracts\ConnectCommandInterface;
use SensitiveParameter;

/** Builds the MMT broker catalog payload for TradeLocker. */
class TradeLockerConnectCommand implements ConnectCommandInterface
{
    /**
     * @param string $credentials Credentials string accepted by the MMT catalog.
     * @param array<string, mixed>|null $sdk Integration settings supplied by MMT.
     */
    public function __construct(
        public readonly string $name,
        #[SensitiveParameter]
        private readonly string $credentials,
        public readonly ?array $sdk = null,
    ) {}

    public function toArray(): array
    {
        $payload = [
            'name' => $this->name,
            'broker_type' => $this->platformSlug(),
            'credentials' => $this->credentials,
        ];

        if ($this->sdk !== null) {
            $payload['integration'] = ['sdk' => (object) $this->sdk];
        }

        return $payload;
    }

    public function platformSlug(): string
    {
        return 'tradelocker';
    }
}
