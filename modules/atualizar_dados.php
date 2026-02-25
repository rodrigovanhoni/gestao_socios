<?php
declare(strict_types=1);
session_start();

require_once '../includes/db.php';
require_once '../includes/helpers.php';

$conn = db_connect();



// Util: mascara de email
function mascarar_email(string $email): string {
  $parts = explode('@', $email);
  if (count($parts) !== 2) return $email;
  [$user, $dominio] = $parts;
  $len = strlen($user);
  if ($len <= 4) return $email;
  $ini = substr($user, 0, 3);
  $fim = substr($user, -min(4, $len-3));
  $mascara = str_repeat('.', max(3, $len - strlen($ini) - strlen($fim)));
  return $ini . $mascara . $fim . '@' . $dominio;
}

// Entrada
$cpf = $_GET['cpf'] ?? '';
if (!$cpf) { http_response_code(400); echo 'CPF não informado.'; exit; }

// Carrega sócio
$stmt = $conn->prepare("SELECT * FROM socios WHERE cpf=? LIMIT 1");
$stmt->bind_param('s', $cpf);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) { echo 'Sócio não encontrado.'; exit; }
$socio = $res->fetch_assoc();

$cart_ok = $_SESSION['carteirinha_ok'] ?? null;
if ($cart_ok && (int)$cart_ok['socio_id'] === (int)$socio['id'] && (time() - (int)$cart_ok['at']) <= (int)($cart_ok['ttl'] ?? 0)) {
    $_SESSION['veic_socio_verificado'] = true;
    $_SESSION['veic_socio_id'] = (int)$socio['id'];
    $etapa = 'editar';
}

// Email destino
$email_destino = '';
$tipo_email = '';
if (!empty($socio['email_pessoal'])) { $email_destino = $socio['email_pessoal']; $tipo_email='pessoal'; }
elseif (!empty($socio['email_empresarial'])) { $email_destino = $socio['email_empresarial']; $tipo_email='empresarial'; }

// Etapa e mensagens
$etapa = $_POST['etapa'] ?? $_GET['etapa'] ?? 'inicio';
$msg = $_GET['msg'] ?? '';
$status = $_GET['status'] ?? '';

// Se veio autenticado pelo fluxo da carteirinha, libera edição direto
$cart_ok = $_SESSION['carteirinha_ok'] ?? null;
if ($cart_ok && (int)$cart_ok['socio_id'] === (int)$socio['id'] && (time() - (int)$cart_ok['at']) <= (int)($cart_ok['ttl'] ?? 0)) {
  $_SESSION['veic_socio_verificado'] = true;
  $_SESSION['veic_socio_id'] = (int)$socio['id'];

  // força etapa editar se não estiver explicitamente pedindo outra
  $etapa = 'editar';
}

// Flags de verificação
$codigo_ok = (!empty($_SESSION['veic_socio_verificado']) && $_SESSION['veic_socio_verificado'] === true
             && !empty($_SESSION['veic_socio_id']) && (int)$_SESSION['veic_socio_id'] === (int)$socio['id']);




// Ações de etapa (sem duplicar render)
if ($etapa === 'enviar_codigo' && $_SERVER['REQUEST_METHOD']==='POST') {
  if (!$email_destino) {
    header('Location: atualizar_dados.php?cpf='.urlencode($cpf).'&etapa=inicio&status=error&msg='.urlencode('Nenhum e-mail cadastrado.'));
    exit;
  }
  $codigo = rand(100000, 999999);
  $expira = date('Y-m-d H:i:s', strtotime('+10 minutes'));
  $up = $conn->prepare("UPDATE socios SET codigo_verificacao=?, codigo_expira_em=? WHERE id=?");
  $up->bind_param('ssi', $codigo, $expira, $socio['id']);
  $up->execute();

  // Envia e-mail
  require_once '../includes/envia_email.php';
  $assunto = "Código de verificação para atualizar seus dados";
  $mensagem = "Seu código de verificação é: <b>$codigo</b>.<br>Válido por 10 minutos.";
  enviaEmail($email_destino, $socio['nome'], $assunto, $mensagem);

  $m = "Código enviado para ".($tipo_email==='empresarial'?'e-mail empresarial':'seu e-mail').": ".mascarar_email($email_destino);
  header('Location: atualizar_dados.php?cpf='.urlencode($cpf).'&etapa=validar_codigo&status=ok&msg='.urlencode($m));
  exit;
}

