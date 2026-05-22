<?php

use App\Grpc\Product\ProductServiceInterface;

ob_start();

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

ob_end_clean();

ini_set('display_errors', 'stderr');

use App\Grpc\Product\ProductServiceHandler;
use Spiral\RoadRunner\Worker;
use Spiral\RoadRunner\GRPC\Server;

$server = new Server(new \Spiral\RoadRunner\GRPC\Invoker());
$server->registerService(ProductServiceInterface::class, new ProductServiceHandler());
$server->serve(Worker::create());
