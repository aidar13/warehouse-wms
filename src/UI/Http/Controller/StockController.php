<?php

declare(strict_types=1);

namespace App\UI\Http\Controller;

use App\Application\Bus\CommandBus;
use App\Application\Command\IssueStock;
use App\Application\Command\ReceiveStock;
use App\Application\Command\TransferStock;
use App\Application\Query\StockReport;
use App\UI\Http\Request\IssueStockRequest;
use App\UI\Http\Request\ReceiveStockRequest;
use App\UI\Http\Request\TransferStockRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Stock')]
final class StockController
{
    public function __construct(
        private readonly CommandBus $bus,
        private readonly StockReport $report,
    ) {
    }

    #[Route('/api/stock/receive', methods: ['POST'])]
    #[OA\Post(summary: 'Receive goods into a location', requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: ReceiveStockRequest::class))))]
    #[OA\Response(response: 201, description: 'Received; returns the updated stock report')]
    #[OA\Response(response: 404, description: 'Unknown SKU or location')]
    public function receive(#[MapRequestPayload] ReceiveStockRequest $request): JsonResponse
    {
        $this->bus->dispatch(new ReceiveStock($request->sku, $request->locationCode, $request->quantity, $request->reference));

        return new JsonResponse($this->report->forProduct($request->sku), Response::HTTP_CREATED);
    }

    #[Route('/api/stock/issue', methods: ['POST'])]
    #[OA\Post(summary: 'Issue goods; without location_code bins are chosen by the allocation strategy', requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: IssueStockRequest::class))))]
    #[OA\Response(response: 200, description: 'Issued; lists the picks per location')]
    #[OA\Response(response: 409, description: 'Insufficient stock')]
    public function issue(#[MapRequestPayload] IssueStockRequest $request): JsonResponse
    {
        /** @var list<array{location: string, quantity: int}> $picks */
        $picks = $this->bus->dispatch(new IssueStock($request->sku, $request->quantity, $request->locationCode, $request->reference));

        return new JsonResponse(['picks' => $picks, 'stock' => $this->report->forProduct($request->sku)]);
    }

    #[Route('/api/stock/transfer', methods: ['POST'])]
    #[OA\Post(summary: 'Move goods between locations', requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: TransferStockRequest::class))))]
    #[OA\Response(response: 200, description: 'Transferred; returns the updated stock report')]
    #[OA\Response(response: 409, description: 'Insufficient stock at the source')]
    public function transfer(#[MapRequestPayload] TransferStockRequest $request): JsonResponse
    {
        $this->bus->dispatch(new TransferStock(
            $request->sku,
            $request->fromLocationCode,
            $request->toLocationCode,
            $request->quantity,
            $request->reference,
        ));

        return new JsonResponse($this->report->forProduct($request->sku));
    }

    #[Route('/api/movements', methods: ['GET'])]
    #[OA\Get(summary: 'Latest stock movements (newest first)')]
    #[OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 200))]
    #[OA\Parameter(name: 'sku', in: 'query', schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'Movements')]
    public function movements(
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT, options: ['min_range' => 1, 'max_range' => 200])] int $limit = 20,
        #[MapQueryParameter] ?string $sku = null,
    ): JsonResponse {
        return new JsonResponse(['data' => $this->report->recentMovements($limit, $sku)]);
    }
}
