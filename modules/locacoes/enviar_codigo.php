<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/envia_email.php'; // sua função enviaEmail(...)
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new Exception('Método inválido'); }
    if (!csrf_token_validate($_POST['csrf_token'] ?? null)) { http_response_code(400); throw new Exception('CSRF inválido'); }
    if (!rate_limit_check('send_code_'.($_SERVER['REMOTE_ADDR'] ?? 'ip'), 5, 300)) { http_response_code(429); throw new Exception('Muitas tentativas, tente mais tarde'); }

    $ident = trim($_POST['matricula'] ?? $_POST['cpf'] ?? '');
    if ($ident === '') throw new Exception('Informe matrícula ou CPF');

    $conn = db_connect();

    // Permitir localizar por matrícula OU CPF, conforme sua base
    // Ajuste conforme seu cadastro: aqui tentamos matrícula primeiro e depois CPF
    $socio = null;

    $stmt = $conn->prepare("SELECT id, nome, email_pessoal, email_empresarial, matricula, cpf FROM socios WHERE matricula = ? LIMIT 1");
    $stmt->bind_param('s', $ident);
    $stmt->execute();
    $socio = $stmt->get_result()->fetch_assoc();

    if (!$socio) {
        $stmt = $conn->prepare("SELECT id, nome, email_pessoal, email_empresarial, matricula, cpf FROM socios WHERE cpf = ? LIMIT 1");
        $stmt->bind_param('s', $ident);
        $stmt->execute();
        $socio = $stmt->get_result()->fetch_assoc();
    }
    if (!$socio) throw new Exception('Sócio não encontrado');

    // Escolhe e-mail destino como no fluxo da carteirinha: pessoal > empresarial
    $email_destino = '';
    if (!empty($socio['email_pessoal'])) $email_destino = $socio['email_pessoal'];
    elseif (!empty($socio['email_empresarial'])) $email_destino = $socio['email_empresarial'];
    if ($email_destino === '') throw new Exception('Sócio sem e-mail cadastrado');

    // Gera código numérico de 6 dígitos e expiração curta
    $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expira = (new DateTimeImmutable('+10 minutes'))->format('Y-m-d H:i:s');

    // Atualiza no cadastro do sócio (mesmo padrão da carteirinha)
    $stmt = $conn->prepare("UPDATE socios SET codigo_verificacao = ?, codigo_expira_em = ? WHERE id = ?");
    $stmt->bind_param('ssi', $codigo, $expira, $socio['id']);
    if (!$stmt->execute()) throw new Exception('Falha ao gerar código');

    // Monta e envia e-mail
    $assunto = 'Código de verificação para reservar a chácara';
    $mensagemHtml = '<p>Olá '.sanitize_output($socio['nome']).',</p>'.
                    '<p>Seu código para verificação é: <strong>'.$codigo.'</strong></p>'.
                    '<p>Ele expira em 10 minutos.</p>'.
                    '<p>Se não foi solicitado, ignore este e-mail.</p>';

    $ok = enviaEmail($email_destino, $socio['nome'], $assunto, $mensagemHtml);
    if (!$ok) throw new Exception('Falha no envio do e-mail');

    echo json_encode(['ok'=>true, 'msg'=>'Código enviado']);
} catch (Exception $e) {
    echo json_encode(['ok'=>false, 'msg'=>$e->getMessage()]);
}
