<?php
// modules/telefones/salvar_telefone.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) 
  session_start();

header('Content-Type: application/json; charset=UTF-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido');
  }

  require_once __DIR__ . '/../includes/db.php';
  require_once __DIR__ . '/../includes/helpers.php';

  // CSRF
  /*$csrf = $_POST['csrf_token'] ?? null;
  if (!csrf_token_validate($csrf, 3600)) {
    http_response_code(403);
    throw new Exception('Falha de segurança (CSRF). Atualize a página.');
  }

  // Rate limit simples
  if (!rate_limit_check('tel_save_'.($_SERVER['REMOTE_ADDR'] ?? 'ip'), 30, 300)) {
    http_response_code(429);
    throw new Exception('Muitas operações. Aguarde um pouco.');
  }*/

  $conn = db_connect();


  $socio_id = intval($_POST['socio_id'] ?? 0);
 
  
  if ($socio_id <= 0) throw new Exception('Sessão inválida. Entre novamente.');
  // Inputs
  $numero = trim($_POST['numero'] ?? '');
  $tipo   = trim(strtolower($_POST['tipo'] ?? ''));

  // Validações
  $num_digits = preg_replace('/\D/', '', $numero);
  if (strlen($num_digits) < 10 || strlen($num_digits) > 11) {
    throw new Exception('Telefone inválido.');
  }
  $tipos_permitidos = ['residencial','celular','comercial'];
  if (!in_array($tipo, $tipos_permitidos, true)) {
    throw new Exception('Tipo de telefone inválido.');
  }

  // Normaliza formato do número (mantém seu padrão visual)
  if (strlen($num_digits) === 11) {
    // (99) 99999-9999
    $numero_fmt = sprintf('(%s) %s-%s', substr($num_digits,0,2), substr($num_digits,2,5), substr($num_digits,7,4));
  } else {
    // (99) 9999-9999
    $numero_fmt = sprintf('(%s) %s-%s', substr($num_digits,0,2), substr($num_digits,2,4), substr($num_digits,6,4));
  }

  // Insert (ajuste o nome da tabela/colunas conforme seu schema)
  // Exemplo de tabela: telefones(id INT AI PK, socio_id INT, numero VARCHAR(20), tipo ENUM, created_at TS)
  $sql = "INSERT INTO telefones (socio_id, numero, tipo) VALUES (?, ?, ?)";
  $stmt = $conn->prepare($sql);
  if (!$stmt) throw new Exception('Falha ao preparar inserção.');

  $types = 'iss';
  if (!$stmt->bind_param($types, $socio_id, $numero_fmt, $tipo)) {
    throw new Exception('Bind de parâmetros falhou.');
  }
  if (!$stmt->execute()) throw new Exception('Erro ao salvar telefone.');
  $newId = $stmt->insert_id;
  $stmt->close();

  echo json_encode([
    'ok' => true,
    'message' => 'Telefone salvo com sucesso.',
    'data' => [
      'id' => $newId,
      'numero' => $numero_fmt,
      'tipo' => $tipo
    ]
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'message' => $e->getMessage().$socio_id]);
}
