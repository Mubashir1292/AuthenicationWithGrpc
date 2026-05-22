<?php

namespace App\Grpc\Product;

use Spiral\RoadRunner\GRPC\ContextInterface;

class ProductServiceHandler implements ProductServiceInterface
{
    public function GetProduct(ContextInterface $ctx, GetProductRequest $in): GetProductResponse
    {
        $response = new GetProductResponse();
        $response->setId($in->getId());
        $response->setName('Product ' . $in->getId());
        $response->setDescription('Description for product ' . $in->getId());
        $response->setPrice(99.99);
        $response->setFound(true);
        return $response;
    }

    public function ListProducts(ContextInterface $ctx, ListProductsRequest $in): ListProductsResponse
    {
        $response = new ListProductsResponse();

        $products = [];
        for ($i = 1; $i <= 3; $i++) {
            $p = new GetProductResponse();
            $p->setId($i);
            $p->setName('Product ' . $i);
            $p->setDescription('Description ' . $i);
            $p->setPrice($i * 10.99);
            $p->setFound(true);
            $products[] = $p;
        }

        $response->setProducts($products);
        $response->setTotal(3);
        return $response;
    }
}
