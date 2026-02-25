<?php
// modules/telefones/excluir_telefone.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=UTF-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido');
  }

  require_once __DIR__ . '/../includes/db.php';
  require_once __DIR__ . '/../includes/helpers.php';

  

  $conn = db_connect();

    // Input
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  if ($id <= 0) throw new Exception('Telefone inválido.');

     // Delete restrito ao sócio
      $sql = "DELETE FROM telefones WHERE id=? LIMIT 1";
      $stmt = $conn->prepare($sql);
      if (!$stmt) throw new Exception('Falha ao preparar exclusão.');
      if (!$stmt->bind_param('i', $id)) {
        throw new Exception('Bind de parâmetros falhou.');
      }
      if (!$stmt->execute()) throw new Exception('Erro ao excluir telefone.');
      $affected = $stmt->affected_rows;
      $stmt->close();

      if ($affected < 1) throw new Exception('Telefone não encontrado para este sócio.');
  
      echo json_encode(['ok' => true, 'message' => 'Telefone excluído.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
