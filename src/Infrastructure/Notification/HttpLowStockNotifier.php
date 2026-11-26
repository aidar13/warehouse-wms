<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\LowStockNotifierInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Posts a `stock.low` event to the (separate) notification-service. */
final readonly class HttpLowStockNotifier implements LowStockNotifierInterface
{
    private const SUBSCRIBER = 'Warehouse Operations';

    public function __construct(
        private HttpClientInterface $client,
        private string $baseUrl,
        private string $apiKey,
    ) {
    }

    public function notify(string $sku, string $name, int $total, int $reorderLevel): void
    {
        // Throwing on non-2xx lets Messenger retry the message with back-off.
        $this->client->request('POST', rtrim($this->baseUrl, '/') . '/api/notifications', [
            'headers' => ['X-Api-Key' => $this->apiKey, 'Accept' => 'application/json'],
            'timeout' => 5,
            'json'    => [
                'event'           => 'stock.low',
                'idempotency_key' => sprintf('stock-low-%s-%d', $sku, $total),
                'payload'         => ['client_name' => self::SUBSCRIBER, 'sku' => $sku, 'quantity' => $total],
            ],
        ])->getContent();
    }
}
