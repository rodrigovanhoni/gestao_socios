<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

try {
  $q = trim($_GET['q'] ?? '');
  if ($q === '' || mb_strlen($q) < 2) {
    echo json_encode(['ok'=>true, 'items'=>[]]); exit;
  }

  $qLike = '%' . $q . '%';
  $sql = "SELECT id, nome, cpf, matricula
          FROM socios
          WHERE nome LIKE ? OR cpf LIKE ? OR matricula LIKE ?
          ORDER BY nome ASC
          LIMIT 20";
  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar busca.');
  $st->bind_param('sss', $qLike, $qLike, $qLike);
  $st->execute();
  $rs = $st->get_result();
  $items = [];
  while ($row = $rs->fetch_assoc()) {
    $items[] = [
      'id' => (int)$row['id'],
      'nome' => $row['nome'],
      'cpf' => $row['cpf'],
      'matricula' => $row['matricula'],
      'label' => $row['nome'] . ' — ' . $row['cpf'] . ' — ' . $row['matricula'],
    ];
  }
  echo json_encode(['ok'=>true, 'items'=>$items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
