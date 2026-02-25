<?php

require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

$conn = db_connect();

$q = isset($_GET['query']) ? trim($_GET['query']) : '';
if (mb_strlen($q) < 2) { echo json_encode([]); exit; }

// Busca por nome ou matrícula: usar LIKE seguro
$like = $q.'%';
$sql = "SELECT id, nome, matricula FROM socios WHERE nome LIKE ? OR matricula LIKE ? ORDER BY nome LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while($row = $res->fetch_assoc()) {
  $out[] = [
    'id' => (int)$row['id'],
    'nome' => $row['nome'],
    'matricula' => $row['matricula']
  ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
?>