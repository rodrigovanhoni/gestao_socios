<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Carteirinha - SINTRAPORT</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
        }
        .container-principal {
            max-width: 600px;
            width: 100%;
        }
        .form-container {
            background-color: #fff;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        #resultado-carteirinha {
            display: none;
        }
        /* Div para mensagens de erro dentro do formulário */
        #mensagem-erro-consulta {
            margin-top: 1rem;
            display: none; /* Começa escondido */
        }
        .btn-voltar-carteirinha {
            background: none;
            border: none;
            color: #fff;
            font-size: 1.8em;
            padding: 0;
            margin: 0;
            line-height: 1;
            cursor: pointer;
            opacity: 0.9;
            transition: opacity 0.2s;
        }
        .btn-voltar-carteirinha:hover {
            opacity: 1;
        }
    </style>
</head>
<body>

<div class="container-principal">
        <?php
// modules/carteirinha/confirmar.php
if (session_status()===PHP_SESSION_NONE) session_start();
$msg = $_SESSION['erro_confirmar'] ?? null;        
echo $msg;
?>
    <!-- 1. FORMULÁRIO DE CONSULTA (Agora com um container para erros) -->
    <div id="formulario-consulta">
        <div class="form-container">
            <div class="text-center mb-4">
                <img src="../images/logo2.png" alt="Logo SINTRAPORT" style="width: 80px; height: 80px;">
                <h3 class="mt-3">Consulta de Carteirinha</h3>
                <p class="text-muted">Digite o seu CPF para visualizar sua carteirinha.</p>
            </div>
            
            <form id="consulta-form">
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF</label>
                    <input type="tel" class="form-control form-control-lg" id="cpf" name="cpf" placeholder="000.000.000-00" required>
                </div>
                <!-- retirado
                <div class="mb-3">
                    <label class="form-label">Receber código via</label>
                    <select class="form-select" id="via" name="via">
                    <option value="auto">Automático (SMS se tiver, senão e-mail)</option>
                    <option value="sms">SMS</option>
                    <option value="email">E-mail</option>
                    </select>
                </div> -->
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg" id="btn-consultar">
                        <i class="bi bi-search me-2"></i>Consultar
                    </button>
                </div>
            </form>

            <!-- NOVO: Div para exibir erros sem substituir o formulário -->
            <div id="mensagem-erro-consulta"></div>
        </div>
    </div>

    <!-- 2. ÁREA DE RESULTADO (Apenas para a carteirinha de sucesso) -->
    <div id="resultado-carteirinha">
        <!-- O conteúdo de ajax_carteirinha.php será inserido aqui -->
    </div>

</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- jQuery Mask Plugin -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>

<script>
$(document).ready(function() {

    // --- NOVO: ler parâmetros da URL e preencher CPF / auto-submit ---
    function getParam(name) {
        const url = new URL(window.location.href);
        return url.searchParams.get(name); // retorna null se não existir[web:28][web:34]
    }

    (function preencheComParametros() {
        const cpfParam = getParam('cpf');
        const codigoParam = getParam('codigo'); // você pode usar depois, por ex. em gerar_token.php

        if (cpfParam) {
            // normaliza CPF (só números) e aplica máscara no campo
            const cpfNumeros = cpfParam.replace(/\D+/g, '');
            if (cpfNumeros.length === 11) {
                // deixa o jQuery Mask aplicar
                $('#cpf').val(cpfNumeros).trigger('input');
            } else {
                $('#cpf').val(cpfParam);
            }
        }

        // Se quiser já disparar o fluxo automaticamente quando vier cpf + codigo
        if (cpfParam && codigoParam) {
            // Aqui só preenche e espera o usuário clicar.
            // Se quiser auto-enviar, descomente a linha abaixo:
            // $('#consulta-form').trigger('submit');
        }
    })();
    // --- FIM DO BLOCO NOVO ---


    $('#cpf').mask('000.000.000-00');

    function gerenciarVisibilidadeBotoes() {
        const btnFullscreen = $('#btn-fullscreen-carteirinha');
        const alertOrientacao = $('#alert-orientacao-carteirinha');

        if (!btnFullscreen.length) {
            if (alertOrientacao.length) alertOrientacao.hide();
            return;
        }

        const isMobile = window.matchMedia("only screen and (max-width: 768px)").matches;
        const isLandscape = window.matchMedia("(orientation: landscape)").matches;

        if (isLandscape) {
            btnFullscreen.show();
        } else {
            btnFullscreen.hide();
        }

        if (isMobile && !isLandscape) {
            alertOrientacao.show();
        } else {
            alertOrientacao.hide();
        }
    }

    // --- SUBMISSÃO DO FORMULÁRIO COM LÓGICA DE ERRO/SUCESSO ---
   $('#consulta-form').on('submit', function(e) {
  e.preventDefault();

  const cpf = $('#cpf').val();
  const via = $('#via').val() || 'auto';
  if (!cpf) { alert('Por favor, digite um CPF.'); return; }

  const submitButton = $('#btn-consultar');
  const originalButtonHtml = submitButton.html();

  $.ajax({
    url: 'gerar_token.php',
    type: 'POST',
    data: { cpf: cpf, via: via },
    beforeSend: function() {
      submitButton.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enviando código...');
      $('#mensagem-erro-consulta').hide().html('');
    },
    success: function(html) {
      // Se o script redirecionar, o browser vai navegar; 
      // Se ele retornar um HTML de erro, caímos aqui e mostramos
      if (/<html|<div|<p|<h[1-6]/i.test(html) && !/confirmar/i.test(html)) {
        // resposta de erro formatada   
        $('#mensagem-erro-consulta').html(html).show();
      } else {
        // Se optar por retornar JSON com {ok:true, redirect:"..."}:
        try {
          const resp = JSON.parse(html);
          if (resp.ok && resp.redirect) {
            window.location.href = resp.redirect;
            return;
          }
        } catch(_) {}
        // fallback: força ir à página de confirmar
        window.location.href = 'confirmar.php';
      }
    },
    complete: function() {
      submitButton.prop('disabled', false).html(originalButtonHtml);
    }
  });
});


    // --- LISTENER DE CLIQUE GLOBAL (DELEGADO) ---
    $(document).on('click', function(e) {
        
        const voltarBtn = $(e.target).closest('.btn-voltar-carteirinha');
        if (voltarBtn.length) {
            $('#resultado-carteirinha').hide().html('');
            $('#formulario-consulta').show();
            $('#cpf').val('').focus(); // Limpa e foca no campo CPF
            $('#mensagem-erro-consulta').hide().html(''); // Também limpa qualquer erro antigo
        }

        const fullscreenBtn = $(e.target).closest('#btn-fullscreen-carteirinha');
        if (fullscreenBtn.length) {
            const elem = document.documentElement;
            if (!document.fullscreenElement) {
                if (elem.requestFullscreen) {
                    elem.requestFullscreen().catch(err => {
                        console.error(`Erro ao tentar entrar em tela cheia: ${err.message} (${err.name})`);
                    });
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
    });

    $(window).on('resize orientationchange', gerenciarVisibilidadeBotoes);
});
</script>

</body>
</html>