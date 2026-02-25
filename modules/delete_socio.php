<?php
require_once 'includes/db.php';
$conn = db_connect();

// Verificar se o ID foi passado na URL
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Verificar se o sócio existe no banco de dados
    $stmt = $conn->prepare("SELECT * FROM socios WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Sócio encontrado, executar exclusão
        $stmt = $conn->prepare("DELETE FROM socios WHERE id = ?");
        $stmt->bind_param('i', $id);

        if ($stmt->execute()) {
            // Redirecionar com mensagem de sucesso
            header("Location: index.php?route=lista_socios&status=success&message=Sócio excluído com sucesso!");
            exit;
        } else {
            // Redirecionar com mensagem de erro
            header("Location: index.php?route=lista_socios&status=error&message=Erro ao excluir o sócio.");
            exit;
        }
    } else {
        // Sócio não encontrado
        header("Location: index.php?route=lista_socios&status=error&message=Sócio não encontrado.");
        exit;
    }
} else {
    // ID não fornecido
    header("Location: index.php?route=lista_socios&status=error&message=ID do sócio não fornecido.");
    exit;
}

$conn->close();