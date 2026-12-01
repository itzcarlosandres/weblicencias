<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $order = App\Models\Order::findOrFail((int) $argv[1]);
    app(App\Services\OrderService::class)->deliverOrder($order);
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception).': '.$exception->getCode());
    exit(1);
}
