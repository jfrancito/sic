<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;

$baseUrl = env('REVOXEF_BASE_URL', 'https://api.integrations.revoxef.works');
$token = env('REVOXEF_API_TOKEN');

$res = Http::withToken($token)
    ->withHeaders(['Accept' => 'application/json'])
    ->get("{$baseUrl}/catalog/v1/items", ['limit' => 5]);

if ($res->successful()) {
    $payload = $res->json();
    echo "Keys in first item: " . implode(', ', array_keys($payload['data'][0] ?? [])) . "\n";
    print_r($payload['data'][0] ?? 'No data');
} else {
    echo "Error: " . $res->status() . "\n";
    echo $res->body();
}
