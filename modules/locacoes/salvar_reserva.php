<?php
// modules/chacara/salvar_reserva_chacara.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=UTF-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido');
  }

  require_once __DIR__ . '/../../includes/db.php';
  require_once __DIR__ . '/../../includes/helpers.php';

  // CSRF
  $csrf = $_POST['csrf_token'] ?? null;
  if (!csrf_token_validate($csrf, 3600)) {
    http_response_code(403);
    throw new Exception('Falha de segurança (CSRF). Atualize a página.');
  }

  // Rate limit
  if (!rate_limit_check('ch_save_'.($_SERVER['REMOTE_ADDR'] ?? 'ip'), 10, 300)) {
    http_response_code(429);
    throw new Exception('Muitas tentativas, tente em alguns minutos.');
  }

  $conn = db_connect();

  // Campos do formulário
  $data_reserva       = trim($_POST['data_reserva'] ?? '');
  $tipo_locatario_in  = trim(strtolower($_POST['tipo_locatario'] ?? 'socio')); // socio|dependente|parente
  $dependente_id      = isset($_POST['dependente_id']) ? (int)$_POST['dependente_id'] : null;
  $nome_parente       = trim($_POST['nome_parente'] ?? '');
  $contato            = trim($_POST['contato'] ?? '');
  $tipo_reserva       = trim($_POST['tipo_reserva'] ?? 'padrao');
  $responsavel        = trim($_POST['responsavel_reserva'] ?? '');
  $observacoes        = trim($_POST['observacoes'] ?? '');

  // Valores
  $valor_total   = isset($_POST['valor_total']) ? (float)$_POST['valor_total'] : 0.0;
  $valor_pago    = isset($_POST['valor_pago']) ? (float)$_POST['valor_pago'] : 0.0;
  $valor_a_pagar = isset($_POST['valor_a_pagar']) ? (float)$_POST['valor_a_pagar'] : 0.0;
  $desconto      = isset($_POST['desconto']) ? (float)$_POST['desconto'] : 0.0;
  $motivo_desc   = trim($_POST['motivo_desconto'] ?? '');

  // Validações
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_reserva) || !strtotime($data_reserva)) {
    throw new Exception('Data inválida');
  }
  if ($contato === '' || strlen(preg_replace('/\D/','',$contato)) < 10) {
    throw new Exception('Telefone de contato inválido');
  }

  // Sessão do sócio (ajuste conforme sua sessão)
  $socio_id = isset($_SESSION['veic_socio_id']) ? (int)$_SESSION['veic_socio_id'] : 0;
  if ($socio_id <= 0) {
    throw new Exception('Sessão inválida. Entre novamente.');
  }

// Agora a tabela aceita 'dependente' no enum
$tipo_locatario = $tipo_locatario_in;
if (!in_array($tipo_locatario, ['socio','dependente','parente','externo'], true)) {
  $tipo_locatario = 'socio';
}
  // Nome do locatário
  if ($tipo_locatario_in === 'parente') {
    if ($nome_parente === '') throw new Exception('Informe o nome do parente/convidado');
    $nome_locatario = $nome_parente;
  } else {
    // Busca nome do sócio
    $stmtS = $conn->prepare('SELECT nome FROM socios WHERE id=? LIMIT 1');
    $stmtS->bind_param('i', $socio_id);
    $stmtS->execute();
    $nome_socio = $stmtS->get_result()->fetch_column();
    $stmtS->close();
    if (!$nome_socio) throw new Exception('Sócio não encontrado');
    $nome_locatario = $nome_socio;

    // Se for dependente, anexa nota
    if ($tipo_locatario_in === 'dependente' && $dependente_id) {
      $stmtD = $conn->prepare('SELECT nome FROM dependentes WHERE id=? AND socio_id=? AND status="homologado" LIMIT 1');
      $stmtD->bind_param('ii', $dependente_id, $socio_id);
      $stmtD->execute();
      $nome_dep = $stmtD->get_result()->fetch_column();
      $stmtD->close();
      if (!$nome_dep) throw new Exception('Dependente inválido para este sócio');
      $observacoes = ($observacoes !== '' ? $observacoes.' ' : '')."(Reserva p/ dependente: {$nome_dep})";
    }
  }

  // Disponibilidade: pendente/aprovada bloqueia
  $stmtC = $conn->prepare("SELECT 1 FROM reservas_chacara WHERE data_reserva = ? AND status IN ('pendente','aprovada') LIMIT 1");
  $stmtC->bind_param('s', $data_reserva);
  $stmtC->execute();
  if ($stmtC->get_result()->fetch_row()) {
    throw new Exception('A data escolhida já está ocupada');
  }
  $stmtC->close();

  // Derivados
  $ano_reserva = (int)date('Y', strtotime($data_reserva));
  if ($valor_total < 0) $valor_total = 0.0;
  if ($valor_pago < 0) $valor_pago = 0.0;
  if ($desconto < 0) $desconto = 0.0;
  if ($valor_a_pagar <= 0) {
    $valor_a_pagar = max(0.0, $valor_total - $valor_pago - $desconto);
  }
  $status = 'pendente';

  // Inserção
  $sql = "INSERT INTO reservas_chacara
            (socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva, responsavel_reserva,
             data_reserva, valor_total, valor_pago, valor_a_pagar, observacoes, status,
             diretor_id, ano_reserva, desconto, motivo_desconto, motivo_cancelamento)
          VALUES
            (?, ?, ?, ?, ?, ?,
             ?, ?, ?, ?, ?, ?,
             NULL, ?, ?, ?, '')";

  $stmt = $conn->prepare($sql);
  if (!$stmt) throw new Exception('Falha ao preparar inserção');

  // Tipos: i s s s s s s d d d s s i d s  => 16 parâmetros + NULL embutido no SQL para diretor_id
  $types = 'issssssdddssids';
  $ok = $stmt->bind_param(
    $types,
    $socio_id,         // i
    $nome_locatario,   // s
    $tipo_locatario,   // s
    $contato,          // s
    $tipo_reserva,     // s
    $responsavel,      // s
    $data_reserva,     // s
    $valor_total,      // d
    $valor_pago,       // d
    $valor_a_pagar,    // d
    $observacoes,      // s
    $status,           // s
    $ano_reserva,      // i
    $desconto,         // d
    $motivo_desc       // s
  );
  if (!$ok) throw new Exception('Bind de parâmetros falhou');

  if (!$stmt->execute()) {
    throw new Exception('Erro ao salvar a reserva');
  }
  $stmt->close();

  echo json_encode([
    'ok' => true,
    'message' => 'Reserva registrada como pendente.',
    'data' => [
      'data_reserva'   => $data_reserva,
      'status'         => $status,
      'valor_total'    => $valor_total,
      'valor_pago'     => $valor_pago,
      'valor_a_pagar'  => $valor_a_pagar,
      'tipo_locatario' => $tipo_locatario_in
    ]
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
