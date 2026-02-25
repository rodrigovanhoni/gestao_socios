<?php
// modules/carteirinha/confirmar.php
if (session_status()===PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../includes/db.php';

$conn = db_connect();

// Função auxiliar para normalizar CPF
function normaliza_cpf($cpf) {
    return preg_replace('/\D+/', '', (string)$cpf);
}
// ----------------------
// 1) TENTATIVA VIA GET (link do e-mail)
// ----------------------

$cpfGet    = isset($_GET['cpf'])    ? normaliza_cpf($_GET['cpf'])    : '';
$codigoGet = isset($_GET['codigo']) ? trim($_GET['codigo'])          : '';


if ($cpfGet !== '' && $codigoGet !== '') {

    // Busca sócio pelo CPF + código de verificação ainda válido
    $sql = "SELECT id, senha_carteirinha
            FROM socios
            WHERE REPLACE(REPLACE(REPLACE(cpf,'.',''),'-',''),' ','') = ?
              AND senha_carteirinha = ?
            LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param('ss', $cpfGet, $codigoGet);
    $st->execute();
    $rs  = $st->get_result();
    $row = $rs->fetch_assoc();

    if ($row) {
           // Código ainda válido -> monta sessão e manda para ver.php
            $socioId = (int)$row['id'];

              // Sinaliza sessão para liberar carteirinha (ex.: 15 minutos)
            $_SESSION['carteirinha_ok'] = [
              'socio_id' => $socioId,
              'at'       => time(),
              'ttl'      => 15*60
            ];

            // Limpa contexto pendente (não é mais necessário)
            unset($_SESSION['carteirinha_pendente']);

            header('Location: ver.php?socio_id='.$socioId);
           
            exit;
       
    }

    // Se cair aqui, CPF/código inválido ou expirado.
    // Opcional: guardar uma mensagem em sessão e redirecionar de volta para carteirinha.php
    // ou seguir para o fluxo padrão de digitar o código.
    $_SESSION['erro_confirmar'] = 'Link expirado ou inválido. Digite o código novamente.';

    header('Location: carteirinha.php?cpf='.$cpfGet);
    exit;
}


// ----------------------
// 2) FLUXO NORMAL (form POST) CONTINUA ABAIXO
// ----------------------

$ctx = $_SESSION['carteirinha_pendente'] ?? null;
//if (!$ctx) { header('Location: carteirinha.php'); exit; }
$via = $ctx['via'] ?? 'sms';
$cpf = $ctx['cpf'] ?? '';

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirmar código - SINTRAPORT</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f0f2f5;
      display: flex; justify-content: center; align-items: center;
      min-height: 100vh; padding: 1rem;
    }
    .container-principal { max-width: 600px; width: 100%; }
    .form-container {
      background-color: #fff; padding: 2rem; border-radius: 16px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    #mensagem-erro { display:none; margin-top:1rem; }
  </style>
</head>
<body>
<div class="container-principal">
  <div class="form-container">
    <div class="text-center mb-4">
      <img src="../images/logo2.png" alt="Logo SINTRAPORT" style="width: 80px; height: 80px;">
      <h3 class="mt-3">Confirmar código</h3>
      <p class="text-muted">
        Digite o código que enviamos ao seu e-mail.
      </p>
    </div>

    <form id="form-confirmar" method="post" action="validar.php" class="mb-3">
      <div class="mb-3">
        <label class="form-label">Código de 4 dígitos</label>
        <input type="text" class="form-control form-control-lg" name="senha4" inputmode="numeric"
               pattern="[0-9]{4}" maxlength="4" placeholder="0000" required>
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg" id="btn-validar">
          <i class="bi bi-shield-check me-2"></i>Validar
        </button>
      </div>
      <?php
        if (empty($_SESSION['csrf_token'])) {
          $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
          $_SESSION['csrf_token_time'] = time();
        }
      ?>
      <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </form>

    <div class="d-flex justify-content-between align-items-center">
       <input type="hidden" name="cpf" value="<?= htmlspecialchars($cpf, ENT_QUOTES, 'UTF-8') ?>">
         <button type="button" class="btn btn-link p-0" id="btnReenviar">
          <i class="bi bi-arrow-repeat me-1"></i>Reenviar código
        </button>
      <a class="btn btn-link p-0" href="carteirinha.php">
        <i class="bi bi-arrow-left me-1"></i>Voltar
      </a>
    </div>

    <div id="mensagem-erro"></div>
  </div>
</div>

<!-- Toast-->
<div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080;"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function(){
  const btnValidar = $('#btn-validar');
  const origHtml = btnValidar.html();

  $('#form-confirmar').on('submit', function(){
    btnValidar.prop('disabled', true).html(
      '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Validando...'
    );
  });

  $('#form-reenviar').on('submit', function(){
    // opcional: cooldown client-side
  });

  const btn = document.getElementById('btnReenviar');
  
  const csrf = document.getElementById('csrf_token')?.value || '';

  function escapeHtml(str){
  return String(str).replace(/[&<>"'`=\/]/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'
  }[s] || s));
}
function showToast(message, type = 'success', delayMs = 4000) {
  const container = document.getElementById('toast-container') || (function(){
    const c = document.createElement('div');
    c.id = 'toast-container';
    c.className = 'toast-container position-fixed top-0 end-0 p-3';
    c.style.zIndex = '1080';
    document.body.appendChild(c);
    return c;
  })();

  const klass = {
    success:'text-bg-success', danger:'text-bg-danger', warning:'text-bg-warning',
    info:'text-bg-info', primary:'text-bg-primary', secondary:'text-bg-secondary',
    light:'text-bg-light', dark:'text-bg-dark'
  }[type] || 'text-bg-success';

  const wrapper = document.createElement('div');
  wrapper.className = `toast align-items-center ${klass} border-0`;
  wrapper.setAttribute('role','alert');
  wrapper.setAttribute('aria-live','assertive');
  wrapper.setAttribute('aria-atomic','true');

  wrapper.innerHTML = `
    <div class="d-flex">
      <div class="toast-body">${escapeHtml(message)}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>
    </div>
  `;

  container.appendChild(wrapper);

  if (window.bootstrap && bootstrap.Toast) {
    const t = new bootstrap.Toast(wrapper, { delay: delayMs, autohide: true });
    wrapper.addEventListener('hidden.bs.toast', () => wrapper.remove());
    t.show();
  } else {
    alert(message);
    wrapper.remove();
  }
}


  let busy = false;
  btn?.addEventListener('click', async function(ev){
    ev.preventDefault();
    if (busy) return;
    busy = true;
    btn.classList.add('disabled');
    try {
      const res = await fetch('reenviar_codigo.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({csrf_token: csrf})
      });
      const data = await res.json();
      if (data.ok) {
        showToast('Novo código enviado ao seu e-mail.', 'success');
      } else {
        showToast(data.msg || 'Não foi possível reenviar o código.', 'danger');
      }
    } catch(e){
      showToast('Falha de rede ao reenviar.', 'danger');
    } finally {
      busy = false;
      btn.classList.remove('disabled');
    }
  });

});
</script>
</body>
</html>
