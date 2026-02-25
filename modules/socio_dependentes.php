<?php

require_once 'includes/db.php';
$conn = db_connect();

// Obtém o ID do sócio da query string
$socio_id = $_GET['socio_id'] ?? null;

if (!$socio_id) {
    die('Sócio não especificado.');
}

// Busca os dados do sócio
$stmt = $conn->prepare("SELECT id, nome FROM socios WHERE id = ?");
$stmt->bind_param("i", $socio_id);
$stmt->execute();
$result = $stmt->get_result();
$socio = $result->fetch_assoc();
$stmt->close();

if (!$socio) {
    die('Sócio não encontrado.');
}

// Busca os dependentes do sócio
$stmt = $conn->prepare("
    SELECT 
        d.id AS dependente_id,
        d.nome AS dependente_nome,
        d.data_nascimento,
        d.documento,
        d.parentesco AS parentesco_id,
        p.nome AS parentesco_nome,
        d.foto
    FROM dependentes d
    JOIN parentescos p ON d.parentesco = p.id
    WHERE d.socio_id = ?
");
$stmt->bind_param("i", $socio_id);
$stmt->execute();
$result = $stmt->get_result();
$dependentes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Busca todos os parentescos para o select
$stmt = $conn->prepare("SELECT id, nome FROM parentescos ORDER BY nome ASC");
$stmt->execute();
$result = $stmt->get_result();
$parentescos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Dependentes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h1>Gerenciar Dependentes de <?php echo htmlspecialchars($socio['nome']); ?></h1>
    <a href="index.php?route=lista_socios" class="btn btn-secondary mb-3">Voltar para Lista de Sócios</a>
    <button type="button" class="btn btn-success mb-3" onclick="addDependenteRow()">Adicionar Dependente</button>
    
    <form action="modules/process_dependentes.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="socio_id" value="<?php echo $socio_id; ?>">
        <table class="table table-bordered" id="dependentes-table">
    <thead>
        <tr>
            <th>Foto</th>
            <th>Nome</th>
            <th>Data de Nascimento</th>
            <th>Documento</th>
            <th>Parentesco</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($dependentes)) : ?>
            <?php foreach ($dependentes as $dependente) : ?>
                <tr>
                    <td>
                        <?php if (!empty($dependente['foto'])) : ?>
                            <img src="uploads/<?php echo htmlspecialchars($dependente['foto']); ?>" 
                                 alt="Foto do Dependente" class="img-thumbnail" style="width: 80px; height: 80px;">
                        <?php else : ?>
                            <span>Sem Foto</span>
                        <?php endif; ?>
                        <input type="file" name="dependentes[foto][<?php echo $dependente['dependente_id']; ?>]" class="form-control mt-2">
                    </td>
                    <td>
                        <input type="text" name="dependentes[nome][]" class="form-control" 
                               value="<?php echo htmlspecialchars($dependente['dependente_nome']); ?>" required>
                        <input type="hidden" name="dependentes[id][]" 
                               value="<?php echo $dependente['dependente_id']; ?>">
                    </td>
                    <td>
                        <input type="date" name="dependentes[data_nascimento][]" class="form-control" 
                               value="<?php echo htmlspecialchars($dependente['data_nascimento']); ?>" required>
                    </td>
                    <td>
                        <input type="text" name="dependentes[documento][]" class="form-control" 
                               value="<?php echo htmlspecialchars($dependente['documento']); ?>" required>
                    </td>
                    <td>
                        <select name="dependentes[parentesco][]" class="form-select" required>
                            <option value="">Selecione</option>
                            <?php foreach ($parentescos as $parentesco) : ?>
                                <option value="<?php echo $parentesco['id']; ?>"
                                    <?php echo $parentesco['id'] == $dependente['parentesco_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($parentesco['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger" onclick="removeRow(this)">Excluir</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr>
                <td colspan="6" class="text-center">Nenhum dependente encontrado.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
    </form>
</div>
<script>
    const parentescos = <?php echo json_encode($parentescos); ?>;

    function addDependenteRow() {
        const table = document.getElementById('dependentes-table').querySelector('tbody');
        const newRow = document.createElement('tr');
        let parentescoOptions = '<option value="">Selecione</option>';

        for (const parentesco of parentescos) {
            parentescoOptions += `<option value="${parentesco.id}">${parentesco.nome}</option>`;
        }

        newRow.innerHTML = `
            <td>
                <input type="text" name="dependentes[nome][]" class="form-control" placeholder="Nome do dependente" required>
                <input type="hidden" name="dependentes[id][]" value="">
            </td>
            <td>
                <input type="date" name="dependentes[data_nascimento][]" class="form-control" required>
            </td>
            <td>
                <input type="text" name="dependentes[documento][]" class="form-control" placeholder="Documento" required>
            </td>
            <td>
                <select name="dependentes[parentesco][]" class="form-select" required>
                    ${parentescoOptions}
                </select>
            </td>
            <td>
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">Excluir</button>
            </td>
        `;
        table.appendChild(newRow);
    }

    function removeRow(button) {
        button.closest('tr').remove();
    }
</script>
</body>
</html>