<?php

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

/**
 * Command to close a specific open position on a TradeLocker account.
 *
 * Sends a POST request to /v1/tradelocker/connections/{connection_id}/positions/close.
 */
class ClosePositionCommand implements CommandInterface
{
    public function __construct(
        // Required fields
        public readonly string $position_id,

        // Optional fields
        public readonly ?float $volume = null,
        public readonly ?string $comment = null,
        public readonly ?bool $wait_fill = null,
        public readonly ?string $login = null,
        public readonly ?string $symbol = null,
        public readonly ?string $position_side = null,
    ) {}

    /**
     * Serialize the command to an associative array.
     * Required fields are always included; null optionals are stripped.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        $data = [
            'position_id' => $this->position_id,
        ];

        if ($this->volume !== null) {
            $data['volume'] = $this->volume;
        }

        if ($this->comment !== null) {
            $data['comment'] = $this->comment;
        }

        if ($this->wait_fill !== null) {
            $data['wait_fill'] = $this->wait_fill;
        }

        if ($this->login !== null) {
            $data['login'] = $this->login;
        }

        if ($this->symbol !== null) {
            $data['symbol'] = $this->symbol;
        }

        if ($this->position_side !== null) {
            $data['position_side'] = $this->position_side;
        }

        return $data;
    }
}
