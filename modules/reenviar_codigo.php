<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/envia_email.php';

header('Content-Type: application/json; charset=UTF-8');

try {
  // CSRF
  /*$token = $_POST['csrf_token'] ?? '';
  if (!csrf_check($token, 3600)) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Sessão expirada. Atualize a página.']);
    exit;
  }*/

  // Contexto da confirmação
  $ctx = $_SESSION['carteirinha_pendente'] ?? null;
  if (!$ctx || empty($ctx['socio_id']) || empty($ctx['cpf'])) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Sessão não encontrada. Refaça a consulta pelo CPF.']);
    exit;
  }

  // Rate limit (por sessão/CPF)
 /* $rateKeyMin = 'reenviar_min_' . $ctx['cpf'];
  if (!rate_limit_check($rateKeyMin, 1, 60)) {
    http_response_code(429);
    echo json_encode(['ok'=>false,'msg'=>'Aguarde 1 minuto para reenviar novamente.']);
    exit;
  }
  $rateKeyHour = 'reenviar_hr_' . $ctx['cpf'];
  if (!rate_limit_check($rateKeyHour, 3, 3600)) {
    http_response_code(429);
    echo json_encode(['ok'=>false,'msg'=>'Limite de reenvios por hora atingido.']);
    exit;
  }*/

  $conn = db_connect();

  // Busca e-mail do sócio
  $s = $conn->prepare('SELECT nome, email_empresarial, email_pessoal FROM socios WHERE id = ? LIMIT 1');
  $s->bind_param('i', $ctx['socio_id']);
  $s->execute();
  $soc = $s->get_result()->fetch_assoc();
  if (!$soc) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'msg'=>'Sócio não encontrado.']);
    exit;
  }

  $nome = trim((string)($soc['nome'] ?? ''));
  $email = trim((string)($soc['email_empresarial'] ?? ''));
  if ($email === '') {
    $email = trim((string)($soc['email_pessoal'] ?? ''));
  }
  if ($email === '') {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Nenhum e-mail cadastrado para envio.']);
    exit;
  }
//codigo_validacao
  // Gera e salva novo código 4 dígitos
  $codigo = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
  $upd = $conn->prepare('UPDATE socios SET senha_carteirinha = ?, senha_atualizada_em = NOW() WHERE id = ?');
  $upd->bind_param('si', $codigo, $ctx['socio_id']);
  if (!$upd->execute()) {
    throw new Exception('Falha ao salvar novo código.');
  }

  // Monta e envia e-mail
  $assunto = 'Seu código de validação - SINTRAPORT';
  $mensagemHtml = '<p>Olá '.htmlspecialchars($nome,ENT_QUOTES,'UTF-8').',</p>'
                . '<p>Seu novo código é: <strong>'.htmlspecialchars($codigo,ENT_QUOTES,'UTF-8').'</strong></p>'
                . '<p>Use-o na tela de confirmação para gerar sua carteirinha.</p>';

  $enviado = enviaEmail($email, $nome, $assunto, $mensagemHtml);
  if (!$enviado) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Não foi possível enviar o e-mail agora. Tente novamente.']);
    exit;
  }

  echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'msg'=>'Erro interno ao reenviar.']);
}
