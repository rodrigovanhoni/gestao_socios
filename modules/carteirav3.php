<?php
require_once '../includes/db.php';

// Verifica parâmetro ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID do sócio não informado.');
}

$id = intval($_GET['id']);

$conn = db_connect();

// Busca sócio
$stmt = $conn->prepare("SELECT * FROM socios WHERE id = ? AND status = 'ativo' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Sócio não encontrado ou inativo.');
}

$socio = $result->fetch_assoc();

// Foto (BLOB)
// Foto (caminho)
if (!empty($socio['foto'])) {
    // Garante que começa com 'images/' (ajuste se necessário)
    $foto_path = $socio['foto'];
    $foto_path = '../images/' . $foto_path;
    
} else {
    $foto_path = '../images/foto-socio.jpg'; // Caminho da foto padrão
}


$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carteirinha de Sócio - SINTRAPORT</title>
    <style>
        :root {
            --azul-principal: #1565c0;
            --azul-claro: #e3f2fd;
            --azul-gradiente: #bbdefb;
            --verde-suave: #e8f5e9;
            --borda: #07326e;
            --texto-sec: #444;
            --background: #f4f4f4;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--background);
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .fullscreen-btn {
            display: none;
            position: fixed;
            bottom: 16px;
            right: 16px;
            background: var(--azul-principal);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 54px;
            height: 54px;
            font-size: 2rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            cursor: pointer;
            z-index: 9999;
            transition: background 0.2s;
        }
        .fullscreen-btn:active {
            background: #003c8f;
        }
        @media (max-width: 600px) {
            .fullscreen-btn {
                display: block;
            }
        }
        .card {
            background: linear-gradient(to bottom, var(--azul-claro), var(--azul-gradiente));
            border: 2.5px solid var(--borda);
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.13);
            width: 400px;
            max-width: 97vw;
            aspect-ratio: 1.6 / 1;
            padding: 0;
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: 'PROIBIDA REPRODUÇÃO';
            font-size: 2rem;
            color: rgba(21, 101, 192, 0.09);
            position: absolute;
            top: 54%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-18deg);
            z-index: 0;
            white-space: nowrap;
            font-weight: 700;
            pointer-events: none;
            user-select: none;
        }
        .card-content {
            position: absolute;
            inset: 0;
            padding: 16px 18px 12px 18px;
            display: flex;
            flex-direction: column;
            z-index: 1;
        }
        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1.5px solid #c2c2c2;
            padding-bottom: 6px;
        }
        .card-header img {
            height: 55px;
            width: 55px;
            border-radius: 7px;
            object-fit: contain;
            background: #fff;
            border: 1.5px solid #d1d1d1;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .card-header-info {
            display: flex;
            flex-direction: column;
        }
        .card-title {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--azul-principal);
            letter-spacing: 0.02em;
        }
        .card-subtitle {
            font-size: 0.90rem;
            color: #222;
            font-weight: 500;
        }
        .card-main {
            flex: 1;
            display: flex;
            margin-top: 9px;
            gap: 14px;
            align-items: flex-start;
        }
        .card-photo {
            width: 66px;
            height: 88px;
            min-width: 66px;
            min-height: 88px;
            border-radius: 6px;
            overflow: hidden;
            border: 2px solid var(--borda);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            background: #eee;
        }
        .card-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .card-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .info-panel {
            background: var(--verde-suave);
            border: 1.2px solid var(--borda);
            border-radius: 6px;
            padding: 7px 10px 7px 12px;
            font-size: 0.98rem;
        }
        .info-panel p {
            margin: 6px 0;
            display: flex;
            flex-direction: row;
            gap: 8px;
            align-items: baseline;
        }
        .info-panel p.nome-campo {
            flex-direction: column;
            align-items: flex-start;
            gap: 1px;
            margin-bottom: 8px;
        }
        .field-label {
            font-size: 0.8rem;
            color: #333;
            min-width: 60px;
            font-weight: 500;
        }
        .field-data {
            font-size: 0.97rem;
            font-weight: 500;
            color: #222;
        }
        .info-panel .nome-destaque {
            font-size: 0.93rem;
            color: var(--azul-principal);
            font-weight: 700;
            line-height: 1.1;
            word-break: break-word;
            white-space: normal;
            margin-top: 1px;
            margin-bottom: 0;
        }
        .card-footer {
            width: 100%;
            text-align: right;
            font-size: 0.73rem;
            color: #666;
            margin-top: 3px;
            letter-spacing: 0.04em;
        }
        @media (max-width: 430px) {
            .card {
                width: 99vw;
                aspect-ratio: 1.6 / 1;
            }
            .card-header img {
                height: 40px;
                width: 40px;
            }
            .card-photo {
                width: 50px;
                height: 67px;
                min-width: 50px;
                min-height: 67px;
            }
            .info-panel {
                font-size: 0.90rem;
                padding: 5px 6px 6px 8px;
            }
            .info-panel .nome-destaque {
                font-size: 0.88rem;
            }
            .field-label {
                font-size: 0.76rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="fullscreen-btn" title="Tela cheia" onclick="toggleFullscreen()">
            &#x26F6;
        </button>
        <div class="card" id="carteirinha">
            <div class="card-content">
                <div class="card-header">
                    <img src="../images/logo.png" alt="Logo SINTRAPORT">
                    <div class="card-header-info">
                        <span class="card-title">SINTRAPORT</span>
                        <span class="card-subtitle">Carteira de Sócio</span>
                    </div>
                </div>
                <div class="card-main">
                    <div class="card-photo">
                        <img src="<?php echo htmlspecialchars($foto_path); ?>" alt="Foto do Sócio">
                    </div>
                    <div class="card-info">
                        <div class="info-panel">
                            <p class="nome-campo">
                                <span class="field-label">Nome:</span>
                                <span class="field-data nome-destaque"><?php echo htmlspecialchars($socio['nome']); ?></span>
                            </p>
                            <p>
                                <span class="field-label">CPF:</span>
                                <span class="field-data"><?php echo htmlspecialchars($socio['cpf']); ?></span>
                            </p>
                            <p>
                                <span class="field-label">Categoria:</span>
                                <span class="field-data">Titular</span>
                            </p>
                            <p>
                                <span class="field-label">Matrícula:</span>
                                <span class="field-data"><?php echo htmlspecialchars($socio['matricula']); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    Válido enquanto ativo no quadro social &bull; SINTRAPORT
                </div>
            </div>
        </div>
    </div>
    <script>
        // Botão de tela cheia (mobile)
        function toggleFullscreen() {
            var elem = document.getElementById("carteirinha");
            if (!document.fullscreenElement) {
                if (elem.requestFullscreen) {
                    elem.requestFullscreen();
                } else if (elem.webkitRequestFullscreen) { /* Safari */
                    elem.webkitRequestFullscreen();
                } else if (elem.msRequestFullscreen) { /* IE11 */
                    elem.msRequestFullscreen();
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }
            }
        }
    </script>
</body>
</html>