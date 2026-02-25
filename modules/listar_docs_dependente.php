<?php
// listar_docs_dependente.php
header('Content-Type: application/json; charset=utf-8');



try {
    session_start();
    if ((empty($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'diretor') && (empty($_SESSION['veic_socio_id']))) {
        throw new Exception('Acesso negado.');
    }

    $dependente_id = intval($_GET['dependente_id'] ?? 0);
    if ($dependente_id <= 0) throw new Exception('ID inválido.');
    
    $baseHttp = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    // Caminho até a pasta gestao_socios (ajuste se necessário)
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); // ex: /gestao_socios/modules
    $rootPath = rtrim(dirname($basePath), '/');               // ex: /gestao_socios

    $serveUrl = $baseHttp . $rootPath . '/modules/serve_doc_dependente.php';
    $filesUrl = $baseHttp . $rootPath . '/images/dependentes/docs/' . $dependente_id;

    $baseDir = realpath(__DIR__ . '/..'); // /admin ou similar
    $docsDir = $baseDir . "/images/dependentes/docs/{$dependente_id}";
    $baseUrl = "../images/dependentes/docs/{$dependente_id}";

    $lista = [];
    if (is_dir($docsDir)) {
        foreach (scandir($docsDir) as $f) {
            if ($f === '.' || $f === '..') continue;
            // Sanitiza
            $safe = basename($f);
            $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
            $isImg = in_array($ext, ['jpg','jpeg','png','webp','gif'], true);
            $lista[] = [
                'nome' => $safe,
                'url'     => $serveUrl . '?dep='.$dependente_id.'&f=' . rawurlencode($safe), // ABSOLUTO
                'preview' => $isImg ? $filesUrl . '/' . rawurlencode($safe) : null,          // ABSOLUTO
                'ext'  => $ext
            ];
        }
    }

    echo json_encode(['success'=>true, 'docs'=>$lista], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    exit;
}
