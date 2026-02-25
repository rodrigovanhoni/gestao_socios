<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/db.php';

function log_v($msg){
  @file_put_contents(__DIR__.'/../../logs/veiculo_criar.log','['.date('Y-m-d H:i:s').'] '.$msg.PHP_EOL, FILE_APPEND);
}

try{
  if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); throw new Exception('Método inválido.'); }
  if (session_status()===PHP_SESSION_NONE) session_start();
  $diretor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

  $socio_id   = isset($_POST['socio_id']) ? (int)$_POST['socio_id'] : 0;
  $tipo       = strtolower(trim($_POST['passageiro_tipo'] ?? ''));
  $depend_id  = isset($_POST['dependente_id']) && $_POST['dependente_id']!=='' ? (int)$_POST['dependente_id'] : null;
  $acomp      = isset($_POST['numero_acompanhantes']) ? max(0,(int)$_POST['numero_acompanhantes']) : 0;
  $destino    = trim($_POST['destino'] ?? '');
  $tel        = trim($_POST['telefone_contato'] ?? '');
  $data       = trim($_POST['data_viagem'] ?? '');
  $hora       = trim($_POST['hora_consulta'] ?? '');
  $motivo     = trim($_POST['motivo_viagem'] ?? '');
  $obs        = trim($_POST['observacoes'] ?? '');
  $status     = strtolower(trim($_POST['status'] ?? 'pendente'));

  log_v('POST '.json_encode(compact('socio_id','tipo','depend_id','acomp','destino','tel','data','hora','motivo','status'), JSON_UNESCAPED_UNICODE));

  if (!in_array($tipo, ['socio','dependente'], true)) throw new Exception('Tipo de passageiro inválido.');
  if ($socio_id<=0) throw new Exception('Informe o sócio.');
  if ($tipo==='dependente' && ($depend_id===null || $depend_id<=0)) throw new Exception('Informe o dependente.');
  if ($data==='' || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$data)) throw new Exception('Data inválida.');
  if ($hora==='' || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/',$hora)) throw new Exception('Hora inválida.');
  if ($destino==='') throw new Exception('Informe o destino.');
  if (!in_array($status, ['pendente','aprovada','negada','cancelada'], true)) throw new Exception('Status inválido.');

  $dow = (int)date('w', strtotime($data));
  if ($dow===0 || $dow===6) throw new Exception('O veículo não viaja em finais de semana.');

  $conn = db_connect();

  // feriado
  $q = $conn->prepare("SELECT 1 FROM feriados WHERE data=? LIMIT 1");
  $q->bind_param('s',$data);
  $q->execute();
  if ($q->get_result()->fetch_row()) throw new Exception('Dia marcado como feriado.');

  // bloqueio
  $q = $conn->prepare("SELECT motivo FROM veiculo_bloqueios WHERE data=? LIMIT 1");
  $q->bind_param('s',$data);
  $q->execute();
  if ($row = $q->get_result()->fetch_assoc()) throw new Exception('Dia bloqueado: '.$row['motivo']);

  // capacidade
  $q = $conn->prepare("SELECT IFNULL(SUM(1+numero_acompanhantes),0) AS usados
                       FROM agenda_veiculo
                       WHERE data_viagem=? AND status IN ('pendente','aprovada')");
  $q->bind_param('s',$data);
  $q->execute();
  $usados = (int)($q->get_result()->fetch_assoc()['usados'] ?? 0);
  $novo_total = $usados + (1 + $acomp);
  if ($novo_total > 6) throw new Exception('Capacidade excedida para o dia (máx. 6).');

  $sql = "INSERT INTO agenda_veiculo
  (socio_id, passageiro_tipo, dependente_id, numero_acompanhantes, destino, telefone_contato,
   data_viagem, hora_consulta, motivo_viagem, observacoes, status, diretor_id, created_at, updated_at)
  VALUES (?,?,?,?,?,?,?,?,?,?,?, ?, NOW(), NOW())";

$st = $conn->prepare($sql);
if (!$st) throw new Exception('Falha ao preparar inserção.');

// Tipos: i s i i s s s s s s s i  → 12 tipos
$types = 'isiisssssssi';

// Se dependente_id pode ser NULL, use duas SQLs:
// 1) com dependente_id = NULL literal (remova o 3º ? e o 3º tipo 'i')
// 2) com placeholder quando houver id
// Para manter simples aqui, vamos enviar 0 quando vazio e uma constraint no backend já bloqueia tipo=dependente sem dependente_id.

$st->bind_param(
  $types,
  $socio_id,       // i
  $tipo,           // s
  $depend_id,      // i
  $acomp,          // i
  $destino,        // s
  $tel,            // s
  $data,           // s
  $hora,           // s
  $motivo,         // s
  $obs,            // s
  $status,         // s
  $diretor_id      // i
);

  if (!$st->execute()) throw new Exception($st->error ?: 'Falha ao salvar.');
  $newId = $conn->insert_id;

  // agregado atualizado
  $q = $conn->prepare("SELECT
      IFNULL(SUM(1+numero_acompanhantes),0) AS total_pessoas,
      DATE_FORMAT(SUBTIME(MIN(hora_consulta),'02:00:00'), '%H:%i') AS saida_prevista
    FROM agenda_veiculo
    WHERE data_viagem=? AND status IN ('pendente','aprovada')");
  $q->bind_param('s',$data);
  $q->execute();
  $agg = $q->get_result()->fetch_assoc();

  echo json_encode(['ok'=>true,'id'=>$newId,'agg'=>$agg,'message'=>'Agendamento criado.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e){
  log_v('ERR '.$e->getMessage());
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
