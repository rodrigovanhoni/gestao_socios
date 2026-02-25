<?php
header('Content-Type: application/json');
require_once '../includes/db.php';

try {
    $dependente_id = intval($_POST['dependente_id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if (!$dependente_id || !in_array($acao, ['homologar', 'rejeitar'])) {
        throw new Exception('Ação inválida ou ID não fornecido.');
    }

    $conn = db_connect();

    if ($acao === 'homologar') {
        $stmt = $conn->prepare("UPDATE dependentes SET status = 'homologado' WHERE id = ?");
        $stmt->bind_param('i', $dependente_id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Dependente homologado com sucesso.']);
        } else {
            throw new Exception('Erro ao homologar o dependente.');
        }
    } elseif ($acao === 'rejeitar') {
        $motivo = $_POST['motivo'] ?? '';

        if (empty($motivo)) {
            throw new Exception('É necessário informar um motivo para a rejeição.');
        }

        $stmt = $conn->prepare("UPDATE dependentes SET status = 'reprovado', motivo_rejeicao = ? WHERE id = ?");
        $stmt->bind_param('si', $motivo, $dependente_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Dependente reprovado com sucesso.']);
        } else {
            throw new Exception('Erro ao rejeitar o dependente.');
        }
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}