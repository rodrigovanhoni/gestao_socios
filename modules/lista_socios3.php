<?php
                require_once 'includes/db.php';
                $conn = db_connect();

                // Consulta para buscar os dados dos sócios
                $query = "
                    SELECT 
                        s.id AS id_socio,
                        s.matricula,
                        s.nome AS nome_socio,
                        s.cpf,
                        s.email_pessoal,
                        s.status,
                        s.foto,
                        c.nome AS cargo,
                        (SELECT GROUP_CONCAT(CONCAT(t.numero, ' (', t.tipo, ')') SEPARATOR ', ') 
                        FROM telefones t WHERE t.socio_id = s.id) AS telefones
                    FROM 
                        socios s
                    LEFT JOIN 
                        cargos c ON s.cargo_id = c.id
                    ORDER BY 
                        s.nome
                ";

                $result = $conn->query($query);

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
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }
        
        @media (max-width: 768px) {
            .table-responsive-stack td,
            .table-responsive-stack th {
                display: block;
                width: 100%;
            }
            
            .table-responsive-stack tr {
                display: block;
                margin-bottom: 1rem;
                border: 1px solid #dee2e6;
            }
            
            .table-responsive-stack td::before {
                content: attr(data-label);
                font-weight: bold;
                display: inline-block;
                width: 120px;
            }
            
            .btn-group-vertical {
                display: flex;
                gap: 0.25rem;
            }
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

        <div class="table-responsive">
            <table class="table table-striped table-hover table-responsive-stack">
                <thead class="table-dark">
                    <tr>
                        <th>Foto</th>
                        <th>Matricula</th>
                        <th>Nome</th>
                        <th>CPF</th>
                        <th>E-mail</th>
                        <th>Telefone</th>
                        <th>Cargo</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $foto_path = !empty($row['foto']) ? 'images/' . $row['foto'] : 'images/logo.png';
                            echo "<tr>
                                <td data-label='Foto'><img src='{$foto_path}' alt='Foto do sócio' class='foto-socio'></td>
                                <td data-label='Matrícula'>{$row['matricula']}</td>
                                <td data-label='Nome'>{$row['nome_socio']}</td>
                                <td data-label='CPF'>{$row['cpf']}</td>
                                <td data-label='E-mail'>{$row['email_pessoal']}</td>
                                <td data-label='Telefone'>{$row['telefones']}</td>
                                <td data-label='Cargo'>{$row['cargo']}</td>
                                <td data-label='Status'>{$row['status']}</td>
                                <td data-label='Ações'>
                                    <div class='btn-group-vertical'>
                                        <a href='index.php?route=edit_socio&id={$row['id_socio']}' class='btn btn-sm btn-warning'>Editar</a>
                                        <a href='index.php?route=delete_socio&id={$row['id_socio']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Tem certeza que deseja excluir este sócio?\");'>Excluir</a>
                                        <a href='index.php?route=socio_dependentes&socio_id={$row['id_socio']}' class='btn btn-sm btn-info'>Dependentes</a>
                                    </div>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='9' class='text-center'>Nenhum sócio encontrado.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>