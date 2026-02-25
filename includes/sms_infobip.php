<?php
// helpers/sms_infobip.php


// Configure aqui ou injete por variável de ambiente
if (!function_exists('infobip_get_api_key')) {
  function infobip_get_api_key(): string {
    // Retorna o header Authorization completo, incluindo prefixo 'App '
    // Ideal: ler de variável de ambiente ou config segura
    //$key = getenv('INFOBIP_API_KEY'); // valor sem 'App ' (ex.: xxxxxx)
    //if ($key) return 'App ' . $key;

    // Alternativa: definir em arquivo de config
    // return 'App SEU_API_KEY_AQUI';
    $apiKey = 'App 7d7c21c8c9708bd2a82e5dee341403e0-b8b85657-3455-4dc9-9db3-e200bb3494e1';
    
    return $apiKey;

    throw new Exception('INFOBIP_API_KEY não configurada.');
  }
}

// Base URL da sua conta Infobip; se tiver subdomínio regional, ajuste aqui
if (!function_exists('infobip_get_base_url')) {
  function infobip_get_base_url(): string {
    // Tente via variável de ambiente
    //$base = getenv('INFOBIP_BASE_URL'); // ex.: https://{sub}.api.infobip.com

    $base = 'https://api.infobip.com';

    return $base ?: 'https://api.infobip.com';

  }
}

/**
 * Envia SMS via Infobip.
 * @param string $to   Número no formato E.164 (ex.: 5541999998888)
 * @param string $text Conteúdo do SMS
 * @param string|null $from Remetente provisionado na sua conta (opcional)
 * @return array Retorna array com 'http' e 'body' para debug se quiser
 * @throws Exception em falha HTTP ou cURL
 */
function sendSmsInfobip(string $to, string $text, ?string $from = null): array {
  if (!preg_match('/^\d{10,15}$/', $to)) {
    // Aceita dígitos, 10..15 (ex.: 55 + DDD + número)
    throw new InvalidArgumentException('Número de destino inválido (use E.164 sem sinais).');
  }
  if ($text === '') throw new InvalidArgumentException('Texto do SMS vazio.');

  $apiKey = infobip_get_api_key();            // ex.: 'App XXXXXX'
  $base   = rtrim(infobip_get_base_url(), '/');
  $url    = $base . '/sms/2/text/advanced';

  $payload = [
    'messages' => [[
      'destinations' => [['to' => $to]],
      'text' => $text,
    ]]
  ];
  if ($from) $payload['messages'][0]['from'] = $from;

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
      'Authorization: ' . $apiKey,
      'Content-Type: application/json',
      'Accept: application/json'
    ],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
  ]);

  $resp = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  if ($err) {
    throw new Exception('Erro cURL ao enviar SMS: ' . $err);
  }
  if ($http < 200 || $http >= 300) {
    // A API retorna JSON com detalhes de erro; devolva para log/observabilidade
    throw new Exception('Falha SMS (HTTP ' . $http . '): ' . $resp);
  }

  return ['http' => $http, 'body' => $resp];
}
