<?php
require 'vendor/autoload.php';

$apiKey = 'rLtt6JWvbUHDDhsZnfpAhpYk4dxYDQkbcPTyGaKp2TYqQgG7FGZ5Th_WD53Oq8ebR5cWxnNjXnXUt_KuTLn7QrzHNYn-sA6YHQap-GNkwFR-cLyJaYLqlmp4WHkbGMMi3G0Q39iYVOLwU-nCNhKGd7g8-sCrNLDSrBcPJFeTlN-NDeUbZSN8g_1lQkFkBPg2bT08G87t_JW_VEY3B0dQuOsfmyzrr2yPCikUbLE7tSTGDE4JmBFiItiIH_PxoI8E1gSAxSE0yF3FqmU1I3FjQr-jLQiGYMNkOBCGSMdCF5NWz97bN4WQ-kDB4235rVt_IzDAfqDbsQigS_tYatKfMjkTsO-YP_bGcrlDja3ksO_3aHH6n-bYzmtaUBaxtTJSvDPsXt_HucAw2MmFM';

$data = [
    'InvoiceValue'       => 3800.0,
    'CustomerName'       => 'Test User',
    'DisplayCurrencyIso' => 'KWD',
    'CallBackUrl'        => 'http://127.0.0.1:8000/api/v1/payment/callback',
    'ErrorUrl'           => 'http://127.0.0.1:8000/api/v1/payment/error',
    'CustomerEmail'      => 'test3@saadny.com',
    'CustomerReference'  => 'subscription-27'
];

$ch = curl_init('https://apitest.myfatoorah.com/v2/SendPayment');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]
]);

$response = curl_exec($ch);
if(curl_errno($ch)){
    echo 'Curl error: ' . curl_error($ch) . "\n";
}
echo "HTTP Status: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
echo "RESPONSE:\n" . $response . "\n";
