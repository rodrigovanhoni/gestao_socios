<?php
    require_once __DIR__ . '/../../includes/db.php';
    require_once __DIR__ . '/../../includes/helpers.php';
    header('Content-Type: application/json; charset=utf-8');

    try {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new Exception('Método inválido'); }
        
        if (!csrf_token_validate($_POST['csrf_token'] ?? null)) { 
                http_response_code(400); throw new Exception('CSRF inválido'); 
        }

        $ident = trim($_POST['matricula'] ?? $_POST['cpf'] ?? '');
        $codigo = trim($_POST['codigo'] ?? '');
        if ($ident === '' || !preg_match('/^\d{6}$/', $codigo)) throw new Exception('Dados inválidos');

        $conn = db_connect();

        // Localiza sócio por matrícula ou CPF
        $socio = null;
        $stmt = $conn->prepare("SELECT id, nome, codigo_verificacao, codigo_expira_em FROM socios WHERE matricula = ? LIMIT 1");
        $stmt->bind_param('s', $ident);
        $stmt->execute();
        $socio = $stmt->get_result()->fetch_assoc();

        if (!$socio) {
            $stmt = $conn->prepare("SELECT id, nome, codigo_verificacao, codigo_expira_em FROM socios WHERE cpf = ? LIMIT 1");
            $stmt->bind_param('s', $ident);
            $stmt->execute();
            $socio = $stmt->get_result()->fetch_assoc();
        }
        if (!$socio) throw new Exception('Sócio não encontrado');

        if (empty($socio['codigo_verificacao']) || empty($socio['codigo_expira_em'])) throw new Exception('Solicite um novo código');
        if (new DateTimeImmutable($socio['codigo_expira_em']) < new DateTimeImmutable()) throw new Exception('Código expirado');

        if (!hash_equals($socio['codigo_verificacao'], $codigo)) throw new Exception('Código inválido');

        // Limpa o código após uso (mesmo comportamento da carteirinha)
        $stmt = $conn->prepare("UPDATE socios SET codigo_verificacao = NULL, codigo_expira_em = NULL WHERE id = ?");
        $stmt->bind_param('i', $socio['id']);
        $stmt->execute();

        // Marca sessão verificada
        $_SESSION['socio_verificado'] = true;
        $_SESSION['socio_id'] = (int)$socio['id'];
        $_SESSION['socio_nome'] = $socio['nome'];

        echo json_encode(['ok'=>true, 'msg'=>'Verificado']);
    } catch (Exception $e) {
        echo json_encode(['ok'=>false, 'msg'=>$e->getMessage()]);
    }
