<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();

    // Verifica se o sócio foi verificado no fluxo do veículo
    if (!$_SESSION['veic_socio_id']) {
        echo json_encode(['ok'=>false, 'message'=>"erro na sessao"]); // sem erro, apenas sem dados
        exit;
    }

    $socio_id = (int)$_SESSION['veic_socio_id'];

    $conn = db_connect();

    // Ajuste nomes/condições conforme sua tabela real de dependentes
    $sql = "SELECT id, nome, parentesco
            FROM dependentes
            WHERE socio_id = ? AND (status = 'homologado')
            ORDER BY nome ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $socio_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_all(MYSQLI_ASSOC);

    echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage()]);
}
