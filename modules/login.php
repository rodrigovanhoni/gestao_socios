<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar os dados do formulário
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Conectar ao banco de dados
    $conn = db_connect();

    // Consultar o usuário pelo nome de usuário
    $stmt = $conn->prepare("SELECT id, senha_hash, tipo_usuario,preferencia_visualizacao FROM usuarios WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {  
        // Obter os dados do usuário
        $user = $result->fetch_assoc();

        // Verificar a senha (use password_verify se usar hash)
        if (password_verify($password, $user['senha_hash'])) {
            // Login bem-sucedido: salvar dados na sessão
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['tipo_usuario'] = $user['tipo_usuario']; // Armazena o tipo de usuário
            $_SESSION['veic_socio_id'] = (int)$user['id'];
            $_SESSION['preferencia_visualizacao'] = $user['preferencia_visualizacao'] ?? 'cards';
            // Redirecionar para a rota inicial (ou 'home' por padrão)
            $redirect_to = isset($_SESSION['redirect_to']) ? $_SESSION['redirect_to'] : 'home';
            unset($_SESSION['redirect_to']);
            header("Location: index.php?route=$redirect_to");
            exit;
        } else {
            $error = "Usuário ou senha inválidos.";
        }
    } else {
        $error = "Usuário ou senha inválidos.";
    }

    // Fechar a conexão
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gestão de Sócios</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h1 class="h4 text-center mb-4">Login</h1>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Usuário:</label>
                                <input type="text" id="username" name="username" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Senha:</label>
                                <input type="password" id="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Entrar</button>
                        </form>
                        <?php if (isset($error)) { ?>
                            <div class="alert alert-danger mt-3" role="alert">
                                <?php echo $error; ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>