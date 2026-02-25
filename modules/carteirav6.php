<?php
require_once '../includes/db.php';

if (!isset($_GET['doc'])) {
    die('Documento não fornecido');
}

$documento_busca = $_GET['doc'];
$conn = db_connect();

// Verifica se é um dependente
$sql = "SELECT d.*, s.nome as titular_nome, s.matricula as titular_matricula 
        FROM dependentes d 
        JOIN socios s ON d.socio_id = s.id 
        WHERE d.documento = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $documento_busca);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // É um dependente
    $pessoa = $result->fetch_assoc();
    $tipo = "Dependente";
    $titular = $pessoa['titular_nome'];
    $nome = $pessoa['nome'];
    $documento = $pessoa['documento'];
    $foto = '../images/' . $pessoa['foto'];
    $matricula = $pessoa['titular_matricula'];
} else {
    // Tenta buscar como sócio titular
    $sql = "SELECT * FROM socios WHERE cpf = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $documento_busca);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $pessoa = $result->fetch_assoc();
        $tipo = "Titular";
        $titular = null;
        $nome = $pessoa['nome'];
        $documento = $pessoa['cpf'];
        $foto = '../images/' . $pessoa['foto'];
        $matricula = $pessoa['matricula'];
    } else {
        die('Pessoa não encontrada');
    }
}

$conn->close();

