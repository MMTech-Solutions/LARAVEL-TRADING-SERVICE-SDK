<?php

namespace Mmt\TradingServiceSdk\Platforms;

use Exception;
use Mmt\TradingServiceSdk\BrokerCatalog\BrokerCatalogClient;
use Mmt\TradingServiceSdk\Contracts\ConnectCommandInterface;
use Mmt\TradingServiceSdk\PlatformUsers\PlatformUserClient;
use Mmt\TradingServiceSdk\Platforms\Shared\ObjectResponses\BrokerConnectionResponse;
use Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands\TradeLockerConnectCommand;
use Mmt\TradingServiceSdk\Session\BrokerSession;
use Mmt\TradingServiceSdk\Session\BrokerSessionInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\ActionResultInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use RuntimeException;

class TradingService
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    public function brokerCatalog(): BrokerCatalogClient
    {
        return new BrokerCatalogClient($this->transport);
    }

    public function platformUsers(): PlatformUserClient
    {
        return new PlatformUserClient($this->transport);
    }

    /**
     * Look up a catalog broker and build a session from its current connection_id.
     * Does not connect, reconnect, or check connection readiness.
     *
     * @throws RuntimeException If the lookup fails or no valid connection_id is available.
     */
    public function sessionFromBrokerId(string $brokerId): BrokerSessionInterface
    {
        $result = $this->brokerCatalog()->get($brokerId);

        if (! $result->isSuccess()) {
            throw new RuntimeException('Failed to retrieve broker from catalog.');
        }

        $broker = $result->getMappedData();
        $connectionId = is_array($broker) ? ($broker['connection_id'] ?? null) : null;

        if (! is_string($connectionId) || trim($connectionId) === '') {
            throw new RuntimeException('Catalog broker has no valid connection_id available.');
        }

        return $this->fromConnectionId($connectionId);
    }

    /**
     * Connect to a broker and return a session.
     *
     * TradeLocker uses the broker catalog and requires the creation response to
     * include a connection_id. Other commands use the legacy platform endpoint.
     *
     * @deprecated Use sessionFromBrokerId() for catalog sessions and brokerCatalog() to manage catalog entries.
     *
     * @throws Exception If the connection fails.
     */
    public function connect(ConnectCommandInterface $command, ?string &$connectionId = null): BrokerSessionInterface
    {
        if ($command instanceof TradeLockerConnectCommand) {
            $result = $this->brokerCatalog()->create($command->toArray());

            if (! $result->isSuccess()) {
                throw new RuntimeException('Failed to register TradeLocker broker in the catalog.');
            }

            $broker = $result->getMappedData();
            $id = is_array($broker) ? ($broker['connection_id'] ?? null) : null;

            if (! is_string($id) || trim($id) === '') {
                throw new RuntimeException('TradeLocker broker was registered, but no connection_id was returned. Retrieve the existing broker from the catalog before opening a session.');
            }

            $connectionId = $id;

            return $this->fromConnectionId($id);
        }

        $response = $this->createConnectionId($command);

        if (! $response->isSuccess()) {
            throw new Exception('Failed to create connection');
        }

        $data = $response->getData(BrokerConnectionResponse::class);

        $connectionId = $data->connection_id;

        return new BrokerSession(
            connectionId: $data->connection_id
        );
    }

    /**
     * Build a session from an existing connection id without hitting the API.
     * Accepts connection_id, not the catalog broker id. Does not check readiness.
     */
    public function fromConnectionId(string $connectionId): BrokerSessionInterface
    {
        return new BrokerSession(
            connectionId: $connectionId
        );
    }

    /**
     * Disconnect an active broker connection.
     *
     * @deprecated The legacy Brokers connection flow is deprecated. Use brokerCatalog() for catalog operations.
     * Catalog deletion is not a replacement for disconnecting a session.
     */
    public function disconnect(string $connectionId): void
    {
        $packet = new TransportPacket(
            endpoint: '/v1/admin/brokers/disconnect',
            payload: [
                'connection_id' => $connectionId,
            ],
            metadata: [
                'method' => 'post',
            ],
        );

        $this->transport->send($packet);
    }

    /**
     * POST /v1/admin/brokers/connect/{platform}
     *
     * The platform slug (e.g. "mt5") is appended to the URL path.
     * The body contains only connection credentials — no platform_type field.
     *
     * @return ActionResultInterface<BrokerConnectionResponse>
     *
     * @deprecated The legacy Brokers connection flow is deprecated; use brokerCatalog().
     */
    private function createConnectionId(ConnectCommandInterface $command): ActionResultInterface
    {
        $platform = $command->platformSlug();

        $packet = new TransportPacket(
            endpoint: "/v1/admin/brokers/connect/{$platform}",
            payload: $command->toArray(),
            metadata: [
                'method' => 'post',
            ],
        );

        return $this->transport->send($packet);
    }
}
