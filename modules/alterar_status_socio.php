<?php

session_start();


require_once '../includes/db.php';
$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?route=lista_socios4&status=error&message=Acesso+inválido');
    exit;
}

// Valide e sanitize os campos recebidos
$socio_id = isset($_POST['socio_id']) ? intval($_POST['socio_id']) : 0;
$novo_status_id = isset($_POST['novo_status_id']) ? intval($_POST['novo_status_id']) : 0;
$data_status = isset($_POST['data_status']) ? $_POST['data_status'] : '';
$motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
$tela = isset($_POST['tela']) ? trim($_POST['tela']) : '';



if (!$socio_id || !$novo_status_id || !$data_status || !$motivo) {
    header('Location: ../index.php?route=lista_socios4&status=error&message=Preencha+todos+os+campos');
    print_r($_POST);
    exit;
}

// 1. Atualiza o status do sócio
$stmt = $conn->prepare("UPDATE socios SET status_id = ? WHERE id = ?");
$stmt->bind_param("ii", $novo_status_id, $socio_id);
$ok = $stmt->execute();

// 2. Registra no histórico de status (opcional, mas recomendado)
$stmt2 = $conn->prepare("
    INSERT INTO log_status_socio 
        (socio_id, status_id, data_status, motivo, usuario_id) 
    VALUES (?, ?, ?, ?, ?)
");
$stmt2->bind_param("iissi", $socio_id, $novo_status_id, $data_status, $motivo, $_SESSION['user_id']);
$ok2 = $stmt2->execute();

if ($ok && $ok2) {
    header('Location: ../index.php?route='.$tela.'&status=success&message=Status+alterado+com+sucesso');
    exit;
} else {
    header('Location: ../index.php?route='.$tela.'&status=error&message=Não+foi+possível+alterar+o+status');
    exit;
}
?>