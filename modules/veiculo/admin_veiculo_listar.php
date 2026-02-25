<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); throw new Exception('Acesso negado'); }

    $ano    = isset($_GET['ano']) && $_GET['ano']!=='' ? (int)$_GET['ano'] : null;
    $mes    = isset($_GET['mes']) && $_GET['mes']!=='' ? (int)$_GET['mes'] : null;
    $status = trim($_GET['status'] ?? '');
    $q      = trim($_GET['q'] ?? '');

    $conn = db_connect();

    $sql = "SELECT 
              av.id,
              av.data_viagem,
              av.hora_consulta,
              av.passageiro_tipo,
              av.dependente_id,
              av.telefone_contato,
              av.numero_acompanhantes,
              av.destino,
              av.status,
              av.motivo_cancelamento,
              av.diretor_id,
              DATE_FORMAT(av.created_at, '%d/%m/%Y') as created_at,
              s.id AS socio_id,
              s.nome AS socio_nome,
              s.matricula AS socio_matricula,
              s.cpf AS socio_cpf,
              d.nome AS dependente_nome,
              d.parentesco AS dependente_parentesco,
              u.username AS diretor_username
            FROM agenda_veiculo av
            LEFT JOIN socios s ON s.id = av.socio_id
            LEFT JOIN dependentes d ON d.id = av.dependente_id
            LEFT JOIN usuarios u ON u.id = av.diretor_id";
    $where = [];
    $params = [];
    $types  = '';

    if (!is_null($ano)) { $where[] = "YEAR(av.data_viagem)=?"; $params[]=$ano; $types.='i'; }
    if (!is_null($mes)) { $where[] = "MONTH(av.data_viagem)=?"; $params[]=$mes; $types.='i'; }
    if (in_array($status, ['pendente','aprovada','negada','cancelada'], true)) { $where[] = "av.status = ?"; $params[]=$status; $types.='s'; }
    if ($q !== '') {
        $like = '%'.$q.'%';
        $where[] = "(s.nome LIKE ? OR s.matricula LIKE ? OR s.cpf LIKE ? OR d.nome LIKE ?)";
        array_push($params, $like, $like, $like, $like);
        $types .= 'ssss';
    }
    if ($where) $sql .= " WHERE ".implode(' AND ', $where);
    $sql .= " ORDER BY av.data_viagem DESC, av.id DESC LIMIT 500";

    $stmt = $conn->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['ok'=>false, 'msg'=>$e->getMessage()]);
}
