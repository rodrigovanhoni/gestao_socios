<?php
require_once 'includes/db.php';
$conn = db_connect();


// Configuração da paginação
$itens_por_pagina = 12;
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_atual - 1) * $itens_por_pagina;

// Termo de busca
$busca = isset($_GET['busca']) ? $_GET['busca'] : '';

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

// Consulta principal com LIMIT e OFFSET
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
         FROM telefones t WHERE t.socio_id = s.id) AS telefones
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
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Sócios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .foto-socio {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
        }
        
        .socio-card {
            transition: transform 0.2s;
        }
        
        .socio-card:hover {
            transform: translateY(-5px);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .search-box {
            max-width: 500px;
            margin: 0 auto 2rem auto;
        }

        .pagination {
            justify-content: center;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <!-- Navbar permanece igual -->

    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h1 class="h3">Lista de Sócios</h1>
            <a href="index.php?route=add_socio" class="btn btn-success">Adicionar Sócio</a>
        </div>

        <!-- Campo de busca -->
        <div class="search-box">
            <form action="" method="GET" class="d-flex gap-2">
                <input type="hidden" name="route" value="<?php echo $_GET['route'] ?? ''; ?>">
                <input type="text" 
                       name="busca" 
                       class="form-control" 
                       placeholder="Buscar por nome, matrícula ou CPF..."
                       value="<?php echo htmlspecialchars($busca); ?>">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <?php if(!empty($busca)): ?>
                    <a href="?route=<?php echo $_GET['route'] ?? ''; ?>" class="btn btn-secondary">Limpar</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Resultados da busca -->
        <?php if(!empty($busca)): ?>
            <div class="alert alert-info">
                Encontrados <?php echo $total_registros; ?> sócio(s) para "<?php echo htmlspecialchars($busca); ?>"
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $foto = !empty($row['foto']) ? 'images/' . $row['foto'] : 'images/default-avatar.png';
                    echo "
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
                                    <a href='index.php?route=delete_socio&id={$row['id_socio']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Tem certeza que deseja excluir este sócio?\");'>Excluir</a>
                                    <a href='index.php?route=socio_dependentes&socio_id={$row['id_socio']}' class='btn btn-sm btn-info'>Dependentes</a>
                                </div>
                            </div>
                        </div>
                    </div>";
                }
            } else {
                echo "<div class='col-12'><div class='alert alert-info'>Nenhum sócio encontrado.</div></div>";
            }
            ?>
        </div>

        <!-- Paginação -->
        <?php if($total_paginas > 1): ?>
        <nav aria-label="Navegação das páginas">
            <ul class="pagination">
                <?php if($pagina_atual > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?route=<?php echo $_GET['route'] ?? ''; ?>&pagina=1<?php echo !empty($busca) ? '&busca='.urlencode($busca) : ''; ?>">Primeira</a>
                    </li>
                <?php endif; ?>

                <?php
                $inicio = max(1, $pagina_atual - 2);
                $fim = min($total_paginas, $pagina_atual + 2);

                for($i = $inicio; $i <= $fim; $i++): ?>
                    <li class="page-item <?php echo $i === $pagina_atual ? 'active' : ''; ?>">
                        <a class="page-link" href="?route=<?php echo $_GET['route'] ?? ''; ?>&pagina=<?php echo $i; ?><?php echo !empty($busca) ? '&busca='.urlencode($busca) : ''; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>

                <?php if($pagina_atual < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="?route=<?php echo $_GET['route'] ?? ''; ?>&pagina=<?php echo $total_paginas; ?><?php echo !empty($busca) ? '&busca='.urlencode($busca) : ''; ?>">Última</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>