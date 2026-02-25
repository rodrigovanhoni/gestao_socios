<?php
session_start();
require_once 'includes/db.php';
$conn = db_connect();

$id = intval($_GET['id'] ?? 0);
$msg = '';
$usuario = null;

// Buscar informações do usuário
if ($id) {
    $stmt = $conn->prepare("SELECT username, tipo_usuario FROM usuarios WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $usuario = $result->fetch_assoc();
    $stmt->close();
}

// Processa confirmação de exclusão
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $id) {
    // Não permitir que o usuário exclua a si mesmo (boa prática)
    if ($_SESSION['user_id'] == $id) {
        $msg = "Você não pode excluir o próprio usuário logado!";
    } else {
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id=?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            header("Location: usuarios.php?msg=excluido");
            exit;
        } else {
            $msg = "Erro ao excluir usuário.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Excluir Usuário</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4 shadow-lg">
                <h3 class="mb-4 text-danger text-center">Confirmação de Exclusão</h3>
                <?php if ($msg): ?>
                    <div class="alert alert-danger"><?=$msg?></div>
                <?php endif; ?>
                <?php if ($usuario): ?>
                    <p class="mb-4 text-center">
                        Tem certeza que deseja excluir o usuário <strong><?=htmlspecialchars($usuario['username'])?></strong>
                        (tipo: <b><?=htmlspecialchars($usuario['tipo_usuario'])?></b>)?
                    </p>
                    <form method="post" class="d-flex justify-content-center gap-3">
                        <button type="submit" class="btn btn-danger">Sim, Excluir</button>
                        <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning text-center">Usuário não encontrado.</div>
                    <div class="text-center">
                        <a href="usuarios.php" class="btn btn-secondary mt-2">Voltar</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>