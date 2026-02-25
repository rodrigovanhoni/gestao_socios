<?php

require_once '../includes/db.php';
$conn = db_connect();


// Parâmetros
$busca = isset($_GET['busca']) ? $_GET['busca'] : '';
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$itens_por_pagina = 9;
$offset = ($pagina_atual - 1) * $itens_por_pagina;

// Consulta para contar total de registros
$query_count = "
    SELECT COUNT(*) as total 
    FROM socios s
    LEFT JOIN cargos c ON s.cargo_id = c.id
    WHERE s.nome LIKE ? OR s.matricula LIKE ? OR s.cpf LIKE ?
";

$stmt_count = $conn->prepare($query_count);
$termo_busca = "%{$busca}%";
$stmt_count->bind_param("sss", $termo_busca, $termo_busca, $termo_busca);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $itens_por_pagina);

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
        IF(s.aposentado> 0, '(APOSENTADO)', '') AS ehaposentado,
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
    WHERE 
        s.nome LIKE ? OR s.matricula LIKE ? OR s.cpf LIKE ?
    ORDER BY 
        s.nome
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("sssii", $termo_busca, $termo_busca, $termo_busca, $itens_por_pagina, $offset);
$stmt->execute();
$result = $stmt->get_result();

$ATIVO_ID = 1;

$html = '';

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $foto = !empty($row['foto']) ? 'images/' . $row['foto'] : 'images/semfoto.png';
        $statussocio = $row['status_socio']." ".$row['ehaposentado'];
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
                        <p class='card-text'><strong>Status:</strong> {$statussocio}</p>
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
if ($total_paginas > 1) {
    $paginacao .= '<nav aria-label="Navegação das páginas"><ul class="pagination">';
    
    if ($pagina_atual > 1) {
        $paginacao .= "<li class='page-item'><a class='page-link' href='#' data-pagina='1'>Primeira</a></li>";
    }

    $inicio = max(1, $pagina_atual - 2);
    $fim = min($total_paginas, $pagina_atual + 2);

    for ($i = $inicio; $i <= $fim; $i++) {
        $active = $i === $pagina_atual ? 'active' : '';
        $paginacao .= "<li class='page-item {$active}'><a class='page-link' href='#' data-pagina='{$i}'>{$i}</a></li>";
    }

    if ($pagina_atual < $total_paginas) {
        $paginacao .= "<li class='page-item'><a class='page-link' href='#' data-pagina='{$total_paginas}'>Última</a></li>";
    }

    $paginacao .= '</ul></nav>';
}

echo json_encode([
    'html' => $html,
    'paginacao' => $paginacao,
    'total' => $total_registros
]);

$conn->close();
?>