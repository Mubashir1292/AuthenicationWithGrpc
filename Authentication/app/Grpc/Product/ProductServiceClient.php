<?php

namespace App\Grpc\Product;

class ProductServiceClient extends \Grpc\BaseStub
{
    public function __construct(string $hostname, array $opts, $channel = null)
    {
        parent::__construct($hostname, $opts, $channel);
    }

    public function GetProduct(GetProductRequest $argument, array $metadata = [], array $options = []): \Grpc\UnaryCall
    {
        return $this->_simpleRequest(
            '/product.ProductService/GetProduct',
            $argument,
            [GetProductResponse::class, 'decode'],
            $metadata,
            $options
        );
    }

    public function ListProducts(ListProductsRequest $argument, array $metadata = [], array $options = []): \Grpc\UnaryCall
    {
        return $this->_simpleRequest(
            '/product.ProductService/ListProducts',
            $argument,
            [ListProductsResponse::class, 'decode'],
            $metadata,
            $options
        );
    }
}
