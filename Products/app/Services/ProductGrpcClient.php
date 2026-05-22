<?php

namespace App\Services;

use App\Grpc\Product\ProductServiceClient;
use App\Grpc\Product\GetProductRequest;
use App\Grpc\Product\ListProductsRequest;
use Grpc\ChannelCredentials;

class ProductGrpcClient
{
    private ProductServiceClient $client;

    public function __construct()
    {
        $host = config('grpc.products_service_host', 'localhost:50052');

        $this->client = new ProductServiceClient($host, [
            'credentials' => ChannelCredentials::createInsecure(),
        ]);
    }

    public function getProduct(int $id): array
    {
        $request = new GetProductRequest();
        $request->setId($id);

        [$response, $status] = $this->client->GetProduct($request)->wait();

        if ($status->code !== \Grpc\STATUS_OK) {
            throw new \Exception('gRPC error: ' . $status->details);
        }

        return [
            'found'       => $response->getFound(),
            'id'          => $response->getId(),
            'name'        => $response->getName(),
            'description' => $response->getDescription(),
            'price'       => $response->getPrice(),
        ];
    }

    public function listProducts(int $page = 1, int $perPage = 10): array
    {
        $request = new ListProductsRequest();
        $request->setPage($page);
        $request->setPerPage($perPage);

        [$response, $status] = $this->client->ListProducts($request)->wait();

        if ($status->code !== \Grpc\STATUS_OK) {
            throw new \Exception('gRPC error: ' . $status->details);
        }

        $products = [];
        foreach ($response->getProducts() as $p) {
            $products[] = [
                'id'          => $p->getId(),
                'name'        => $p->getName(),
                'description' => $p->getDescription(),
                'price'       => $p->getPrice(),
            ];
        }

        return [
            'products' => $products,
            'total'    => $response->getTotal(),
        ];
    }
}
