<?php
// modules/chacara/listar_status.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=UTF-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    throw new Exception('Método inválido');
  }

  // Sanitização de entrada
  $ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
  $mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('n');
  if ($ano < 1970 || $ano > 2100) $ano = (int)date('Y');
  if ($mes < 1 || $mes > 12) $mes = (int)date('n');

  // Conexão (ajuste para seu bootstrap de DB)
  require_once __DIR__ . '/../../includes/db.php';
  $conn = db_connect();

  // Busca status do mês
  $sql = "SELECT data_reserva, status
          FROM reservas_chacara
          WHERE YEAR(data_reserva) = ? AND MONTH(data_reserva) = ?";
  $stmt = $conn->prepare($sql);
  if (!$stmt) throw new Exception('Falha ao preparar consulta');

  $stmt->bind_param('ii', $ano, $mes);
  $stmt->execute();
  $res = $stmt->get_result();

  // Consolidação por data: aprovadas > pendentes; negada/cancelada não bloqueiam
  $prio = ['aprovada' => 2, 'pendente' => 1];
  $map = []; // data => status escolhido
  while ($row = $res->fetch_assoc()) {
    $d = $row['data_reserva'] ?? '';
    $st = strtolower(trim($row['status'] ?? ''));
    if (!$d) continue;
    if (!isset($prio[$st])) continue; // ignora cancelada/negada/empty

    if (!isset($map[$d]) || $prio[$st] > $prio[$map[$d]]) {
      $map[$d] = $st; // mantém o de maior prioridade
    }
  }
  $stmt->close();

  // Monta resposta
  $data = [];
  foreach ($map as $d => $st) {
    $data[] = ['data_reserva' => $d, 'status' => $st];
  }

  echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