if ($etapa === 'validar_codigo' && $_SERVER['REQUEST_METHOD']==='POST') {
  $codigo_digitado = trim($_POST['codigo'] ?? '');
  $q = $conn->prepare("SELECT codigo_verificacao, codigo_expira_em FROM socios WHERE id=? LIMIT 1");
  $q->bind_param('i', $socio['id']);
  $q->execute();
  $q->bind_result($codigo_ver, $expira_em);
  $q->fetch();
  $q->close();
  if ($codigo_digitado && $codigo_digitado === $codigo_ver && strtotime($expira_em) > time()) {
    $_SESSION['veic_socio_verificado'] = true;
    $_SESSION['veic_socio_id'] = (int)$socio['id'];
    $csrf_token = csrf_token_generate();
    header('Location: atualizar_dados.php?cpf='.urlencode($cpf).'&etapa=editar&status=ok');
    exit;
  } else {
    header('Location: atualizar_dados.php?cpf='.urlencode($cpf).'&etapa=validar_codigo&status=error&msg='.urlencode('Código inválido ou expirado.'));
    exit;
  }
}

// Carregamentos para etapa editar
$endereco = []; $telefones = []; $parentescos = []; $dependentes = [];
if ($etapa === 'editar' && $codigo_ok) {
  // Endereço
  $st1 = $conn->prepare("SELECT * FROM enderecos WHERE socio_id=? LIMIT 1");
  $st1->bind_param('i', $socio['id']); $st1->execute();
  $endereco = $st1->get_result()->fetch_assoc() ?: []; $st1->close();

  // Telefones
  $st2 = $conn->prepare("SELECT * FROM telefones WHERE socio_id=? ORDER BY id ASC");
  $st2->bind_param('i', $socio['id']); $st2->execute();
  $telefones = $st2->get_result()->fetch_all(MYSQLI_ASSOC); $st2->close();

  // Parentescos
  $st3 = $conn->prepare("SELECT id,nome FROM parentescos ORDER BY nome ASC");
  $st3->execute(); $parentescos = $st3->get_result()->fetch_all(MYSQLI_ASSOC); $st3->close();

  // Dependentes
  $st4 = $conn->prepare("SELECT d.*, p.nome AS parentesco_nome FROM dependentes d JOIN parentescos p ON d.parentesco=p.id WHERE d.socio_id=? ORDER BY d.id ASC");
  $st4->bind_param('i', $socio['id']); $st4->execute();
  $dependentes = $st4->get_result()->fetch_all(MYSQLI_ASSOC); $st4->close();

  // Variáveis da aba Veículo
  $ano = isset($_GET['ano']) ? max(1970,(int)$_GET['ano']) : (int)date('Y');
  $mes = isset($_GET['mes']) ? max(1,min(12,(int)$_GET['mes'])) : (int)date('n');
  $meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
  $ano_mes_atual = date('Y-m'); $ano_mes_exibido = sprintf('%04d-%02d',$ano,$mes); $hojeStr = date('Y-m-d');
  $csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16)); $_SESSION['csrf_token'] = $csrf_token;
}

