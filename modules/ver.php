<?php
// modules/carteirinha/ver.php
if (session_status()===PHP_SESSION_NONE) session_start();
$ok = $_SESSION['carteirinha_ok'] ?? null;
$socio_id = isset($_GET['socio_id']) ? (int)$_GET['socio_id'] : 0;
if (!$ok || !$socio_id || ($ok['socio_id'] ?? 0) !== $socio_id || (time() - ($ok['at'] ?? 0)) > ($ok['ttl'] ?? 0)) {
  header('Location: carteirinha.php');
  exit;
}

// Caso sua ajax_carteirinha.php aceite CPF, você pode buscar CPF aqui pelo socio_id.
// Para mínimo de mudança, se seu ajax_carteirinha.php espera CPF no POST, recupere do banco.
// Exemplo (ajuste include/conn conforme seu projeto):
require_once __DIR__ . '/../includes/db.php';
$conn = db_connect();
$cpf = '';
$st = $conn->prepare("SELECT cpf FROM socios WHERE id=? LIMIT 1");
$st->bind_param('i', $socio_id);
$st->execute();
$row = $st->get_result()->fetch_assoc();
if ($row) $cpf = $row['cpf'];

// Chama o script existente que retorna o HTML da carteirinha
$carteirinhaHtml = '';
if ($cpf !== '') {
  // POST interno
  $url = 'ajax_carteirinha.php'; // caminho local
  // Como é arquivo local PHP, melhor incluir em buffer, simulando POST:
  $_POST_backup = $_POST;
  $_POST = ['cpf' => $cpf];
  ob_start();
  include $url;
  $carteirinhaHtml = ob_get_clean();
  $_POST = $_POST_backup;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sua carteirinha - SINTRAPORT</title>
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
    #resultado-carteirinha { display:block; }
    .btn-voltar-carteirinha {
            background: none;
            border: none;
            color: #fff;
            font-size: 1.8em;
            padding: 0;
            margin: 0;
            line-height: 1;
            cursor: pointer;
            opacity: 0.9;
            transition: opacity 0.2s;
        }
        .btn-voltar-carteirinha:hover {
            opacity: 1;
        }
  </style>
</head>
<body>
<div class="container-principal">
  <div class="form-container">
    

    <div id="resultado-carteirinha">
      <?php
        if (trim($carteirinhaHtml) !== '') {
          echo $carteirinhaHtml;
        } else {
          echo '<div class="alert alert-warning">Não foi possível carregar a carteirinha. Tente novamente.</div>';
        }
      ?>
    </div>

    
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
(function(){
  function gerenciarVisibilidadeBotoes() {
    const btnFullscreen = $('#btn-fullscreen-carteirinha');
    const alertOrientacao = $('#alert-orientacao-carteirinha');
    const isMobile = window.matchMedia("only screen and (max-width: 768px)").matches;
    const isLandscape = window.matchMedia("(orientation: landscape)").matches;
    if (isLandscape) btnFullscreen.show(); else btnFullscreen.hide();
    if (isMobile && !isLandscape) alertOrientacao.show(); else alertOrientacao.hide();
  }

  $(document).on('click', function(e){
    const fullscreenBtn = $(e.target).closest('#btn-fullscreen-carteirinha');
    if (fullscreenBtn.length) {
      const elem = document.documentElement;
      if (!document.fullscreenElement) {
        elem.requestFullscreen?.().catch(err => console.error('Fullscreen:', err));
      } else {
        document.exitFullscreen?.();
      }
    }
    
        
        const voltarBtn = $(e.target).closest('.btn-voltar-carteirinha');
        if (voltarBtn.length) {
            window.location.href = 'carteirinha.php';
        }
  });

  $(window).on('resize orientationchange', gerenciarVisibilidadeBotoes);
  gerenciarVisibilidadeBotoes();

})();
</script>
</body>
</html>
