<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido.');
  }

  // Inputs
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) throw new Exception('ID inválido.');

  $socio_id = isset($_POST['socio_id']) && $_POST['socio_id'] !== '' ? (int)$_POST['socio_id'] : null;
  $nome_locatario = trim($_POST['nome_locatario'] ?? '');
  $tipo_locatario = trim($_POST['tipo_locatario'] ?? 'socio'); // socio|dependente|parente|externo
  $contato = trim($_POST['contato'] ?? '');
  $tipo_reserva = trim($_POST['tipo_reserva'] ?? 'padrao');
  $responsavel_reserva = trim($_POST['responsavel_reserva'] ?? '');
  $data_reserva = trim($_POST['data_reserva'] ?? '');
  $valor_total = (float)str_replace(',', '.', $_POST['valor_total'] ?? 0);
  $valor_pago = (float)str_replace(',', '.', $_POST['valor_pago'] ?? 0);
  $valor_a_pagar = (float)str_replace(',', '.', $_POST['valor_a_pagar'] ?? 0);
  $desconto = (float)str_replace(',', '.', $_POST['desconto'] ?? 0);
  $motivo_desconto = trim($_POST['motivo_desconto'] ?? '');
  $observacoes = trim($_POST['observacoes'] ?? '');
  $status = trim($_POST['status'] ?? 'pendente');
  $motivo_cancelamento = trim($_POST['motivo_cancelamento'] ?? '');

  if ($nome_locatario === '') throw new Exception('Nome do locatário é obrigatório.');
  if ($data_reserva === '') throw new Exception('Data da reserva é obrigatória.');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_reserva)) throw new Exception('Data inválida.');
  if (!in_array($tipo_locatario, ['socio','dependente','parente','externo'], true)) throw new Exception('Tipo de locatário inválido.');
  if (!in_array($status, ['pendente','aprovada','negada','cancelada'], true)) throw new Exception('Status inválido.');
  if ($status === 'cancelada' && $motivo_cancelamento === '') throw new Exception('Informe o motivo do cancelamento.');

  // Bloqueio: dia já reservado por outro registro
  $chk = $conn->prepare("SELECT id FROM reservas_chacara WHERE data_reserva = ? AND id <> ? LIMIT 1");
  if (!$chk) throw new Exception('Falha ao preparar validação.');
  $chk->bind_param('si', $data_reserva, $id);
  $chk->execute();
  $existe = $chk->get_result()->fetch_assoc();
  if ($existe) throw new Exception('Dia já reservado. Escolha outra data.');

  // Atualiza
  $sql = "UPDATE reservas_chacara
          SET socio_id = ?, nome_locatario = ?, tipo_locatario = ?, contato = ?, tipo_reserva = ?,
              responsavel_reserva = ?, data_reserva = ?, valor_total = ?, valor_pago = ?, valor_a_pagar = ?,
              desconto = ?, motivo_desconto = ?, observacoes = ?, status = ?, motivo_cancelamento = ?, updated_at = NOW()
          WHERE id = ?";
  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar atualização.');

  // socio_id pode ser null
  if ($socio_id === null) {
    $null = null;
    $st->bind_param(
      'bsssssssddddsssi',
      $null, $nome_locatario, $tipo_locatario, $contato, $tipo_reserva,
      $responsavel_reserva, $data_reserva, $valor_total, $valor_pago, $valor_a_pagar,
      $desconto, $motivo_desconto, $observacoes, $status, $motivo_cancelamento, $id
    );
    // Ajuste para binding de null em mysqli: use bind_param com tipos e setar $null via send_long_data se necessário.
    // Alternativa simples: dois prepares, um quando socio_id for null e outro quando não for.
  } else {
    $st = $conn->prepare(str_replace('socio_id = ?', 'socio_id = ?', $sql)); // mesma query
    $st->bind_param(
      'issssssddddssssi',
      $socio_id, $nome_locatario, $tipo_locatario, $contato, $tipo_reserva,
      $responsavel_reserva, $data_reserva, $valor_total, $valor_pago, $valor_a_pagar,
      $desconto, $motivo_desconto, $observacoes, $status, $motivo_cancelamento, $id
    );
  }

  if (!$st->execute()) throw new Exception($st->error ?: 'Falha ao salvar.');

  echo json_encode(['ok'=>true, 'message'=>'Reserva salva com sucesso..('.$status.')'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
