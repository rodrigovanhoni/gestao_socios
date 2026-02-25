<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

$conn = db_connect();

$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';


$msg = '';

// Excluir usuário se POST

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_id'])) {
    $excluir_id = intval($_POST['excluir_id']);
    if ($_SESSION['user_id'] == $excluir_id) {
        $msg = '<div class="alert alert-danger">Você não pode excluir o próprio usuário logado!</div>';
    } else {
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id=?");
        $stmt->bind_param('i', $excluir_id);
        if ($stmt->execute()) {
            $msg = '<div class="alert alert-success alert-dismissible fade show" role="alert">Usuário excluído com sucesso!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            $msg = '<div class="alert alert-danger">Erro ao excluir usuário.</div>';
        }
    }
}

$sql = "SELECT u.id, u.username, u.tipo_usuario, u.created_at, s.nome AS nome_socio
        FROM usuarios u
        LEFT JOIN socios s ON u.socio_id = s.id
        WHERE u.username LIKE ?
        ORDER BY u.username";
$stmt = $conn->prepare($sql);
$buscaLike = "%$busca%";
$stmt->bind_param('s', $buscaLike);
$stmt->execute();
$res = $stmt->get_result();
?>



<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Usuários Cadastrados</h2>
        <a href="index.php?route=cadastrar_usuario" class="btn btn-success">Novo Usuário</a>
    </div>
    <?php if ($msg) echo $msg; ?>
    <form class="input-group mb-3" method="get" action="index.php">
        <input type="hidden" name="route" value="usuarios">
        <input type="text" name="busca" class="form-control" placeholder="Buscar usuário..." value="<?=htmlspecialchars($busca)?>">
        <button class="btn btn-outline-secondary" type="submit">Buscar</button>
    </form>
    <table class="table table-bordered table-hover bg-white">
        <thead>
            <tr>
                <th>Usuário</th>
                <th>Tipo</th>
                <th>Vinculado a Sócio</th>
                <th>Criado em</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($u = $res->fetch_assoc()): ?>
            <tr>
                <td><?=htmlspecialchars($u['username'])?></td>
                <td><?=htmlspecialchars($u['tipo_usuario'])?></td>
                <td><?=htmlspecialchars($u['nome_socio'] ?: '-')?></td>
                <td><?=date('d/m/Y H:i', strtotime($u['created_at']))?></td>
                <td>
                    <a href="resetar_senha.php?id=<?=$u['id']?>" class="btn btn-sm btn-warning">Resetar Senha</a>
                    <button 
                        class="btn btn-sm btn-danger ms-1"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmaExclusaoModal"
                        data-userid="<?=$u['id']?>"
                        data-username="<?=htmlspecialchars($u['username'])?>"
                        <?=($_SESSION['user_id'] == $u['id'] ? 'disabled' : '')?>
                    >Excluir</button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- MODAL DE CONFIRMAÇÃO -->
<div class="modal fade" id="confirmaExclusaoModal" tabindex="-1" aria-labelledby="confirmaExclusaoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <input type="hidden" name="excluir_id" id="excluir_id" value="">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="confirmaExclusaoLabel">Confirmação de Exclusão</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p>Tem certeza que deseja <b>excluir o usuário <span id="excluir_username"></span></b>?<br>
        Esta ação não poderá ser desfeita.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-danger">Sim, excluir</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Passa os dados para o modal ao clicar em Excluir
const confirmaModal = document.getElementById('confirmaExclusaoModal');
confirmaModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const userId = button.getAttribute('data-userid');
    const username = button.getAttribute('data-username');
    document.getElementById('excluir_id').value = userId;
    document.getElementById('excluir_username').textContent = username;
});
</script>
</body>
</html>