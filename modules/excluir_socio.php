<?php
$conn = db_connect();
$limit = 10; // Registros por página
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Obter sócios do banco
$result = $conn->query("SELECT * FROM socios LIMIT $limit OFFSET $offset");

// Exibir tabela
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Ações</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['nome']}</td>
            <td>{$row['email_pessoal']}</td>
            <td>
                <a href='index.php?route=editar_socio&id={$row['id']}'>Editar</a> | 
                <a href='index.php?route=excluir_socio&id={$row['id']}'>Excluir</a>
            </td>
          </tr>";
}

echo "</table>";

// Paginação
$total = $conn->query("SELECT COUNT(*) AS total FROM socios")->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

for ($i = 1; $i <= $total_pages; $i++) {
    echo "<a href='index.php?route=lista_socios&page=$i'>$i</a> ";
}

$conn->close();
?>