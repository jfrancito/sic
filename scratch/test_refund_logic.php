<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Collection;

function formatDecimal($value, $decimals = 2)
{
    return number_format((float)($value ?: 0), $decimals, '.', '');
}

$jsonPath = 'public/toest_refund_amount.json';
if (!file_exists($jsonPath)) {
    die("File not found: $jsonPath\n");
}

$order = json_decode(file_get_contents($jsonPath), true);
$checks = $order['checks'] ?? [];

foreach ($checks as $check) {
    echo "Processing Check: " . $check['guid'] . "\n";
    $refund_amount = formatDecimal(collect($check['payments'] ?? [])->sum(function($p) {
        $amount = $p['refund']['refundAmount'] ?? 0;
        echo "  Payment " . $p['guid'] . " refund: " . $amount . "\n";
        return $amount;
    }));
    echo "Total Refund Calculated: " . $refund_amount . "\n";
}
