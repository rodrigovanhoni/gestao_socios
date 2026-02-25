<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

$conn = db_connect();

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username     = trim($_POST['username']);
    $senha        = $_POST['senha'];
    $tipo_usuario = $_POST['tipo_usuario'];
    $socio_id     = empty($_POST['socio_id']) ? null : intval($_POST['socio_id']);

    // Validação simples
    if (empty($username) || empty($senha)) {
        $mensagem = "Usuário e senha são obrigatórios!";
    } else {
        // Verifica se já existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $mensagem = "Usuário já existe!";
        } else {
            // Hash seguro da senha
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmtIns = $conn->prepare(
                "INSERT INTO usuarios (socio_id, username, senha_hash, tipo_usuario) VALUES (?, ?, ?, ?)"
            );
            $stmtIns->bind_param("isss", $socio_id, $username, $senha_hash, $tipo_usuario);
            if ($stmtIns->execute()) {
                $mensagem = "Usuário cadastrado com sucesso!";
            } else {
                $mensagem = "Erro ao cadastrar usuário: " . $conn->error;
            }
            $stmtIns->close();
        }
        $stmt->close();
    }
}
?>

<div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-lg">
            <div class="card-body p-4">
                <h2 class="mb-4 text-center text-primary">Cadastrar Usuário</h2>
                <?php if ($mensagem): ?>
                    <div class="alert alert-<?=$mensagem_tipo?> alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($mensagem) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="off">
                    <div class="mb-3">
                        <label for="username" class="form-label">Usuário (login):</label>
                        <input type="text" id="username" name="username" maxlength="50" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha:</label>
                        <input type="password" id="senha" name="senha" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="tipo_usuario" class="form-label">Tipo de Usuário:</label>
                        <select name="tipo_usuario" id="tipo_usuario" class="form-select" required>
                            <option value="socio">Sócio</option>
                            <option value="diretor">Diretor</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="socio_id" class="form-label">Vincular a Sócio (opcional):</label>
                        <select name="socio_id" id="socio_id" class="form-select">
                            <option value="">--- Nenhum ---</option>
                            <?php
                            $rs = $conn->query("SELECT id, matricula, nome FROM socios ORDER BY nome");
                            while ($row = $rs->fetch_assoc()) {
                                echo '<option value="'.$row['id'].'">'.htmlspecialchars($row['matricula'].' - '.$row['nome']).'</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Cadastrar</button>
                    </div>
                </form>
                <div class="mt-4 text-center">
                    <a href="index.php?route=usuarios" class="text-decoration-none text-secondary">← Voltar para lista de usuários</a>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>