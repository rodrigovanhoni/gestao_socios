<?php
require_once '../includes/db.php';
$conn = db_connect();

$busca  = $_GET['busca']  ?? '';
$status = $_GET['status'] ?? ''; // novo: id do status opcional

$ATIVO_ID = 1;

// Monta WHERE dinamicamente com parâmetros preparados
$where = [];
$params = [];
$types  = '';

// Filtro texto (nome, matricula, cpf)
if ($busca !== '') {
  $where[] = '(s.nome LIKE ? OR s.matricula LIKE ? OR s.cpf LIKE ?)';
  $like = '%' . $busca . '%';
  $params[] = $like; $params[] = $like; $params[] = $like;
  $types .= 'sss';
}

// Filtro de status (id)
if ($status !== '' && ctype_digit($status)) {
  $where[] = 's.status_id = ?';
  $params[] = (int)$status;
  $types   .= 'i';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "
  SELECT 
    s.id AS id_socio,
    s.matricula,
    s.nome AS nome_socio,
    s.cpf,
    s.email_pessoal,
    st.nome AS status_socio,
    c.nome AS cargo,
    (
      SELECT GROUP_CONCAT(CONCAT(t.numero, ' (', t.tipo, ')') SEPARATOR ', ')
      FROM telefones t
      WHERE t.socio_id = s.id
    ) AS telefones,
    s.status_id,
    IF(s.aposentado> 0, '(APOSENTADO)', '') AS ehaposentado
  FROM socios s
  LEFT JOIN cargos c ON s.cargo_id = c.id
  LEFT JOIN status st ON s.status_id = st.id
  $whereSql
  ORDER BY s.nome ASC
";

$stmt = $conn->prepare($sql);
if ($params) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$html = '';
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $acao = ((int)$row['status_id'] === (int)$ATIVO_ID) ? 'Inativar' : 'Ativar';
    $statussocio = $row['status_socio']." ".$row['ehaposentado'];
    $html .= "<tr>
      <td>".htmlspecialchars($row['matricula'] ?? '')."</td>
      <td>".htmlspecialchars($row['nome_socio'] ?? '')."</td>
      <td>".htmlspecialchars($row['cpf'] ?? '')."</td>
      <td>".htmlspecialchars($row['email_pessoal'] ?? '')."</td>
      <td>".htmlspecialchars($row['telefones'] ?? '')."</td>
      <td>".htmlspecialchars($row['cargo'] ?? '')."</td>
      <td>".htmlspecialchars($statussocio ?? '')."</td>
      <td class='text-nowrap'>
        <a href='index.php?route=edit_socio&id=".intval($row['id_socio'])."' class='btn btn-sm btn-warning'>Editar</a>
        <button
          class='btn btn-sm btn-outline-secondary'
          data-bs-toggle='modal'
          data-bs-target='#modalStatus'
          data-socio-id='".intval($row['id_socio'])."'
          data-nome=\"".htmlspecialchars($row['nome_socio'] ?? '')."\"
          data-status-id='".intval($row['status_id'])."'
          data-status=\"".htmlspecialchars($row['status_socio'] ?? '')."\"
        >$acao</button>
      </td>
    </tr>";
  }
} else {
  $html = "<tr><td colspan='8' class='text-center'>Nenhum sócio encontrado.</td></tr>";
}

echo json_encode([
  'html'  => $html,
  'total' => $result ? $result->num_rows : 0
]);

$conn->close();
