<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
    $mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('m');

    $conn = db_connect();

    $sql = "
      SELECT 
        av.data_viagem,
        SUM(1 + av.numero_acompanhantes) AS total_pessoas,
        DATE_FORMAT(SUBTIME(MIN(av.hora_consulta), '02:00:00'), '%H:%i') AS saida_prevista
      FROM agenda_veiculo av
      WHERE av.status IN ('pendente','aprovada')
        AND YEAR(av.data_viagem) = ?
        AND MONTH(av.data_viagem) = ?
      GROUP BY av.data_viagem
      ORDER BY av.data_viagem ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $ano, $mes);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_all(MYSQLI_ASSOC);

    echo json_encode(['ok'=>true, 'data'=>$data], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'msg'=>$e->getMessage()]);
}
