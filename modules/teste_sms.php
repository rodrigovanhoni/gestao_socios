<?php

// =============================
// CONFIGURAÇÕES
// =============================
$apiKey    = "43507e46";
$apiSecret = "LpcjAXNknjcQPM5P";
$to        = "5541984849370"; // número com DDI + DDD (sem +)
$from      = "Vonage APIs";
$message   = "Teste de SMS enviado via PHP + cURL";

// =============================
// URL da API
// =============================
$url = "https://rest.nexmo.com/sms/json";

// =============================
// DADOS DO POST
// =============================
$postData = [
    "from"       => $from,
    "text"       => $message,
    "to"         => $to,
    "api_key"    => $apiKey,
    "api_secret" => $apiSecret
];

// =============================
// INICIA O CURL
// =============================
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Executa
$response = curl_exec($ch);

// Verifica erro
if (curl_errno($ch)) {
    echo "Erro no cURL: " . curl_error($ch);
} else {
    echo "<pre>";
    print_r(json_decode($response, true));
    echo "</pre>";
}

curl_close($ch);

?>