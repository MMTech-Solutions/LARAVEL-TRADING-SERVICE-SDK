<?php

namespace Mmt\TradingServiceSdk\BrokerCatalog;

use Mmt\TradingServiceSdk\TransportDrivers\Contracts\ActionResultInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;

final class BrokerCatalogClient
{
    private const ENDPOINT = '/v1/admin/broker-catalog';

    public function __construct(private readonly TransportInterface $transport) {}

    public function list(): ActionResultInterface
    {
        return $this->send('get', self::ENDPOINT);
    }

    /** @param array<string, mixed> $payload */
    public function create(array $payload): ActionResultInterface
    {
        return $this->send('post', self::ENDPOINT, $payload);
    }

    public function get(string $brokerId): ActionResultInterface
    {
        return $this->send('get', $this->entryEndpoint($brokerId));
    }

    /** @param array<string, mixed> $payload */
    public function update(string $brokerId, array $payload): ActionResultInterface
    {
        return $this->send('patch', $this->entryEndpoint($brokerId), $payload);
    }

    public function delete(string $brokerId): ActionResultInterface
    {
        return $this->send('delete', $this->entryEndpoint($brokerId));
    }

    public function getServer(string $brokerId): ActionResultInterface
    {
        return $this->send('get', $this->entryEndpoint($brokerId).'/server');
    }

    private function entryEndpoint(string $brokerId): string
    {
        return self::ENDPOINT.'/'.rawurlencode($brokerId);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $method, string $endpoint, array $payload = []): ActionResultInterface
    {
        return $this->transport->send(new TransportPacket(
            endpoint: $endpoint,
            payload: $payload,
            metadata: ['method' => $method],
        ));
    }
}
