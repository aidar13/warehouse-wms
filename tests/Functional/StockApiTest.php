<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Event\StockLevelChangedEvent;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class StockApiTest extends ApiTestCase
{
    public function testRequiresApiKey(): void
    {
        $this->api('GET', '/api/movements', null, false);

        $this->assertStatus(401);
    }

    public function testReceiveIncreasesStockAndWritesMovement(): void
    {
        $this->seedCatalog();

        $stock = $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 30, 'reference' => 'ASN-1']);

        $this->assertStatus(201);
        $this->assertSame(30, $stock['total']);
        $this->assertSame([['code' => 'A-01', 'quantity' => 30]], $stock['locations']);

        $movements = $this->api('GET', '/api/movements?sku=BOX-M');
        $this->assertSame('receipt', $movements['data'][0]['type']);
        $this->assertSame('ASN-1', $movements['data'][0]['reference']);
    }

    public function testValidationErrorsAreReturnedPerField(): void
    {
        $this->seedCatalog();

        $response = $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 0]);

        $this->assertStatus(422);
        $this->assertArrayHasKey('quantity', $response['errors']);
    }

    public function testUnknownSkuIs404(): void
    {
        $this->seedCatalog();

        $this->api('POST', '/api/stock/receive', ['sku' => 'NOPE', 'locationCode' => 'A-01', 'quantity' => 1]);

        $this->assertStatus(404);
    }

    public function testIssueFromExplicitLocation(): void
    {
        $this->seedCatalog();
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 30]);

        $response = $this->api('POST', '/api/stock/issue', ['sku' => 'BOX-M', 'quantity' => 12, 'locationCode' => 'A-01']);

        $this->assertStatus(200);
        $this->assertSame([['location' => 'A-01', 'quantity' => 12]], $response['picks']);
        $this->assertSame(18, $response['stock']['total']);
    }

    public function testIssueCannotOverdraw(): void
    {
        $this->seedCatalog();
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 5]);

        $response = $this->api('POST', '/api/stock/issue', ['sku' => 'BOX-M', 'quantity' => 6, 'locationCode' => 'A-01']);

        $this->assertStatus(409);
        $this->assertStringContainsString('Insufficient stock', $response['message']);
        $this->assertSame(5, $this->api('GET', '/api/products/BOX-M/stock')['total'], 'failed issue must not change stock');
    }

    public function testIssueWithoutLocationAllocatesAcrossBins(): void
    {
        $this->seedCatalog();
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 10]);
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-02', 'quantity' => 40]);
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'B-01', 'quantity' => 25]);

        $response = $this->api('POST', '/api/stock/issue', ['sku' => 'BOX-M', 'quantity' => 50]);

        $this->assertStatus(200);
        $this->assertSame([['location' => 'A-02', 'quantity' => 40], ['location' => 'B-01', 'quantity' => 10]], $response['picks']);
        $this->assertSame(25, $response['stock']['total']);
    }

    public function testAllOrNothingWhenAllocationIsShort(): void
    {
        $this->seedCatalog();
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 10]);

        $this->api('POST', '/api/stock/issue', ['sku' => 'BOX-M', 'quantity' => 11]);

        $this->assertStatus(409);
        $this->assertSame(10, $this->api('GET', '/api/products/BOX-M/stock')['total']);
    }

    public function testTransferMovesStockBetweenLocations(): void
    {
        $this->seedCatalog();
        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 20]);

        $stock = $this->api('POST', '/api/stock/transfer', ['sku' => 'BOX-M', 'fromLocationCode' => 'A-01', 'toLocationCode' => 'B-01', 'quantity' => 8]);

        $this->assertStatus(200);
        $this->assertSame(20, $stock['total']);
        $this->assertSame([['code' => 'A-01', 'quantity' => 12], ['code' => 'B-01', 'quantity' => 8]], $stock['locations']);
    }

    public function testTransferToSameLocationIsRejected(): void
    {
        $this->seedCatalog();

        $this->api('POST', '/api/stock/transfer', ['sku' => 'BOX-M', 'fromLocationCode' => 'A-01', 'toLocationCode' => 'A-01', 'quantity' => 1]);

        $this->assertStatus(422);
    }

    public function testDuplicateProductIsConflict(): void
    {
        $this->seedCatalog();

        $this->api('POST', '/api/products', ['sku' => 'BOX-M', 'name' => 'Again']);

        $this->assertStatus(409);
    }

    public function testStockChangeQueuesAsyncEventAfterCommit(): void
    {
        $this->seedCatalog(reorderLevel: 100);

        $this->api('POST', '/api/stock/receive', ['sku' => 'BOX-M', 'locationCode' => 'A-01', 'quantity' => 5]);

        /** @var InMemoryTransport $transport */
        $transport = static::getContainer()->get('messenger.transport.async');
        $sent      = $transport->getSent();
        $this->assertCount(1, $sent);
        $this->assertInstanceOf(StockLevelChangedEvent::class, $sent[0]->getMessage());
    }
}
