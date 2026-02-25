<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');
try {
  if (session_status() === PHP_SESSION_NONE) session_start();
  if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); throw new Exception('Acesso negado'); }

  $q = trim($_GET['q'] ?? '');
  $conn = db_connect();
  if ($q === '') {
    echo json_encode(['ok'=>true, 'data'=>[]]); exit;
  }
  $like = '%'.$q.'%';
  $sql = "SELECT id, nome, matricula, cpf FROM socios
          WHERE nome LIKE ? OR matricula LIKE ? OR cpf LIKE ?
          ORDER BY nome ASC LIMIT 50";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('sss', $like, $like, $like);
  $stmt->execute();
  $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()]);
}
