<?php
$apiKey = 'SK_KWT_vVZlnnAqu8jRByOWaRPNId4ShzEDNt256dvnjebuyzo52dXjAfRx2ixW5umjWSUx';
$ch = curl_init('https://apitest.myfatoorah.com/v2/SendPayment');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['InvoiceValue' => 10, 'CustomerName' => 'Test User', 'DisplayCurrencyIso' => 'KWD']),
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json']
]);
$resp = curl_exec($ch);
echo "HTTP: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
echo "RESP: " . $resp . "\n";
