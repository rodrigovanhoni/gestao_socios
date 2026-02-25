<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');
try {
  if (session_status() === PHP_SESSION_NONE) session_start();
  if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); throw new Exception('Acesso negado'); }

  $socio_id = (int)($_GET['socio_id'] ?? 0);
  if ($socio_id <= 0) { echo json_encode(['ok'=>true,'data'=>[]]); exit; }

  $conn = db_connect();
  $sql = "SELECT a.id, a.nome, b.nome as parentesco 
            FROM dependentes a 
            left join parentescos b on a.parentesco = b.id ,
            WHERE a.socio_id=? AND a.status='homologado' 
            ORDER BY a.nome ASC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $socio_id);
  $stmt->execute();
  $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok'=>false, 'message'=>$e->getMessage()]);
}