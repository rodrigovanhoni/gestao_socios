<?php
// serve_doc_dependente.php

try {
    session_start();
    if ((empty($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'diretor') && (empty($_SESSION['veic_socio_id']))) {
        throw new Exception('Acesso negado.');
    }

    $dep = intval($_GET['dep'] ?? 0);
    $f   = $_GET['f'] ?? '';

    if ($dep <= 0 || $f === '') { http_response_code(400); exit('Parâmetros inválidos.'); }

    $baseDir = realpath(__DIR__ . '/..');
    $docsDir = $baseDir . "/images/dependentes/docs/{$dep}";
    $safe = basename($f);
    $full = $docsDir . '/' . $safe;

    if (!is_file($full)) { http_response_code(404); exit('Arquivo não encontrado.'); }

    $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
    $mime = [
        'pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'
    ][$ext] ?? 'application/octet-stream';

    header('Content-Type: '.$mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($full));
    // Para inline no navegador em PDFs/imagens:
    header('Content-Disposition: inline; filename="'.rawurlencode($safe).'"');
    readfile($full);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Erro ao servir arquivo.');
}
