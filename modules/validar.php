<?php
// validar.php (sem OTP; usando senha de 4 dígitos em socios)
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

try {
  if (session_status() === PHP_SESSION_NONE) session_start();

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido.');
  }

  // Contexto criado na etapa anterior (após validar CPF na tela inicial)
  $ctx = $_SESSION['carteirinha_pendente'] ?? null;
  if (!$ctx || empty($ctx['socio_id'])) {
    throw new Exception('Sessão expirada. Inicie novamente a verificação.');
  }

  $socio_id = (int)$ctx['socio_id'];
  $senha4 = preg_replace('/\D+/', '', (string)($_POST['senha4'] ?? '')); // name do input de senha
  if (!preg_match('/^\d{4}$/', $senha4)) {
    throw new Exception('Senha inválida. Digite 4 dígitos.');
  }

  $conn = db_connect();

  // Busca senha e estado de tentativas/bloqueio do sócio
  $q = $conn->prepare("SELECT senha_carteirinha, senha_tentativas, senha_bloqueada_ate FROM socios WHERE id=? LIMIT 1");
  if (!$q) throw new Exception('Falha ao preparar consulta.');
  $q->bind_param('i', $socio_id);
  $q->execute();
  $cur = $q->get_result()->fetch_assoc();
  if (!$cur) throw new Exception('Sócio não encontrado.');

  // Bloqueio temporário?
  if (!empty($cur['senha_bloqueada_ate']) && strtotime($cur['senha_bloqueada_ate']) > time()) {
    throw new Exception('Muitas tentativas incorretas. Tente novamente mais tarde.');
  }

  $senhaReg = (string)($cur['senha_carteirinha'] ?? '');
  if ($senhaReg === '') {
    // Sem senha definida: peça para enviar/definir a senha primeiro
    throw new Exception('Defina sua senha de 4 dígitos. Use "Reenviar código".');
  }

  // Comparação direta (sem hash, conforme sua decisão)
  if (!hash_equals($senhaReg, $senha4)) {
    // incrementa tentativas
    $u = $conn->prepare("UPDATE socios SET senha_tentativas = senha_tentativas + 1 WHERE id=?");
    if ($u) { $u->bind_param('i', $socio_id); $u->execute(); }

    // se exceder, aplica bloqueio temporário (15 min)
    $c = $conn->prepare("SELECT senha_tentativas FROM socios WHERE id=?");
    if ($c) {
      $c->bind_param('i', $socio_id); $c->execute();
      $tent = (int)($c->get_result()->fetch_assoc()['senha_tentativas'] ?? 0);
      if ($tent >= 5) {
        $b = $conn->prepare("UPDATE socios SET senha_bloqueada_ate = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?");
        if ($b) { $b->bind_param('i', $socio_id); $b->execute(); }
        throw new Exception('Muitas tentativas incorretas. Aguarde 15 minutos.');
      }
    }

    throw new Exception('Senha incorreta.');
  }

  // Sucesso: limpa tentativas e bloqueio
  $z = $conn->prepare("UPDATE socios SET senha_tentativas=0, senha_bloqueada_ate=NULL WHERE id=?");
  if ($z) { $z->bind_param('i', $socio_id); $z->execute(); }

  // Sinaliza sessão para liberar carteirinha (ex.: 15 minutos)
  $_SESSION['carteirinha_ok'] = [
    'socio_id' => $socio_id,
    'at'       => time(),
    'ttl'      => 15*60
  ];

  // Limpa contexto pendente (não é mais necessário)
  unset($_SESSION['carteirinha_pendente']);

  // Redireciona para a carteirinha
  header('Location: ver.php?socio_id=' . urlencode((string)$socio_id));
  exit;

} catch (Throwable $e) {
  echo '<div style="padding:1rem; font-family:sans-serif">';
  echo '<h3>Não foi possível validar a senha</h3>';
  echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
  echo '<p><a href="confirmar.php">Voltar</a></p>';
  echo '</div>';
}
