<?php
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Usuário não autenticado'
    ]);
    exit;
}

$visualizacao = $_POST['visualizacao'] ?? 'cards';
if (!in_array($visualizacao, ['cards', 'lista'])) {
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Parâmetro de visualização inválido'
    ]);
    exit;
}

$conn = db_connect();
$stmt = $conn->prepare("UPDATE usuarios SET preferencia_visualizacao = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Erro ao preparar SQL: ' . $conn->error
    ]);
    exit;
}
$stmt->bind_param('si', $visualizacao, $_SESSION['user_id']);
if ($stmt->execute()) {
    $_SESSION['preferencia_visualizacao'] = $visualizacao;
    echo json_encode([
        'status' => 'ok',
        'mensagem' => 'Preferência salva'
    ]);
} else {
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Erro ao executar SQL: ' . $stmt->error
    ]);
}
$stmt->close();