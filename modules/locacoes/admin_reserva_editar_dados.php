<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

try {
  $id = (int)($_GET['id'] ?? 0);
  if ($id <= 0) throw new Exception('ID inválido.');

  $sql = "SELECT id, socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva,
                 responsavel_reserva, data_reserva, valor_total, valor_pago, valor_a_pagar,
                 observacoes, status, diretor_id, created_at, updated_at, ano_reserva,
                 desconto, motivo_desconto, motivo_cancelamento
          FROM reservas_chacara
          WHERE id = ? LIMIT 1";
  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar consulta.');
  $st->bind_param('i', $id);
  $st->execute();
  $res = $st->get_result();
  if (!$res || !$res->num_rows) throw new Exception('Reserva não encontrada.');

  $r = $res->fetch_assoc();

  // Nome do sócio (opcional)
  $nomeSocio = '';
  if (!empty($r['socio_id'])) {
    $st2 = $conn->prepare("SELECT nome, cpf, matricula FROM socios WHERE id=? LIMIT 1");
    if ($st2) {
      $sid = (int)$r['socio_id'];
      $st2->bind_param('i', $sid);
      $st2->execute();
      $rs2 = $st2->get_result();
      if ($rs2 && $row2 = $rs2->fetch_assoc()) {
        $nomeSocio = $row2['nome'] ?? '';
      }
    }
  }

  echo json_encode(['ok'=>true, 'data'=>[
    'id' => (int)$r['id'],
    'socio_id' => isset($r['socio_id']) ? (int)$r['socio_id'] : null,
    'nome_socio' => $nomeSocio,
    'nome_locatario' => $r['nome_locatario'] ?? '',
    'tipo_locatario' => $r['tipo_locatario'] ?? '',
    'contato' => $r['contato'] ?? '',
    'tipo_reserva' => $r['tipo_reserva'] ?? '',
    'responsavel_reserva' => $r['responsavel_reserva'] ?? '',
    'data_reserva' => $r['data_reserva'] ?? '',
    'valor_total' => (string)$r['valor_total'],
    'valor_pago' => (string)$r['valor_pago'],
    'valor_a_pagar' => (string)$r['valor_a_pagar'],
    'desconto' => (string)$r['desconto'],
    'motivo_desconto' => $r['motivo_desconto'] ?? '',
    'observacoes' => $r['observacoes'] ?? '',
    'status' => $r['status'] ?? 'pendente',
    'motivo_cancelamento' => $r['motivo_cancelamento'] ?? '',
  ]], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
