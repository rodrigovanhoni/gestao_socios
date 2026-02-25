<?php

require_once '../includes/db.php';
$conn = db_connect();

//print_r($_GET, true);
// Parâmetros
// Captura os parâmetros da query string
$status_id = isset($_GET['status']) ? $_GET['status'] : '';
$sexo = isset($_GET['sexo']) ? $_GET['sexo'] : '';
$tem_dependentes = isset($_GET['tem_dependentes']) ? $_GET['tem_dependentes'] : '';
$aposentado = isset($_GET['aposentado']) ? $_GET['aposentado'] : '';
$data_nascimento_inicio = isset($_GET['data_nascimento_inicio']) ? $_GET['data_nascimento_inicio'] : '';
$data_nascimento_fim = isset($_GET['data_nascimento_fim']) ? $_GET['data_nascimento_fim'] : '';
$data_admissao_inicio = isset($_GET['data_admissao_inicio']) ? $_GET['data_admissao_inicio'] : '';
$data_admissao_fim = isset($_GET['data_admissao_fim']) ? $_GET['data_admissao_fim'] : '';

//echo "Status:".$status_id.", Sexo: ".$sexo.", Tem Dependentes:".$tem_dependentes.", Aposentado:".$aposentado;
$sql = '';


if (!empty($status_id)) {
    $sql .= " AND status_id = " . intval($status_id);
}

if (!empty($sexo)) {
    $sql .= " AND sexo = '" . $conn->real_escape_string($sexo) . "'";
}

if ($tem_dependentes !== '') {
    $sql .= " AND s.id IN (SELECT socio_id FROM dependentes GROUP BY socio_id HAVING COUNT(*) > 0)"; // Filtra sócios com dependentes
    if ($tem_dependentes == 0) {
        $sql .= " AND s.id NOT IN (SELECT socio_id FROM dependentes)";
    }
}

if ($aposentado !== '') {
    $sql .= " AND aposentado = " . intval($aposentado);
}

if (!empty($data_nascimento_inicio)) {
    $sql .= " AND data_nascimento >= '" . $conn->real_escape_string($data_nascimento_inicio) . "'";
}

if (!empty($data_nascimento_fim)) {
    $sql .= " AND data_nascimento <= '" . $conn->real_escape_string($data_nascimento_fim) . "'";
}

if (!empty($data_admissao_inicio)) {
    $sql .= " AND data_admissao >= '" . $conn->real_escape_string($data_admissao_inicio) . "'";
}

if (!empty($data_admissao_fim)) {
    $sql .= " AND data_admissao <= '" . $conn->real_escape_string($data_admissao_fim) . "'";
}

if(!$sql){
    echo json_encode([
    'html' => "ERRO NA CONSULTA: sem parametros"
    ]);
    exit;
}

// Consulta principal
$query = "
    SELECT 
        s.id AS id_socio,
        s.matricula,
        s.nome AS nome_socio,
        s.cpf,
        s.email_pessoal,
        st.nome as status_socio,
        s.foto,
        c.nome AS cargo,
        (SELECT GROUP_CONCAT(CONCAT(t.numero, ' (', t.tipo, ')') SEPARATOR ', ') 
         FROM telefones t WHERE t.socio_id = s.id) AS telefones,
         status_id
    FROM 
        socios s
    LEFT JOIN 
        cargos c ON s.cargo_id = c.id
    LEFT JOIN 
        status st ON s.status_id = st.id  
     WHERE 1=1 {$sql}
     ORDER BY
        s.nome";

//echo $query;

$stmt = $conn->prepare($query);
//$stmt->bind_param("ii", $itens_por_pagina, $offset);
$stmt->execute();
$result = $stmt->get_result();

$html = '';

$ATIVO_ID = 1;

$total_registros = 0;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $total_registros++;
        $foto = !empty($row['foto']) ? 'images/' . $row['foto'] : 'images/semfoto.png';
        $html .= "
        <div class='col-12 col-md-6 col-lg-4'>
            <div class='card socio-card h-100'>
                <div class='card-body'>
                    <div class='d-flex align-items-center mb-3'>
                        <img src='{$foto}' alt='Foto do sócio' class='foto-socio me-3'>
                        <div>
                            <h5 class='card-title mb-1'>{$row['nome_socio']}</h5>
                            <p class='card-text text-muted mb-0'>Matrícula: {$row['matricula']}</p>
                        </div>
                    </div>
                    
                    <div class='mb-3'>
                        <p class='card-text mb-1'><strong>CPF:</strong> {$row['cpf']}</p>
                        <p class='card-text mb-1'><strong>E-mail:</strong> {$row['email_pessoal']}</p>
                        <p class='card-text mb-1'><strong>Telefone:</strong> {$row['telefones']}</p>
                        <p class='card-text mb-1'><strong>Cargo:</strong> {$row['cargo']}</p>
                        <p class='card-text'><strong>Status:</strong> {$row['status_socio']}</p>
                    </div>
                    
                    <div class='action-buttons'>
                        <a href='index.php?route=edit_socio&id={$row['id_socio']}' class='btn btn-sm btn-warning'>Editar</a>
                        <button 
                            class='btn btn-sm btn-outline-secondary' 
                            data-bs-toggle='modal' 
                            data-bs-target='#modalStatus'
                            data-socio-id='{$row['id_socio']}'
                            data-nome='{$row['nome_socio']}'
                            data-status-id='{$row['status_id']}'
                            data-status='{$row['status_socio']}'
                    >";

if($row['status_id'] == $ATIVO_ID)
    $html .=  'Inativar';
else    
    $html .= 'Ativar';


$html .= "
                    </button>
                    </div>

                </div>
            </div>
        </div>";
    }
} else {
    $html = "<div class='col-12'><div class='alert alert-info'>Nenhum sócio encontrado.</div></div>";
}

// Gerar HTML da paginação
$paginacao = '';

echo json_encode([
    'html' => $html,
    'paginacao' => $paginacao,
    'total' => $total_registros
]);

$conn->close();
?>