if ($etapa === 'inicio') {
  $_SESSION['veic_socio_verificado'] = false;
  unset($_SESSION['veic_socio_id']);
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atualizar dados</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">



</head>
<body class="bg-light">
<div class="container-fluid px-2 px-sm-3 py-2">

  <div class="d-flex align-items-center justify-content-between">
    <a href="carteirinha.php" class="back-link-sm btn btn-link p-0"><i class="bi bi-arrow-left"></i> Carteirinha</a>
    <div class="text-end">
      <?php if ($etapa==='editar' && $codigo_ok): ?>
        <div class="page-message text-success mb-0">Código verificado. Edição liberada.</div>
      <?php endif; ?>
      <div class="page-title">Atualizar dados</div>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="alert <?= $status==='error'?'alert-danger':'alert-info' ?> py-2 my-2"><?= $msg ?></div>
  <?php endif; ?>

  <?php if ($etapa === 'inicio'): ?>
    <?php if (!$email_destino): ?>
      <div class="alert alert-warning">
        Não encontramos nenhum e-mail cadastrado.<br>
        Envie seus dados (nome completo, matrícula, CPF, empresa) para
        <b>SINTRAPORT &lt;sintraport@outlook.com&gt;</b> solicitando atualização do e-mail de contato.
      </div>
    <?php else: ?>
      <form method="post" class="p-3 border rounded bg-white">
        <input type="hidden" name="etapa" value="enviar_codigo">
        <p class="mb-2">Para sua segurança, enviaremos um código ao e-mail cadastrado.</p>
        <button type="submit" class="btn btn-primary">
          Enviar código para <?= htmlspecialchars(mascarar_email($email_destino)) ?><?= $tipo_email==='empresarial'?' (empresarial)':'' ?>
        </button>
      </form>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('form[action="atualizar_dados.php"]') || document.querySelector('form');
  if (!form) return;

  const sendBtn = form.querySelector('button[type="submit"].btn.btn-primary');
  if (!sendBtn) return;

  let submitting = false;

  form.addEventListener('submit', function (e) {
    if (submitting) {
      e.preventDefault();
      return;
    }
    submitting = true;

    // Desabilita e muda o texto para feedback imediato
    sendBtn.disabled = true;
    const originalHtml = sendBtn.innerHTML;
    sendBtn.dataset.originalHtml = originalHtml;
    sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Enviando código...';

    // Se desejar um fallback de reabilitação (ex.: erro de rede sem redirect), use timeout:
    setTimeout(() => {
      // Só reabilita se ainda estivermos nesta página (sem redirect) e não houve mudança manual
      if (submitting) {
        submitting = false;
        sendBtn.disabled = false;
        sendBtn.innerHTML = originalHtml;
      }
    }, 15000); // 15s de segurança
  });
});
</script>

    <?php endif; ?>
  <?php elseif ($etapa === 'validar_codigo' && !$codigo_ok): ?>

    <form method="post" class="p-3 border rounded bg-white" autocomplete="off">
      <input type="hidden" name="etapa" value="validar_codigo">
      <label class="form-label">Código recebido por e-mail</label>
      <input type="text" name="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6" class="form-control mb-2" required>
      <div class="d-flex gap-2">
        <button class="btn btn-success">Validar</button>
        <button type="submit" id="btn-reenviar" class="btn btn-outline-primary btn-sm" disabled >
          <a class="btn btn-link" href="atualizar_dados.php?cpf=<?= urlencode($cpf) ?>&etapa=inicio">Reenviar código</a> 
          <span id="reenviar-timer" class="ms-1">(30s)</span>
        </button>
        
      </div>
    </form>
    
  <?php endif; ?>

  <?php if ($etapa === 'editar' && $codigo_ok): ?>
    <?php include __DIR__.'/form_edicao_socio.php'; ?>
  <?php endif; ?>

</div>

<!-- Modais padrão -->
<div class="modal fade" id="modalSucesso" tabindex="-1" aria-labelledby="modalSucessoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="modalSucessoLabel">Sucesso</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">Dados atualizados com sucesso!</div>
      <div class="modal-footer"><button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button></div>
    </div>
  </div>
</div>
<div class="modal fade" id="modalErro" tabindex="-1" aria-labelledby="modalErroLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="modalErroLabel">Erro</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body"><?= htmlspecialchars($msg) ?></div>
      <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">OK</button></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($status==='success'): ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
  var modal = new bootstrap.Modal(document.getElementById('modalSucesso')); modal.show();
});
</script>

<?php elseif ($status==='error'): ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
  var modal = new bootstrap.Modal(document.getElementById('modalErro')); modal.show();
});
</script>




<?php endif; ?>
</body>
<script>
(function(){
  // Só executa na etapa validar_codigo
  const etapa = '<?= htmlspecialchars($etapa) ?>';
  if (etapa !== 'validar_codigo') return;

  const btn  = document.getElementById('btn-reenviar');
  const span = document.getElementById('reenviar-timer');

  // Persistência simples do relógio por sessão/CPF (evita burlar com reload)
  const cpf = '<?= htmlspecialchars($cpf) ?>';
  const key = 'reenviar_until_' + cpf;
  const now = Date.now();
  let until = parseInt(sessionStorage.getItem(key) || '0', 10);

  // Se não existir um bloqueio atual, cria 30s a partir de agora
  if (!until || until < now) {
    until = now + 30_000; // 30 segundos
    sessionStorage.setItem(key, String(until));
  }

  function updateCountdown(){
    const ms = Math.max(0, until - Date.now());
    const s = Math.ceil(ms / 1000);
    if (span) span.textContent = `(${s}s)`;
    if (ms <= 0) {
      if (btn) { btn.disabled = false; }
      if (span) span.textContent = '';
      return true;
    } else {
      if (btn) { btn.disabled = true; }
      return false;
    }
  }

  // Tick inicial e intervalo
  updateCountdown();
  const it = setInterval(() => {
    const done = updateCountdown();
    if (done) clearInterval(it);
  }, 250);

  // Ao submeter o reenviar, reinicia o bloqueio após o submit
  const frm = document.getElementById('form-reenvio');
  if (frm) {
    frm.addEventListener('submit', () => {
      // trava novamente por 30s
      const newUntil = Date.now() + 30_000;
      sessionStorage.setItem(key, String(newUntil));
    });
  }
})();
</script>
</html>
