<?php

namespace App\Http\Controllers;

use App\Services\ProductGrpcClient;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductGrpcClient $productClient)
    {
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $result = $this->productClient->listProducts();

        return response()->json([
            'message' => 'Products fetched via gRPC from products-service',
            'data' => $result,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $product = $this->productClient->getProduct($id);

        if (!$product['found']) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        return response()->json([
            'message' => 'Product fetched via gRPC from products-service',
            'data' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
