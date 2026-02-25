<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

function log_tx($msg) {
  $file = __DIR__ . '/../../logs/reservas_criar.log';
  @file_put_contents($file, '['.date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}

// Escapa e formata literal para log de SQL (não usar para executar; apenas log)
function util_to_sql_literal(mysqli $conn, $val, string $type) {
  if ($val === null) return 'NULL';
  // type hints: i, d, s
  if ($type === 'i') return (string)(int)$val;
  if ($type === 'd') return is_numeric($val) ? (string)(0 + $val) : '0';
  // strings
  return "'" . $conn->real_escape_string((string)$val) . "'";
}

// Constrói uma query “renderizada” para log a partir de SQL com ? e arrays de types/vals
function util_render_sql(mysqli $conn, string $sql, string $types, array $vals) {
  $out = '';
  $pos = 0; $i = 0;
  for ($k = 0; $k < strlen($sql); $k++) {
    if ($sql[$k] === '?' && isset($types[$i])) {
      $out .= util_to_sql_literal($conn, $vals[$i] ?? null, $types[$i]);
      $i++;
    } else {
      $out .= $sql[$k];
    }
  }
  return $out;
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido.');
  }

  // Entrada
  $socio_id         = isset($_POST['socio_id']) && $_POST['socio_id'] !== '' ? (int)$_POST['socio_id'] : null;
  $dependente_id         = isset($_POST['dependente']) && $_POST['dependente'] !== '' ? (int)$_POST['dependente'] : null;
  $nome_locatario   = trim($_POST['nome_locatario'] ?? '');
  $tipo_locatario   = strtolower(trim($_POST['tipo_locatario'] ?? 'socio'));
  $contato          = trim($_POST['contato'] ?? '');
  $tipo_reserva     = trim($_POST['tipo_reserva'] ?? 'padrao');
  $responsavel      = trim($_POST['responsavel_reserva'] ?? '');
  $data_reserva     = trim($_POST['data_reserva'] ?? '');
  $valor_total      = (float)str_replace(',', '.', $_POST['valor_total'] ?? 0);
  $valor_pago       = (float)str_replace(',', '.', $_POST['valor_pago'] ?? 0);
  $valor_a_pagar    = (float)str_replace(',', '.', $_POST['valor_a_pagar'] ?? 0);
  $desconto         = (float)str_replace(',', '.', $_POST['desconto'] ?? 0);
  $motivo_desconto  = trim($_POST['motivo_desconto'] ?? '');
  $observacoes      = trim($_POST['observacoes'] ?? '');
  $status           = strtolower(trim($_POST['status'] ?? 'pendente'));
  $motivo_cancel    = trim($_POST['motivo_cancelamento'] ?? '');

  log_tx("POST: ".json_encode([
    'socio_id'=>$socio_id,'nome_locatario'=>$nome_locatario,'tipo_locatario'=>$tipo_locatario,'contato'=>$contato,
    'tipo_reserva'=>$tipo_reserva,'responsavel'=>$responsavel,'data_reserva'=>$data_reserva,
    'valor_total'=>$valor_total,'valor_pago'=>$valor_pago,'valor_a_pagar'=>$valor_a_pagar,
    'desconto'=>$desconto,'motivo_desconto'=>$motivo_desconto,'observacoes'=>$observacoes,
    'status'=>$status,'motivo_cancelamento'=>$motivo_cancel,'dependente_id'=>$dependente_id
  ], JSON_UNESCAPED_UNICODE));

  // Validações
  if ($nome_locatario === '') throw new Exception('Nome do locatário é obrigatório.'); 
  if (!in_array($tipo_locatario, ['socio','dependente','parente','externo'], true)) throw new Exception('Tipo de locatário inválido.'); 
  if ($data_reserva === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_reserva)) throw new Exception('Data da reserva inválida.'); 
  if (!in_array($status, ['pendente','aprovada','negada','cancelada'], true)) throw new Exception('Status inválido.'); 
  if ($status === 'cancelada' && $motivo_cancel === '') throw new Exception('Informe o motivo do cancelamento.'); 

  // Exclusividade de dia
  $chk = $conn->prepare("SELECT id FROM reservas_chacara WHERE data_reserva = ? LIMIT 1");
  if (!$chk) throw new Exception('Falha ao preparar verificação: '.$conn->error); 
  $chk->bind_param('s', $data_reserva);
  $chk->execute();
  if ($chk->get_result()->fetch_assoc()) throw new Exception('Dia já reservado. Escolha outra data.');

  if (in_array($tipo_locatario, ['socio','dependente','parente'], true) && $socio_id === null)
     throw new Exception('Vincule o sócio para este tipo de locatário.');

  if (in_array($tipo_locatario, ['dependente'], true) && $dependente_id === null)
     throw new Exception('Vincule o dependente para este tipo de locatário.');

  // Sessão/diretor
  if (session_status() === PHP_SESSION_NONE) session_start();  
  $diretor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;  

  $ano_reserva = (int)date('Y', strtotime($data_reserva));  

  if ($socio_id === null) {
    $sql = "INSERT INTO reservas_chacara
        (socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva, responsavel_reserva,
        data_reserva, valor_total, valor_pago, valor_a_pagar, observacoes, status, diretor_id,
        created_at, updated_at, ano_reserva, desconto, motivo_desconto, motivo_cancelamento)
        VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)";

        $types = "ssssssddds"  // nome..observacoes (10 + 1 = 11? contar abaixo)
                . "s"          // status → s
                . "i"          // diretor_id → i
                . "i"          // ano_reserva → i
                . "d"          // desconto → d
                . "s"          // motivo_desconto → s
                . "s";         // motivo_cancelamento → s

        $vals = [
        $nome_locatario,
        $tipo_locatario,
        $contato,
        $tipo_reserva,
        $responsavel,
        $data_reserva,
        $valor_total,
        $valor_pago,
        $valor_a_pagar,
        $observacoes,
        $status,        // s
        $diretor_id,    // i
        $ano_reserva,   // i
        $desconto,      // d
        $motivo_desconto, // s
        $motivo_cancel  // s
        ];  
  } else 
  if ($dependente_id === null) 
  {
    $sql = "INSERT INTO reservas_chacara
    (socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva, responsavel_reserva,
    data_reserva, valor_total, valor_pago, valor_a_pagar, observacoes, status, diretor_id,
    created_at, updated_at, ano_reserva, desconto, motivo_desconto, motivo_cancelamento)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)";

    $types = "issssssddds"  // até observacoes (11 + 1 = 12? ver abaixo)
            . "s"           // status (12º) → s
            . "i"           // diretor_id (13º) → i
            . "i"           // ano_reserva (14º valor após NOWs) → i
            . "d"           // desconto (15º) → d
            . "s"           // motivo_desconto (16º) → s
            . "s";          // motivo_cancelamento (17º) → s

    $vals = [
    $socio_id,
    $nome_locatario,
    $tipo_locatario,
    $contato,
    $tipo_reserva,
    $responsavel,
    $data_reserva,
    $valor_total,
    $valor_pago,
    $valor_a_pagar,
    $observacoes,
    $status,       // s
    $diretor_id,   // i
    $ano_reserva,  // i
    $desconto,     // d
    $motivo_desconto, // s
    $motivo_cancel // s
    ];  
  }
  else 
    {
    $sql = "INSERT INTO reservas_chacara
    (socio_id, dependente_id, nome_locatario, tipo_locatario, contato, tipo_reserva, responsavel_reserva,
    data_reserva, valor_total, valor_pago, valor_a_pagar, observacoes, status, diretor_id,
    created_at, updated_at, ano_reserva, desconto, motivo_desconto, motivo_cancelamento)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)";

    $types = "iissssssddds"  // até observacoes (11 + 1 = 12? ver abaixo)
            . "s"           // status (12º) → s
            . "i"           // diretor_id (13º) → i
            . "i"           // ano_reserva (14º valor após NOWs) → i
            . "d"           // desconto (15º) → d
            . "s"           // motivo_desconto (16º) → s
            . "s";          // motivo_cancelamento (17º) → s

    $vals = [
    $socio_id,
    $dependente_id,
    $nome_locatario,
    $tipo_locatario,
    $contato,
    $tipo_reserva,
    $responsavel,
    $data_reserva,
    $valor_total,
    $valor_pago,
    $valor_a_pagar,
    $observacoes,
    $status,       // s
    $diretor_id,   // i
    $ano_reserva,  // i
    $desconto,     // d
    $motivo_desconto, // s
    $motivo_cancel // s
    ];  
  }

  // Log detalhado
  log_tx("SQL: ".$sql);
  log_tx("TYPES: ".$types);
  log_tx("VALS: ".json_encode($vals, JSON_UNESCAPED_UNICODE));
  log_tx("SQL_RENDERED: ".util_render_sql($conn, $sql, $types, $vals));  

  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar inserção: '.$conn->error);  
  $st->bind_param($types, ...$vals);

  if (!$st->execute()) {
    log_tx("EXEC ERROR: errno={$st->errno} error={$st->error} sqlstate=".$conn->sqlstate);
    throw new Exception($st->error ?: 'Falha ao salvar.');  
  }

  $newId = $conn->insert_id ?? null;  

  // Conferência do que foi gravado
  $conf = null;
  if ($newId) {
    $qc = $conn->prepare("SELECT id, status, data_reserva, nome_locatario FROM reservas_chacara WHERE id=? LIMIT 1");
    if ($qc) { $qc->bind_param('i', $newId); $qc->execute(); $conf = $qc->get_result()->fetch_assoc(); }  
  }
  log_tx("INSERTED: id={$newId} conf=".json_encode($conf));  

  echo json_encode([
    'ok'=>true,
    'id'=>$newId,
    'status_recebido'=>$status,
    'status_gravado'=>$conf['status'] ?? null,
    'sql_rendered'=> util_render_sql($conn, $sql, $types, $vals),
    'message'=>'Reserva criada com sucesso.'
  ], JSON_UNESCAPED_UNICODE);  

} catch (Throwable $e) {
  log_tx("EXCEPTION: ".$e->getMessage());
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);  
}
