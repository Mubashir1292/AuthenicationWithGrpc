# gRPC Communication Between Laravel Microservices
### Authentication Service → Products Service
**PHP 8.5 | Laravel 13 | RoadRunner 2025 | Windows**

---

## How It Works (The Big Picture)

```
You (Postman)
     │
     │  HTTP GET http://localhost:8001/api/products
     ▼
Authentication Service (port 8001)   ← Laravel HTTP Server
     │
     │  gRPC call (binary protocol, port 50052)
     │  internally calls Products service
     ▼
Products Service gRPC Server (port 50052)   ← RoadRunner
     │
     │  processes the request
     │  returns ProductResponse (binary)
     ▼
Authentication Service
     │
     │  converts response to JSON
     ▼
You (Postman) ← gets back JSON with product data
```

You never talk to port 50052 directly. That port is for
internal service-to-service communication only. You always
talk to the HTTP port (8001) and the Authentication service
calls Products internally via gRPC.

---

## Why gRPC Instead of HTTP?

| Feature        | REST/HTTP          | gRPC                        |
|----------------|--------------------|-----------------------------|
| Protocol       | Text (JSON)        | Binary (Protocol Buffers)   |
| Speed          | Slower             | ~10x faster                 |
| Contract       | None (informal)    | Strict (.proto file)        |
| Code gen       | Manual             | Auto-generated stubs        |
| Streaming      | Limited            | Built-in                    |
| Type safety    | No                 | Yes                         |

In microservices, services talk to each other thousands of
times per second. gRPC's binary protocol and strict contracts
make this fast and reliable.

---

## Architecture of This Setup

```
PractiseGRPC/
├── proto/
│   └── product.proto          ← Shared contract (source of truth)
│
├── Authentication/            ← gRPC CLIENT (calls Products)
│   ├── app/
│   │   ├── Grpc/
│   │   │   └── Product/
│   │   │       ├── ProductServiceClient.php     ← dials gRPC server
│   │   │       ├── ProductServiceInterface.php  ← contract definition
│   │   │       ├── GetProductRequest.php        ← generated message
│   │   │       ├── GetProductResponse.php       ← generated message
│   │   │       ├── ListProductsRequest.php      ← generated message
│   │   │       └── ListProductsResponse.php     ← generated message
│   │   ├── Services/
│   │   │   └── ProductGrpcClient.php   ← Laravel service wrapper
│   │   ├── Http/Controllers/
│   │   │   └── ProductController.php   ← HTTP endpoint
│   │   └── Providers/
│   │       └── AppServiceProvider.php  ← registers gRPC client
│   ├── config/
│   │   └── grpc.php                    ← host config
│   └── .env                            ← PRODUCTS_GRPC_HOST=localhost:50052
│
└── Products/                  ← gRPC SERVER (serves requests)
    ├── app/
    │   └── Grpc/
    │       └── Product/
    │           ├── ProductServiceInterface.php  ← contract
    │           └── ProductServiceHandler.php    ← business logic
    ├── proto/
    │   └── product.proto       ← copy of shared proto
    ├── grpc_server.php         ← RoadRunner worker entry point
    └── .rr.yaml                ← RoadRunner config (port 50052)
```

---

## Step-by-Step Setup

### Prerequisites

- PHP 8.3+ with extensions: `grpc`, `protobuf`
- Composer
- protoc (Protocol Buffer Compiler)
- protoc-gen-php-grpc plugin
- Laravel 13

Verify extensions are loaded:
```powershell
php -m | findstr grpc
php -m | findstr protobuf
```

Both must return output. If not, add to `php.ini`:
```ini
extension=grpc
extension=protobuf
```

---

### Step 1 — Tools Setup

Place these in `C:\grpc\` and add to system PATH:

| Tool | Purpose |
|------|---------|
| `protoc.exe` | Compiles .proto files into PHP code |
| `protoc-gen-php-grpc.exe` | Plugin that generates gRPC service stubs |
| `grpc_php_plugin.exe` | Alternative plugin (use protoc-gen-php-grpc on Windows) |

Verify:
```powershell
protoc --version          # libprotoc 34.1
where.exe protoc-gen-php-grpc   # C:\grpc\protoc-gen-php-grpc.exe
```

Add to PATH temporarily in PowerShell:
```powershell
$env:PATH += ";C:\grpc"
```

---

### Step 2 — Create the Proto File

Create `PractiseGRPC/proto/product.proto`:

```proto
syntax = "proto3";

package product;

option php_namespace = "App\\Grpc\\Product";
option php_metadata_namespace = "App\\Grpc\\Product\\Metadata";

service ProductService {
  rpc GetProduct (GetProductRequest) returns (GetProductResponse);
  rpc ListProducts (ListProductsRequest) returns (ListProductsResponse);
}

message GetProductRequest {
  int32 id = 1;
}

