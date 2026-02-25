<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); throw new Exception('Acesso negado'); }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Método inválido');
   // if (!csrf_token_validate($_POST['csrf_token'] ?? null)) throw new Exception('CSRF inválido');

    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $diretor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $status = trim($_POST['status'] ?? '');
    $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';

    if ($id <= 0) throw new Exception('ID inválido');
    if (!in_array($status, ['pendente', 'aprovada', 'negada', 'cancelada'], true)) throw new Exception('Status inválido');
    // Para negada/cancelada, motivo é obrigatório
    if (in_array($status, ['negada','cancelada'], true)) {
        if ($motivo === '' || mb_strlen($motivo) < 3) throw new Exception('Informe um motivo (mín. 3 caracteres)');
    }
    
    $conn = db_connect();

    // Atualiza status
    $stmt = $conn->prepare("UPDATE reservas_chacara SET status = ?, diretor_id = ?, 
                                        motivo_cancelamento = ?, updated_at = NOW() WHERE id = ?");

    $stmt->bind_param('sisi', $status, $diretor_id, $motivo, $id);
    if (!$stmt->execute()) throw new Exception('Falha ao atualizar status');

    echo json_encode(['success'=>true, 'message'=>'Status atualizado para '.$status]);
} catch (Exception $e) {
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
