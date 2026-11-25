<?php

declare(strict_types=1);

namespace App\UI\Http\Controller;

use App\Application\Bus\CommandBus;
use App\Application\Command\CreateLocation;
use App\Application\Command\CreateProduct;
use App\Application\Query\StockReport;
use App\UI\Http\Request\CreateLocationRequest;
use App\UI\Http\Request\CreateProductRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Catalog')]
final class CatalogController
{
    public function __construct(
        private readonly CommandBus $bus,
        private readonly StockReport $report,
    ) {
    }

    #[Route('/api/products', methods: ['POST'])]
    #[OA\Post(summary: 'Register a product', requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: CreateProductRequest::class))))]
    #[OA\Response(response: 201, description: 'Created')]
    #[OA\Response(response: 409, description: 'SKU already exists')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function createProduct(#[MapRequestPayload] CreateProductRequest $request): JsonResponse
    {
        $this->bus->dispatch(new CreateProduct($request->sku, $request->name, $request->reorderLevel));

        return new JsonResponse($this->report->forProduct($request->sku), Response::HTTP_CREATED);
    }

    #[Route('/api/locations', methods: ['POST'])]
    #[OA\Post(summary: 'Register a storage location', requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: CreateLocationRequest::class))))]
    #[OA\Response(response: 201, description: 'Created')]
    #[OA\Response(response: 409, description: 'Code already exists')]
    public function createLocation(#[MapRequestPayload] CreateLocationRequest $request): JsonResponse
    {
        $this->bus->dispatch(new CreateLocation($request->code, $request->description));

        return new JsonResponse(['code' => $request->code, 'description' => $request->description], Response::HTTP_CREATED);
    }

    #[Route('/api/products/{sku}/stock', methods: ['GET'])]
    #[OA\Get(summary: 'Stock of a product: total and per-location breakdown')]
    #[OA\Response(response: 200, description: 'Stock report')]
    #[OA\Response(response: 404, description: 'Unknown SKU')]
    public function stock(string $sku): JsonResponse
    {
        return new JsonResponse($this->report->forProduct($sku));
    }
}
