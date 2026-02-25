<?php
// Verifica se o usuário está logado e redireciona para o login se necessário
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?route=login');
    exit;
}

$route = $_GET['route'] ?? '';

function isActive($current, $expected) {
    return $current === $expected ? 'active' : '';
  }


$pref = $_SESSION['preferencia_visualizacao'] ?? 'cards'; // 'cards' ou 'lista'
$routeSocios = ($pref === 'lista') ? 'lista_socios' : 'lista_socios4';

?>




<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- importante p/ mobile -->
  <title>Gestão do Sindicato</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/mobile.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">


</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
    <div class="container-fluid">
      <a class="navbar-brand fw-semibold" href="index.php">Gestão do Sindicato</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
              aria-controls="mainNav" aria-expanded="false" aria-label="Alternar navegação">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownSocios" role="button"
              data-bs-toggle="dropdown" aria-expanded="false">
              Sócios
            </a>
            <ul class="dropdown-menu" aria-labelledby="navbarDropdownSocios">
              <li>
                <a class="dropdown-item <?= (in_array($route, ['lista_socios4','lista_socios'], true) ? 'active' : '') ?>"
                  <?= (in_array($route, ['lista_socios4','lista_socios'], true) ? 'aria-current="page"' : '') ?>
                  href="index.php?route=<?= htmlspecialchars($routeSocios) ?>">
                  Listar
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= isActive($route, 'dependentes_pendentes'); ?>"
                  <?= $route === 'dependentes_pendentes' ? 'aria-current="page"' : '' ?>
                  href="index.php?route=dependentes_pendentes">
                  Homologar Dependentes
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= isActive($route, 'consolida'); ?>"
                  <?= $route === 'consolida' ? 'aria-current="page"' : '' ?>
                  href="index.php?route=consolida">
                  Consolidar
                </a>
              </li>
            </ul>
          </li>
          <li class="nav-item"><a class="nav-link" <?= isActive($route, 'locacoes/admin_reservas'); ?>" 
     <?= $route === 'locacoes/admin_reservas' ? 'aria-current="page"' : '' ?>
          href="index.php?route=locacoes/admin_reservas">Chácara</a></li>
          <li class="nav-item"><a class="nav-link" <?= isActive($route, 'veiculo/admin_veiculo'); ?>" 
     <?= $route === 'veiculo/admin_veiculo' ? 'aria-current="page"' : '' ?>
          href="index.php?route=veiculo/admin_veiculo">Veículo</a></li>
          <li class="nav-item ms-lg-3">
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAlterarSenha">
              <i class="bi bi-shield-lock"></i> Alterar senha
            </button>
          </li>
          <li class="nav-item ms-lg-3">
            <a class="btn btn-outline-secondary btn-sm" href="index.php?route=logout">
              <i class="bi bi-box-arrow-right"></i> Sair
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
  <main class="py-2 py-sm-3">
<div class="modal fade" id="modalAlterarSenha" tabindex="-1" aria-labelledby="modalAlterarSenhaLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formAlterarSenha" class="modal-content needs-validation" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="modalAlterarSenhaLabel">Alterar senha</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div id="msgAlterarSenha" class="alert d-none" role="alert"></div>

        <div class="mb-3">
          <label class="form-label">Senha atual</label>
          <input type="password" name="senha_atual" class="form-control" required>
          <div class="invalid-feedback">Informe a senha atual.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Nova senha</label>
          <input type="password" name="nova_senha" id="nova_senha" class="form-control" required minlength="6">
          <div class="invalid-feedback">A nova senha deve ter ao menos 6 caracteres.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirmar nova senha</label>
          <input type="password" name="confirmar_senha" id="confirmar_senha" class="form-control" required>
          <div class="invalid-feedback">Confirme a nova senha.</div>
        </div>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" id="btnSalvarSenha" class="btn btn-primary">
          Salvar
        </button>
      </div>
    </form>
  </div>
</div>


<script>
(function () {
  const form = document.getElementById('formAlterarSenha');
  const btn  = document.getElementById('btnSalvarSenha');
  const msg  = document.getElementById('msgAlterarSenha');
  const modalEl = document.getElementById('modalAlterarSenha');

  // Reset mensagens ao abrir modal
  modalEl?.addEventListener('show.bs.modal', () => {
    if (msg) { msg.className = 'alert d-none'; msg.textContent = ''; }
    form?.reset();
    form?.classList.remove('was-validated');
  });

  // Evita submit por Enter
  form?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); }
  });

  btn?.addEventListener('click', () => {
    // validações front
    const nova = form.querySelector('#nova_senha');
    const conf = form.querySelector('#confirmar_senha');
    if (nova && conf && nova.value !== conf.value) {
      conf.setCustomValidity('As senhas não conferem.');
      form.classList.add('was-validated');
      conf.reportValidity();
      setTimeout(() => conf.setCustomValidity(''), 1200);
      return;
    }
    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      return;
    }

    const fd = new FormData(form);

    // UI loading
    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Salvando...';

    fetch('modules/alterar_senha.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        if (!data || !data.success) {
          msg.className = 'alert alert-danger';
          msg.textContent = data?.message || 'Falha ao alterar senha.';
          return;
        }
        msg.className = 'alert alert-success';
        msg.textContent = data.message || 'Senha alterada com sucesso.';
       // fecha modal após feedback
        setTimeout(() => {
          const modalEl = document.getElementById('modalAlterarSenha');
          const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
          modal.hide();
          document.querySelectorAll('.modal-backdrop.show').forEach(el => el.remove());
          document.body.classList.remove('modal-open');
          document.body.style.removeProperty('padding-right');
        }, 1200);
      })
      .catch(() => {
        msg.className = 'alert alert-danger';
        msg.textContent = 'Erro de comunicação. Tente novamente.';
      })
      .finally(() => {
        btn.disabled = false;
        btn.innerHTML = original;

        
      });
  });
})();
</script>