message GetProductResponse {
  int32 id = 1;
  string name = 2;
  string description = 3;
  float price = 4;
  bool found = 5;
}

message ListProductsRequest {
  int32 page = 1;
  int32 per_page = 2;
}

message ListProductsResponse {
  repeated GetProductResponse products = 1;
  int32 total = 2;
}
```

Why this file? It defines the contract. Both services must
agree on method names, request fields, and response fields.
If you change this file, you regenerate stubs for both services.

---

### Step 3 — Generate PHP Stubs

Run from `PractiseGRPC/` root:

```powershell
# For Authentication service (client side)
protoc --proto_path=proto `
  --php_out=Authentication/app/Grpc `
  --grpc_out=Authentication/app/Grpc `
  --plugin=protoc-gen-grpc=C:\grpc\protoc-gen-php-grpc.exe `
  proto/product.proto

# For Products service (server side)
protoc --proto_path=proto `
  --php_out=Products/app/Grpc `
  --grpc_out=Products/app/Grpc `
  --plugin=protoc-gen-grpc=C:\grpc\protoc-gen-php-grpc.exe `
  proto/product.proto
```

Move files into correct PSR-4 subfolder:
```powershell
# Authentication
mkdir Authentication\app\Grpc\Product
Move-Item Authentication\app\Grpc\*.php Authentication\app\Grpc\Product\
Move-Item Authentication\app\Grpc\Metadata Authentication\app\Grpc\Product\Metadata

# Products
mkdir Products\app\Grpc\Product
Move-Item Products\app\Grpc\*.php Products\app\Grpc\Product\
Move-Item Products\app\Grpc\Metadata Products\app\Grpc\Product\Metadata
```

Why move them? The namespace `App\Grpc\Product` requires files
to live in `app/Grpc/Product/`. PSR-4 maps namespace segments
to folder segments.

---

### Step 4 — Install Dependencies

**Products service (gRPC SERVER):**
```powershell
cd Products
composer require spiral/roadrunner-grpc spiral/roadrunner-worker spiral/roadrunner-cli google/protobuf
```

**Authentication service (gRPC CLIENT):**
```powershell
cd Authentication
composer require grpc/grpc google/protobuf spiral/roadrunner-grpc
```

| Package | Used By | Purpose |
|---------|---------|---------|
| `spiral/roadrunner-grpc` | Server | Hosts the gRPC server via RoadRunner |
| `spiral/roadrunner-worker` | Server | PHP worker that RoadRunner manages |
| `spiral/roadrunner-cli` | Server | Downloads rr.exe binary |
| `grpc/grpc` | Client | Makes outgoing gRPC calls |
| `google/protobuf` | Both | Serializes/deserializes proto messages |

---

### Step 5 — Download RoadRunner Binary

```powershell
cd Products
vendor\bin\rr get-binary
# Answer "yes" to create .rr.yaml
```

---

### Step 6 — Configure RoadRunner

Replace `Products/.rr.yaml` with:

```yaml
version: '3'

rpc:
  listen: 'tcp://127.0.0.1:6002'

server:
  command: 'php grpc_server.php'
  relay: pipes

grpc:
  listen: 'tcp://0.0.0.0:50052'
  proto:
    - 'proto/product.proto'
  pool:
    num_workers: 4
    max_jobs: 64

logs:
  level: debug
  mode: development
```

Copy proto into Products service:
```powershell
mkdir Products\proto
copy PractiseGRPC\proto\product.proto Products\proto\product.proto
```

Key settings:
- `rpc.listen` port `6002` — must be different from other services
- `grpc.listen` port `50052` — the gRPC port clients call
- `server.command` — PHP script RoadRunner runs as worker
- `pool.num_workers` — how many PHP processes handle requests

---

### Step 7 — Fix Generated Interface

The generated `ProductServiceInterface.php` uses old namespace
`Spiral\GRPC` but installed package uses `Spiral\RoadRunner\GRPC`.
Replace `Products/app/Grpc/Product/ProductServiceInterface.php`:

```php
<?php

namespace App\Grpc\Product;

use Spiral\RoadRunner\GRPC\ContextInterface;
use Spiral\RoadRunner\GRPC\ServiceInterface;

interface ProductServiceInterface extends ServiceInterface
{
    public const NAME = "product.ProductService";

    public function GetProduct(ContextInterface $ctx, GetProductRequest $in): GetProductResponse;

    public function ListProducts(ContextInterface $ctx, ListProductsRequest $in): ListProductsResponse;
}
```

Do the same for Authentication service's copy.

---

### Step 8 — Create gRPC Server Entry Point

Create `Products/grpc_server.php`:

```php
<?php

ob_start();

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

ob_end_clean();

ini_set('display_errors', 'stderr');

