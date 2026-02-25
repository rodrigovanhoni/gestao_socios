<?php
// helpers/otp.php

// Gera um OTP numérico com comprimento definido (padrão: 6)
function otp_generate_numeric(int $len = 6): string {
  $len = max(4, min(10, $len));
  $min = (int) str_pad('1', $len, '0');         // ex.: 100000
  $max = (int) str_pad('', $len, '9');          // ex.: 999999
  return (string) random_int($min, $max);
}

// Gera um hash seguro para o OTP (usa password_hash)
function otp_hash(string $otp): string {
  // PASSWORD_DEFAULT escolhe o melhor algoritmo disponível no PHP atual
  return password_hash($otp, PASSWORD_DEFAULT);
}

// Verifica OTP informado contra o hash salvo (timing-safe via password_verify)
function otp_verify(string $otp_input, string $otp_hash): bool {
  return password_verify($otp_input, $otp_hash);
}

// Alternativa: HMAC com segredo do servidor (opcional)
function otp_hmac_hash(string $otp, string $app_secret): string {
  return hash_hmac('sha256', $otp, $app_secret); // 64 chars hex
}

// comparação timing-safe para strings (ex.: HMAC)
function timing_safe_compare(string $a, string $b): bool {
  if (strlen($a) !== strlen($b)) return false;
  $res = 0;
  for ($i=0; $i<strlen($a); $i++) {
    $res |= ord($a[$i]) ^ ord($b[$i]);
  }
  return $res === 0;
}

/*
  Helpers de persistência na tabela tokens_verificacao
  Estrutura existente:
    id, socio_id, token_hash, expira_em, tentativas (tinyint), usado_em, ip, criado_em
*/

// Cria um registro novo de OTP (hash) com expiração (minutos)
function otp_create_token(mysqli $conn, int $socio_id, string $otp_hash, int $ttl_minutes = 10, ?string $ip = null): int {
  $sql = "INSERT INTO tokens_verificacao (socio_id, token_hash, expira_em, tentativas, ip, criado_em)
          VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), 0, ?, NOW())";
  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar criação do token.');
  $st->bind_param('isis', $socio_id, $otp_hash, $ttl_minutes, $ip);
  if (!$st->execute()) throw new Exception('Falha ao salvar token de verificação.');
  return (int)$conn->insert_id;
}

// Busca o token válido mais recente para um sócio (ainda não usado e não expirado)
function otp_get_latest_valid(mysqli $conn, int $socio_id): ?array {
  $sql = "SELECT id, token_hash, tentativas, expira_em, usado_em, criado_em
          FROM tokens_verificacao
          WHERE socio_id=? AND usado_em IS NULL AND expira_em > NOW()
          ORDER BY id DESC LIMIT 1";
  $st = $conn->prepare($sql);
  if (!$st) throw new Exception('Falha ao preparar busca de token.');
  $st->bind_param('i', $socio_id);
  $st->execute();
  $res = $st->get_result()->fetch_assoc();
  return $res ?: null;
}

// Incrementa tentativas de um token
function otp_increment_attempt(mysqli $conn, int $token_id): void {
  $sql = "UPDATE tokens_verificacao SET tentativas = tentativas + 1 WHERE id=?";
  $st = $conn->prepare($sql);
  if ($st) { $st->bind_param('i', $token_id); $st->execute(); }
}

// Marca o token como usado
function otp_mark_used(mysqli $conn, int $token_id): void {
  $sql = "UPDATE tokens_verificacao SET usado_em = NOW() WHERE id=?";
  $st = $conn->prepare($sql);
  if ($st) { $st->bind_param('i', $token_id); $st->execute(); }
}

// Invalida o token (opcional: antecipar expiração)
function otp_invalidate(mysqli $conn, int $token_id): void {
  $sql = "UPDATE tokens_verificacao SET expira_em = NOW() WHERE id=?";
  $st = $conn->prepare($sql);
  if ($st) { $st->bind_param('i', $token_id); $st->execute(); }
}

// Rate limit: conta quantos tokens foram criados nos últimos X minutos
function otp_count_recent_tokens(mysqli $conn, int $socio_id, int $minutes_window = 10): int {
  $sql = "SELECT COUNT(*) AS c FROM tokens_verificacao
          WHERE socio_id=? AND criado_em > DATE_SUB(NOW(), INTERVAL ? MINUTE)";
  $st = $conn->prepare($sql);
  if (!$st) return 0;
  $st->bind_param('ii', $socio_id, $minutes_window);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  return (int)($row['c'] ?? 0);
}