// Função para formatar CPF/Documento
function formatarDocumento($doc) {
    $doc = preg_replace("/[^0-9]/", "", $doc);
    if (strlen($doc) == 11) {
        return preg_replace("/(\d{3})(\d{3})(\d{3})(\d{2})/", "$1.$2.$3-$4", $doc);
    }
    return $doc;
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carteirinha de Sócio - SINTRAPORT</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
  .sintraport-card {
    width: 540px;
    max-width: 98vw;
    aspect-ratio: 1.586;
    border-radius: 16px;
    border: 2px solid #0d47a1;
    box-shadow: 0 4px 24px rgba(13, 71, 161, 0.13);
    background: linear-gradient(135deg, #e3f0fc 0%, #f6fbff 100%);
    overflow: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
  }
  .watermark {
    position: absolute;
    top: 56%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-22deg);
    opacity: 0.08;
    font-size: 3.6rem;
    font-weight: bold;
    pointer-events: none;
    z-index: 1;
    color: #1565c0;
    user-select: none;
    white-space: nowrap;
    letter-spacing: 4px;
  }
  .sintraport-header {
    display: flex;
    align-items: center;
    background: #1976d2 linear-gradient(120deg, #1976d2 80%, #1e88e5 100%);
    color: #fff;
    padding: 0.7rem 1.65rem 0.7rem 1.1rem;
    border-radius: 15px 15px 0 0;
    position: relative;
    z-index: 2;
    min-height: 56px;
    gap: 1rem;
  }
  .sintraport-logo {
    height: 54px;
    width: 54px;
    object-fit: contain;
    background: #fff;
    border-radius: 11px;
    padding: 4px;
    border: 1.5px solid #1565c0;
  }
  .sintraport-header-title {
    font-size: 1.24rem;
    font-weight: 700;
    letter-spacing: 1px;
    color: #fff;
    margin-bottom: 0;
  }
  .sintraport-header-subtitle {
    font-size: 0.95rem;
    color: #bbdefb;
    font-weight: 400;
    margin-bottom: 0;
    margin-top: 0;
  }
  .sintraport-content {
    flex: 1 1 auto;
    display: flex;
    flex-direction: row;
    align-items: stretch;
    z-index: 2;
    position: relative;
    padding: 0.85rem 1.2rem 0.7rem 1.2rem;
    min-height: 0;
  }
  .sintraport-photo-area {
    min-width: 126px;
    max-width: 140px;
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-right: 1.2rem;
    gap: 0.4rem;
  }
  .sintraport-photo {
    width: 126px;
    height: 154px;
    border: 2px solid #1976d2;
    border-radius: 9px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 2px 10px #0d47a116;
  }
  .sintraport-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .sintraport-update-btn {
    background: #1976d2;
    color: #fff;
    border-radius: 16px;
    padding: 0.33rem 1rem;
    font-size: 0.98em;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 2px 8px #1976d226;
    border: none;
    transition: background 0.15s, color 0.15s;
    display: block;
    width: 100%;
    text-align: center;
    margin-top: 0.28rem;
    min-width: 110px;
    max-width: 100%;
  }
  .sintraport-update-btn:hover,
  .sintraport-update-btn:focus {
    background: #0d47a1;
    color: #fff;
    text-decoration: none;
  }
  .sintraport-info-area {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    min-width: 0;
    justify-content: center;
  }
  .sintraport-info-row {
    margin-bottom: 0.38rem;
    font-size: 1.04em;
    border-bottom: 1px dotted #b0c4de;
    padding-bottom: 0.1em;
    min-height: 2.5em;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
  }
  .sintraport-info-row .sintraport-label {
    margin-bottom: 0.23em;
    display: block;
    line-height: 1.1;
    color: #022075ff;
    font-size: 0.74em;
    font-weight: 500;
  }
  .sintraport-info-row .sintraport-data {
    word-break: break-word;
    white-space: normal;
    line-height: 1.1;
    font-size: 1.09em;
    font-weight: bold;
  }
  .sintraport-data.nome-destaque {
    font-size: 1.05em;
    max-height: 2.4em;
    overflow: hidden;
    display: block;
  }
  .sintraport-validity {
    font-size: 0.63em;
    color: #1976d2;
    text-align: right;
    margin-top: 0.65rem;
    font-style: italic;
    letter-spacing: 1px;
    z-index: 2;
    position: relative;
  }

  /* RESPONSIVO: retrato estreito: foto e botão LADO A LADO */
  @media (max-width: 650px) {
    .sintraport-card { width: 98vw; min-width: unset; }
    .sintraport-content { flex-direction: column; padding: 0.8rem 0.5rem 0.6rem 0.5rem;}
    .sintraport-photo-area {
      margin-right: 0;
      flex-direction: row;
      justify-content: center;
      gap: 0.7rem;
      width: 100%;
      max-width: none;
      min-width: unset;
      align-items: flex-start;
    }
    .sintraport-photo {
      width: 94px;
      height: 114px;
      margin-bottom: 0;
      min-width: 70px;
      max-width: 36vw;
    }
    .sintraport-update-btn {
      margin-top: 0;
      min-width: 80px;
      width: auto;
      max-width: 48vw;
      align-self: flex-start;
      font-size: 0.97em;
      padding: 0.32rem 0.8rem;
    }
    .sintraport-info-area { margin-top: 0.7rem;}
    .sintraport-validity { text-align:center; margin-top: 0.55rem;}
  }
  @media (max-width: 400px) {
    .sintraport-card { aspect-ratio: unset;}
    .sintraport-header { padding: 0.45rem 0.7rem;}
    .sintraport-content { padding: 0.7rem 0.15rem;}
    .sintraport-photo { width: 80px; height: 98px;}
    .sintraport-update-btn { padding: 0.22rem 0.5rem; font-size: 0.85em;}
  }
</style>
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">

  <div class="sintraport-card shadow position-relative">
    <div class="watermark">SINTRAPORT</div>
    <div class="sintraport-header">
      <img src="../images/logo2.png" alt="Logo SINTRAPORT" class="sintraport-logo">
      <div>
        <div class="sintraport-header-title">SINTRAPORT</div>
        <div class="sintraport-header-subtitle">Carteira de Identificação do Sócio</div>
      </div>
    </div>
    <div class="sintraport-content">
      <div class="sintraport-photo-area">
        <div class="sintraport-photo">
          <img src="<?php echo htmlspecialchars($foto); ?>" alt="Foto do Sócio">
        </div>
        <?php if ($tipo === "Titular"): ?>
        <a href="atualizar_dados.php?cpf=<?=urlencode($documento)?>" 
           class="sintraport-update-btn">Atualizar meus dados</a>
        <?php endif; ?>
      </div>
      <div class="sintraport-info-area ps-1">
        <div class="sintraport-info-row">
          <span class="sintraport-label">Nome</span>
          <span class="sintraport-data nome-destaque">PAULO SERGIO PAIVA VALENTIM DOS SANTOS SANTOS SANTOS</span>
        </div>
        <div class="sintraport-info-row">
          <span class="sintraport-label">CPF</span>
          <span class="sintraport-data"><?php echo formatarDocumento($documento); ?></span>
        </div>
        <div class="sintraport-info-row">
          <span class="sintraport-label">Categoria</span>
          <span class="sintraport-data"><?php echo htmlspecialchars($tipo); ?></span>
        </div>
        <div class="sintraport-info-row">
          <?php if ($tipo === "Dependente"): ?>
            <span class="sintraport-label">Titular</span>
            <span class="sintraport-data"><?php echo htmlspecialchars($titular); ?></span>
          <?php else: ?>
            <span class="sintraport-label">Matrícula</span>
            <span class="sintraport-data"><?php echo htmlspecialchars($matricula); ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="px-3 sintraport-validity">
      Válido em todo território nacional
    </div>
  </div>
  <!-- Bootstrap JS (opcional) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>