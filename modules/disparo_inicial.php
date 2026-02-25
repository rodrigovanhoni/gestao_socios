<?php
// modules/carteirinha/disparo_inicial.php
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__.'/../includes/envia_email.php';

// Ajustes básicos de runtime para CLI/CRON
ini_set('display_errors','0');
error_reporting(E_ALL);
set_time_limit(0);
date_default_timezone_set('America/Sao_Paulo');

// Configurações do lote
$BATCH_SIZE = 50;
$SLEEP_US   = 300000; // 0.3s entre e-mails
$STATUS_ATIVO = 1;

// Arquivos auxiliares
$stateFile = __DIR__ . '/disparo_state.json';   // guarda last_id
$lockFile  = __DIR__ . '/disparo_state.lock';   // evita concorrência

// Lock para evitar concorrência
$lockFp = fopen($lockFile, 'c+');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
  exit(0);
}

// Carrega estado (last_id)
$lastId = 0;
if (file_exists($stateFile)) {
  $raw = file_get_contents($stateFile);
  if ($raw !== false) {
    $st = json_decode($raw, true);
    if (is_array($st) && isset($st['last_id'])) {
      $lastId = (int)$st['last_id'];
    }
  }
}

$conn = db_connect();

// Seleciona próximos sócios ativos, com e-mail válido e id > last_id
$sql = "SELECT id, nome, cpf,
               COALESCE(NULLIF(TRIM(email_empresarial),''), NULLIF(TRIM(email_pessoal),'')) AS email
        FROM socios
        WHERE status_id = ?
          AND ( (email_empresarial IS NOT NULL AND TRIM(email_empresarial) <> '')
             OR (email_pessoal     IS NOT NULL AND TRIM(email_pessoal)     <> '') )
          AND id > ?
          AND (matricula in ('2028')) -- manter só para teste
        ORDER BY id ASC
        LIMIT ?";
$st = $conn->prepare($sql);
$st->bind_param('iii', $STATUS_ATIVO, $lastId, $BATCH_SIZE);
$st->execute();
$rs = $st->get_result();

$count = 0;
$newLastId = $lastId;

while ($row = $rs->fetch_assoc()) {
  $socioId = (int)$row['id'];
  $newLastId = max($newLastId, $socioId);

  $nome  = trim((string)$row['nome']);
  $cpf   = preg_replace('/\D+/', '', (string)$row['cpf']); // só números
  $email = trim((string)$row['email']);

  if ($email === '') {
    error_log("Disparo: sócio $socioId sem e-mail; pulado.");
    continue;
  }

  // Gera novo código de 4 dígitos e salva
  try {
    $codigo = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
  } catch (Throwable $e) {
    $codigo = str_pad((string)mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
  }

  $upd = $conn->prepare('UPDATE socios SET senha_carteirinha = ?, senha_atualizada_em = NOW() WHERE id = ?');
  $upd->bind_param('si', $codigo, $socioId);
  if (!$upd->execute()) {
    error_log("Disparo: falha ao salvar código do sócio $socioId: ".$upd->error);
    continue;
  }

  // Monta URL com CPF e código como parâmetros GET
  $baseUrl = 'https://sintraport.com.br/gestao_socios/modules/confirmar.php';
  $queryParams = http_build_query([
    'cpf'    => $cpf,
    'codigo' => $codigo,
  ]); // gera algo como cpf=12345678901&codigo=0123 de forma segura[web:12]
  $urlCarteirinha = $baseUrl . '?' . $queryParams;

  // Monta e-mail (HTML simples e compatível)
  $assunto = 'Sua carteirinha virtual do SINTRAPORT';
  $mensagemHtml = '
  <div style="font-family:Arial,Helvetica,sans-serif;line-height:1.55;color:#222">
    <p>Olá '.htmlspecialchars($nome, ENT_QUOTES, 'UTF-8').',</p>
    <p>Temos uma novidade: sua <strong>carteirinha virtual</strong> já está disponível. Com ela você pode:</p>
    <ul style="padding-left:18px;margin:10px 0">
      <li>Atualizar seus <strong>dados básicos</strong> (nome, e‑mail, telefone).</li>
      <li>Revisar e editar seus <strong>dependentes</strong>.</li>
      <li>Atualizar seu <strong>endereço</strong> e <strong>telefones</strong>.</li>
      <li>Facilitar o uso dos nossos convênios.</li>
    </ul>

    <p style="margin:14px 0 6px 0">Para acessar, basta clicar no link abaixo (seus dados já irão preenchidos):</p>
    <p>
      <a href="'.htmlspecialchars($urlCarteirinha, ENT_QUOTES, 'UTF-8').'" target="_blank" rel="noopener">
        ACESSAR CARTEIRINHA SINTRAPORT
      </a>
    </p>

    <p style="margin:14px 0 6px 0">Se preferir, você também pode acessar manualmente:</p>
    <ol style="padding-left:18px;margin:8px 0 14px 0">
      <li>Acesse: <a href="https://sintraport.com.br/gestao_socios/modules/carteirinha.php" target="_blank" rel="noopener">CARTEIRINHA SINTRAPORT</a></li>
      <li>Digite seu <strong>CPF</strong>.</li>
      <li>Quando solicitado, informe o <strong>código</strong> abaixo.</li>
    </ol>

    <div style="margin:20px 0;padding:16px;background:#0d6efd1a;border:2px solid #0d6efd;border-radius:12px;text-align:center">
      <div style="font-size:14px;color:#0d6efd;margin-bottom:6px;font-weight:600;letter-spacing:0.04em">
        Seu código de 4 dígitos
      </div>
      <div style="font-size:40px;line-height:1.1;font-weight:800;letter-spacing:0.18em;color:#0d1b2a;font-family:Arial,Helvetica,sans-serif">
        '.htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8').'
      </div>
    </div>

    <p>Se preferir, na tela existe um botão para <strong>reenviar o código</strong>.</p>
    <p>Qualquer dúvida, fale conosco.<br><strong>SINTRAPORT</strong> (41) 3422-4471</p>
  </div>';

  $ok = enviaEmail($email, $nome, $assunto, $mensagemHtml);
  if (!$ok) {
    error_log("Disparo: falha no envio ao sócio $socioId <$email>.");
  } else {
    $count++;
  }

  usleep($SLEEP_US);
}

// Atualiza checkpoint somente se houve avanço
if ($newLastId > $lastId) {
  file_put_contents($stateFile, json_encode([
    'last_id' => $newLastId,
    'updated_at' => date('c')
  ], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}

// Libera o lock
if ($lockFp) { flock($lockFp, LOCK_UN); fclose($lockFp); }

// Saída simples para log do cron
echo '['.date('Y-m-d H:i:s')."] Processados: $count; last_id=$newLastId\n";