use App\Grpc\Product\ProductServiceHandler;
use App\Grpc\Product\ProductServiceInterface;
use Spiral\RoadRunner\Worker;
use Spiral\RoadRunner\GRPC\Server;

$server = new Server(new \Spiral\RoadRunner\GRPC\Invoker());
$server->registerService(ProductServiceInterface::class, new ProductServiceHandler());
$server->serve(Worker::create());
```

Why `ob_start()`/`ob_end_clean()`? RoadRunner communicates with
PHP via STDOUT using a binary protocol. If Laravel prints
anything to STDOUT during bootstrap (debug output, deprecation
notices, etc.), it corrupts RoadRunner's communication channel.
Buffering captures all output and discards it before RoadRunner
takes over STDOUT.

---

### Step 9 — Create Product Handler

Create `Products/app/Grpc/Product/ProductServiceHandler.php`:

```php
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
```

---

### Step 10 — Create gRPC Client in Authentication

Create `Authentication/app/Grpc/Product/ProductServiceClient.php`:

```php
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
```

Create `Authentication/app/Services/ProductGrpcClient.php`:

```php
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
```

---

### Step 11 — Wire Up Authentication Service

Create `Authentication/config/grpc.php`:

```php
<?php

return [
    'products_service_host' => env('PRODUCTS_GRPC_HOST', 'localhost:50052'),
];
```

Add to `Authentication/.env`:
```env
PRODUCTS_GRPC_HOST=localhost:50052
```

Update `Authentication/app/Providers/AppServiceProvider.php`:

```php
<?php

namespace App\Providers;

use App\Services\ProductGrpcClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProductGrpcClient::class, function ($app) {
            return new ProductGrpcClient();
        });
    }

    public function boot(): void {}
}
```

Create `Authentication/app/Http/Controllers/ProductController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Services\ProductGrpcClient;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductGrpcClient $productClient)
    {
    }

    public function index(Request $request)
    {
        $result = $this->productClient->listProducts();

        return response()->json([
            'message' => 'Products fetched via gRPC from products-service',
            'data'    => $result,
        ]);
    }

    public function show(int $id)
    {
        $product = $this->productClient->getProduct($id);

        if (!$product['found']) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        return response()->json([
            'message' => 'Product fetched via gRPC from products-service',
            'data'    => $product,
        ]);
    }
}
```

Add to `Authentication/routes/api.php`:

```php
use App\Http\Controllers\ProductController;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
```

---

### Step 12 — Run Everything

**Terminal 1 — Products gRPC server:**
```powershell
cd Products
.\rr.exe serve
# Must show: INFO grpc grpc server was started {"address": "tcp://0.0.0.0:50052"}
```

**Terminal 2 — Authentication HTTP server:**
```powershell
cd Authentication
php artisan serve --port=8001
```

**Terminal 3 — Test:**
```powershell
curl http://localhost:8001/api/products
curl http://localhost:8001/api/products/1
```

---

## Errors Encountered and Solutions

### Error 1 — Plugin crashed with status code 3221225781
```
--grpc_out: protoc-gen-grpc: Plugin failed with status code 3221225781.
```
**Cause:** `grpc_php_plugin.exe` from PECL zip crashes on Windows
due to missing Visual C++ DLLs.

**Fix:** Use `protoc-gen-php-grpc.exe` instead:
```powershell
--plugin=protoc-gen-grpc=C:\grpc\protoc-gen-php-grpc.exe
```

---

### Error 2 — PSR-4 autoloading mismatch
```
Class App\Grpc\Auth\AuthServiceInterface located in
./app/Grpc/AuthServiceInterface.php does not comply with psr-4
autoloading standard
```
**Cause:** Generated files were placed directly in `app/Grpc/`
but namespace is `App\Grpc\Auth\` which requires `app/Grpc/Auth/`.

**Fix:** Move files into the correct subfolder:
```powershell
mkdir app\Grpc\Product
Move-Item app\Grpc\*.php app\Grpc\Product\
Move-Item app\Grpc\Metadata app\Grpc\Product\Metadata
```

---

### Error 3 — Wrong namespace in generated interface
```
Interface "Spiral\GRPC\ServiceInterface" not found
```
**Cause:** The `protoc-gen-php-grpc` plugin generates code using
the old `Spiral\GRPC` namespace but the installed package
`spiral/roadrunner-grpc` v3.x uses `Spiral\RoadRunner\GRPC`.

**Fix:** Manually update the generated interface:
```php
// Wrong (generated)
use Spiral\GRPC;
interface ProductServiceInterface extends GRPC\ServiceInterface

// Correct
use Spiral\RoadRunner\GRPC\ServiceInterface;
interface ProductServiceInterface extends ServiceInterface
```

---

### Error 4 — Server constructor null argument
```
TypeError: Spiral\RoadRunner\GRPC\Server::__construct():
Argument #1 ($invoker) must be of type
Spiral\RoadRunner\GRPC\InvokerInterface, null given
```
**Cause:** Old API accepted `null` as first argument. v3.x requires
an explicit `Invoker` instance.

**Fix:**
```php
// Wrong
$server = new Server(null, ['debug' => true]);

