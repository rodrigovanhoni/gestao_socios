<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); throw new Exception('Acesso negado'); }

    // Parâmetros (mes/ano podem vir vazios para "Todos")
    // Se vierem vazios, não filtra por data.
    $ano    = isset($_GET['ano']) && $_GET['ano'] !== '' ? (int)$_GET['ano'] : null;
    $mes    = isset($_GET['mes']) && $_GET['mes'] !== '' ? (int)$_GET['mes'] : null;
    $status = trim($_GET['status'] ?? '');
    $tipo   = trim($_GET['tipo'] ?? '');
    $q      = trim($_GET['q'] ?? '');

    $conn = db_connect();

    $sqlBase = "SELECT r.id,
                       r.data_reserva,
                       r.status,
                       r.tipo_locatario,
                       r.nome_locatario,
                       r.socio_id,
                       DATE_FORMAT(r.created_at, '%d/%m/%Y') AS created_at,
                       s.matricula,
                       s.nome AS socio_nome,
                       r.observacoes,
                       r.tipo_reserva,
                       r.motivo_cancelamento,
                       u.username AS diretor_username
                FROM reservas_chacara r
                LEFT JOIN socios s ON s.id = r.socio_id
                LEFT JOIN usuarios u ON u.id = r.diretor_id";

    $where = [];
    $params = [];
    $types  = '';

    if (!is_null($ano)) { $where[] = "YEAR(r.data_reserva)=?";  $params[] = $ano; $types .= 'i'; }
    if (!is_null($mes)) { $where[] = "MONTH(r.data_reserva)=?"; $params[] = $mes; $types .= 'i'; }

    if (in_array($status, ['pendente','aprovada','negada','cancelada'], true)) {
        $where[] = "r.status = ?";
        $params[] = $status; $types .= 's';
    }
    if (in_array($tipo, ['socio','externo'], true)) {
        $where[] = "r.tipo_locatario = ?";
        $params[] = $tipo; $types .= 's';
    }
    if ($q !== '') {
        $like = '%'.$q.'%';
        $where[] = "(r.nome_locatario LIKE ? OR s.nome LIKE ? OR s.matricula LIKE ?)";
        array_push($params, $like, $like, $like);
        $types .= 'sss';
    }

    $sql = $sqlBase;
    if ($where) $sql .= " WHERE ".implode(' AND ', $where);
    $sql .= " ORDER BY r.data_reserva DESC, r.id DESC LIMIT 500"; // limite de segurança

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['ok'=>false, 'msg'=>$e->getMessage()]);
}
