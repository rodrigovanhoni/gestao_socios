<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/db.php';
$conn = db_connect();

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['success' => false, 'message' => 'Sessão expirada. Faça login novamente.']); exit;
}

$userId = (int)$_SESSION['user_id'];

$senhaAtual = $_POST['senha_atual'] ?? '';
$novaSenha  = $_POST['nova_senha'] ?? '';
$confirma   = $_POST['confirmar_senha'] ?? '';

if (!$senhaAtual || !$novaSenha || !$confirma) {
  echo json_encode(['success' => false, 'message' => 'Preencha todos os campos.']); exit;
}
if ($novaSenha !== $confirma) {
  echo json_encode(['success' => false, 'message' => 'As senhas não conferem.']); exit;
}
if (strlen($novaSenha) < 6) {
  echo json_encode(['success' => false, 'message' => 'A nova senha deve ter ao menos 6 caracteres.']); exit;
}

// Busca hash atual
$stmt = $conn->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
  echo json_encode(['success' => false, 'message' => 'Usuário não encontrado.']); exit;
}
$hashAtual = $res->fetch_assoc()['senha_hash'] ?? '';

if (!password_verify($senhaAtual, $hashAtual)) {
  echo json_encode(['success' => false, 'message' => 'Senha atual incorreta.']); exit;
}

// Atualiza nova senha
$novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
$up = $conn->prepare('UPDATE usuarios SET senha_hash = ?, updated_at = NOW() WHERE id = ?');
$up->bind_param('si', $novoHash, $userId);
$up->execute();

echo json_encode(['success' => true, 'message' => 'Senha alterada com sucesso.']);
