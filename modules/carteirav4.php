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
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background-color: #f4f4f4;
            min-height: 100vh;
        }

        .fullscreen-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #004d40;
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            display: none;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .fullscreen-btn {
                display: block;
            }
        }

        .card {
            width: 90mm; /* Aumentado de 85.6mm para 90mm */
            height: 57mm; /* Aumentado proporcionalmente */
            background: linear-gradient(135deg, #ffffff 0%, #f0f8ff 100%);
            border: 1px solid #000;
            border-radius: 3mm;
            padding: 2mm;
            position: relative;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            box-sizing: border-box;
        }

        .card.fullscreen {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 95vw;
            height: 60vw;
            max-height: 95vh;
            max-width: calc(95vh * 1.586);
            z-index: 1000;
        }

        .watermark {
            position: absolute;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 0.1;
            font-size: 1.2rem;
            font-weight: bold;
            text-transform: uppercase;
            pointer-events: none;
            transform: rotate(-45deg);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 2mm;
            border-bottom: 1px solid #004d40;
            padding-bottom: 2mm;
        }

        .logo {
            height: 12mm;
            object-fit: contain;
        }

        .header-text {
            flex-grow: 1;
            text-align: center;
        }

        .card-title {
            font-size: 0.9rem;
            font-weight: bold;
            color: #004d40;
            display: block;
        }

        .card-subtitle {
            font-size: 0.7rem;
            color: #004d40;
        }

        .card-body {
            display: flex;
            gap: 3mm;
            position: relative;
        }

        .card-photo {
            width: 20mm;
            height: 26mm;
            border: 1px solid #000;
            overflow: hidden;
            background: #fff;
        }

        .card-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-info {
            flex-grow: 1;
            font-size: 0.75rem; /* Diminuído de 0.8rem para 0.75rem */
            margin-right: 4mm; /* Espaço para o texto rotacionado */
        }

        .info-row {
            margin-bottom: 1mm;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 1mm;
            white-space: nowrap; /* Evita quebra de linha */
            overflow: hidden;
            text-overflow: ellipsis; /* Adiciona ... quando o texto é muito grande */
        }

        .field-label {
            font-size: 0.65rem; /* Diminuído de 0.7rem para 0.65rem */
            color: #666;
            display: block;
        }

        .field-data {
            font-weight: bold;
            color: #000;
        }

       .validity-text {
        position: absolute;
        right: 3mm; /* Ajustado para ficar mais próximo da borda */
        top: 50%;
        transform: rotate(-90deg) translateX(50%);
        transform-origin: right center;
        font-size: 0.6rem;
        color: #666;
        white-space: nowrap;
        text-align: center;
        width: auto;
    }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            z-index: 999;
        }

        .overlay.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="card" id="card">
        <div class="watermark">SINTRAPORT</div>
        <div class="card-header">
            <img src="../images/logo2.png" alt="Logo SINTRAPORT" class="logo">
            <div class="header-text">
                <span class="card-title">SINTRAPORT</span>
                <span class="card-subtitle">Carteira de Identificação do Sócio</span>
            </div>
        </div>
        <div class="card-body">
            <div class="card-photo">
                <img src="<?php echo htmlspecialchars($foto); ?>" alt="Foto do Sócio">
                <!-- Link de atualização -->
<?php if ($tipo === "Titular"): ?>
        <div class="text-center mt-2" style="width: 100%;">
            <a href="atualizar_dados.php?cpf=<?=urlencode($documento)?>">
               TET
            </a>
        </div>
    <?php endif; ?>
            </div>
            
            <div class="card-info">
                <div class="info-row">
                    <span class="field-label">Nome</span>
                    <span class="field-data nome-destaque"><?php echo htmlspecialchars($nome); ?></span>
                </div>
                <div class="info-row">
                    <span class="field-label">CPF</span>
                    <span class="field-data"><?php echo formatarDocumento($documento); ?></span>
                </div>
                <div class="info-row">
                    <span class="field-label">Categoria</span>
                    <span class="field-data"><?php echo htmlspecialchars($tipo); ?></span>
                </div>
                <div class="info-row">
                    
                    <?php if ($tipo === "Dependente"): ?>
                                <span class="field-label">Titular:</span>
                                <span class="field-data"><?php echo htmlspecialchars($titular); ?></span>
                    <?php else: ?>
                                <span class="field-label">Matrícula:</span>
                                <span class="field-data"><?php echo htmlspecialchars($matricula); ?></span>                        
                            <?php endif; ?>
                </div>
            </div>
            <div class="validity-text">Válido em todo território nacional</div>
        </div>
    </div>

    <button class="fullscreen-btn" id="fullscreenBtn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/>
        </svg>
    </button>

    <div class="overlay" id="overlay"></div>

    <script>
        const card = document.getElementById('card');
        const fullscreenBtn = document.getElementById('fullscreenBtn');
        const overlay = document.getElementById('overlay');
        let isFullscreen = false;

        fullscreenBtn.addEventListener('click', () => {
            isFullscreen = !isFullscreen;
            card.classList.toggle('fullscreen');
            overlay.classList.toggle('active');
            
            if (isFullscreen) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });

        overlay.addEventListener('click', () => {
            if (isFullscreen) {
                isFullscreen = false;
                card.classList.remove('fullscreen');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    </script>
</body>
</html>