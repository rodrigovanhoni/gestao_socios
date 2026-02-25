<?php
require_once '../includes/db.php';
$conn = db_connect();

$termo = $_GET['busca'] ?? '';
$termo = '%' . $conn->real_escape_string($termo) . '%';

$sql = "
   SELECT d.*, 
       p.nome AS parentesco_nome, 
       s.nome AS socio_nome, 
       s.matricula AS socio_matricula 
FROM dependentes d
LEFT JOIN parentescos p ON d.parentesco = p.id
JOIN socios s ON d.socio_id = s.id
WHERE (d.nome LIKE ? 
   OR d.documento LIKE ? 
   OR d.status LIKE ? 
   OR s.nome LIKE ?)
   AND d.status = 'pendente'
ORDER BY d.data_nascimento

";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $termo, $termo, $termo, $termo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0):
    while ($dependente = $result->fetch_assoc()): ?>
        <tr id="dependente-<?= $dependente['id'] ?>">
            <td><?= htmlspecialchars($dependente['nome']) ?></td>
            <td><?= date('d/m/Y', strtotime($dependente['data_nascimento'])) ?></td>
            <td><?= htmlspecialchars($dependente['documento']) ?></td>
            <td><?= htmlspecialchars($dependente['parentesco_nome']) ?></td>
            <td>
                <?php if (!empty($dependente['foto'])): ?>
                    <img src="images/dependentes/<?= htmlspecialchars($dependente['foto']) ?>" alt="Foto" style="width: 60px; height: 60px; object-fit: cover;">
                <?php else: ?>
                    Sem foto
                <?php endif; ?>
            </td>
             <td>
                <?= htmlspecialchars($dependente['socio_nome']) ?> (<?= htmlspecialchars($dependente['socio_matricula']) ?>)
            </td>
            <td>
                <button 
                    class="btn btn-success btn-sm btn-homologar" 
                    data-id="<?= $dependente['id'] ?>" 
                    data-acao="homologar">Homologar
                </button>
                <button 
                    class="btn btn-danger btn-sm btn-rejeitar" 
                    data-id="<?= $dependente['id'] ?>" 
                    data-acao="rejeitar">Rejeitar
                </button>
            </td>
        </tr>
    <?php endwhile;
else: ?>
    <tr>
        <td colspan="7" class="text-center">Nenhum dependente encontrado.</td>
    </tr>
<?php endif; ?>