// Correct
$server = new Server(new \Spiral\RoadRunner\GRPC\Invoker());
```

---

### Error 5 — Validation failed on STDOUT
```
goridge_frame_receive: validation failed on the message sent to
STDOUT, see: https://docs.roadrunner.dev/error-codes/stdout-crc
```
**Cause:** Laravel was printing output to STDOUT during bootstrap,
corrupting RoadRunner's binary communication protocol.

**Fix:** Wrap Laravel bootstrap in output buffer:
```php
ob_start();
// ... Laravel bootstrap ...
ob_end_clean();
```

---

### Error 6 — Incorrect header size (running script directly)
```
Spiral\Goridge\Exception\HeaderException
Unable to read frame header: Incorrect header size
```
**Cause:** You ran `php grpc_server.php` directly. This script
is a RoadRunner worker — it expects RoadRunner to feed it frames
via STDIN/STDOUT pipes. Without RoadRunner, there are no frames.

**Fix:** This is NOT an error. It means the script is working.
Always run via RoadRunner:
```powershell
.\rr.exe serve   # correct
php grpc_server.php  # wrong - only for debugging
```

---

### Error 7 — Controller not instantiable
```
Target [App\Http\Controllers\InventoryController]
is not instantiable.
```
**Cause:** Constructor was declared `protected` instead of `public`.
Laravel's container cannot call a protected constructor.

**Fix:**
```php
// Wrong
protected function __construct(private AuthGrpcClient $authClient)

// Correct
public function __construct(private AuthGrpcClient $authClient)
```

---

### Error 8 — Spiral\RoadRunner\GRPC\Client\Client not found
```
Class "Spiral\RoadRunner\GRPC\Client\Client" not found
```
**Cause:** `spiral/roadrunner-grpc` does not ship a gRPC client.
It is a server-side library only.

**Fix:** Use `grpc/grpc` extension's `BaseStub` for the client:
```php
class ProductServiceClient extends \Grpc\BaseStub { ... }
```

---

### Error 9 — AuthServiceClient not generated
The `protoc-gen-php-grpc` plugin generates only the server-side
interface, not the client stub.

**Fix:** Manually create `ProductServiceClient.php` extending
`\Grpc\BaseStub` with `_simpleRequest` calls for each method.

---

## Port Reference

| Service | HTTP Port | gRPC Port | RPC Port |
|---------|-----------|-----------|----------|
| auth-service (first project) | 8001 | 50051 | 6001 |
| inventory-service (first project) | 8002 | — (client only) | — |
| Authentication (second project) | 8001 | — (client only) | — |
| Products (second project) | — | 50052 | 6002 |

---

## What to Learn Next

In order of importance after completing this setup:

**1. Protocol Buffers deeply**
Learn `repeated`, `enum`, `oneof`, `nested messages`, `map fields`.
Your proto files will get complex as you add more services.
Resource: https://protobuf.dev/programming-guides/proto3/

**2. gRPC Streaming**
Right now you are doing Unary RPC (one request, one response).
gRPC supports three more patterns:
- Server streaming — server sends multiple responses
- Client streaming — client sends multiple requests
- Bidirectional streaming — both sides stream simultaneously
Useful for real-time feeds, file uploads, live dashboards.

**3. gRPC Metadata (Auth between services)**
Pass JWT tokens via gRPC metadata headers so services verify
each other, not just end users. Similar to HTTP headers but
in gRPC context.

**4. Proper gRPC Error Handling**
Replace `found: false` patterns with gRPC status codes:
`NOT_FOUND`, `UNAUTHENTICATED`, `PERMISSION_DENIED`, `INTERNAL`.
This is the standard way gRPC communicates errors.

**5. Docker + Docker Compose**
Run all services in containers. Docker handles networking so
services find each other by name instead of hardcoded ports.
```yaml
# Inside Docker, services call each other like this:
PRODUCTS_GRPC_HOST=products:50052
# Instead of:
PRODUCTS_GRPC_HOST=localhost:50052
```

**6. Service Discovery**
When you have 10+ services, hardcoding hosts in .env does not
scale. Learn Consul or use Kubernetes service DNS so services
register themselves and clients find them dynamically.

**7. API Gateway Pattern**
Instead of Authentication calling Products directly, put a
dedicated gateway in front. All external traffic hits the
gateway, which routes to the right service. Internal services
still communicate via gRPC.

**8. Interceptors / Middleware in gRPC**
Add logging, tracing, authentication, and rate limiting as
middleware on your gRPC server — same concept as Laravel
middleware but for gRPC.