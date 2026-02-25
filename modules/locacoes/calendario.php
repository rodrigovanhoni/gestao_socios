<?php
require_once __DIR__ . '/../../includes/db.php';

require_once __DIR__ . '/../../includes/helpers.php';

$csrf_token = csrf_token_generate();

$conn = db_connect();

// Inicia a sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tipo_usuario = isset($_SESSION['tipo_usuario']) ? $_SESSION['tipo_usuario'] : 'externo';



// Obtém o ano e o mês atual
$ano = isset($_GET['ano']) ? intval($_GET['ano']) : date('Y');
$mes = isset($_GET['mes']) ? intval($_GET['mes']) : date('m');

// Nome dos meses para exibição
$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

// Busca as datas ocupadas no banco
// Busca as datas ocupadas no banco
$stmt = $conn->prepare("SELECT data_reserva, tipo_locatario, status FROM reservas_chacara WHERE YEAR(data_reserva) = ? AND MONTH(data_reserva) = ?");
$stmt->bind_param("ii", $ano, $mes); // Substitui os placeholders por valores
$stmt->execute();
$result = $stmt->get_result();
$reservas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Formata as datas ocupadas
$datas_ocupadas = [];
foreach ($reservas as $reserva) {
    $classe = 'bg-available';
    if (!empty($reserva['status'])) {
        if ($reserva['status'] === 'aprovada') {
            $classe = 'bg-unavailable'; // vermelho
        } elseif ($reserva['status'] === 'pendente') {
            $classe = 'bg-pending'; // amarelo
        } else {
            $classe = 'bg-available'; // cancelado ou outro => livre
        }
    }
    $datas_ocupadas[$reserva['data_reserva']] = $classe;
}

//print_r($datas_ocupadas);

// Função para calcular o primeiro dia da semana do mês
function diaInicialDoMes($ano, $mes) {
    return date('w', strtotime("$ano-$mes-01")); // 0 (domingo) a 6 (sábado)
}

// Dias no mês
$dias_no_mes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
$primeiro_dia_semana = diaInicialDoMes($ano, $mes);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário de Locações</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Estilo principal do calendário */
        .calendario { max-width: 900px; margin: 0 auto; }
        
        /* Cabeçalho do calendário */
        .calendario-header {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
            position: relative;
        }
        .calendario-header h2 {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0;
        }
        .calendario-header .btn-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            padding: 5px 10px;
            background-color: transparent;
            border: none;
            cursor: pointer;
        }
        .calendario-header .btn-prev {
            left: 0;
        }
        .calendario-header .btn-next {
            right: 0;
        }

        /* Grid do calendário */
        .calendario-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
        .dia {
            border: 1px solid #ddd;
            height: 80px;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            cursor: pointer;
            font-size: 14px;
        }
        .bg-available { background-color: #d4edda; } /* Verde claro para disponíveis */
        .bg-unavailable { background-color: #f8d7da; } /* Vermelho claro para ocupadas */
        .bg-warning { background-color: #e7b71aff; } /* Amarelo claro para terceiros */
        .bg-pending { background-color: #fff3cd; }
        .legend { display:flex; gap:12px; justify-content:center; margin:10px 0; }
        .legend span { display:inline-flex; align-items:center; gap:6px; }
        .legend i { width:14px; height:14px; display:inline-block; }

        /* Responsividade para telas pequenas */
        @media (max-width: 576px) {
            .calendario {
                max-width: 100%;
                padding: 0 10px;
            }
            .calendario-header h2 {
                font-size: 1.2rem;
            }
            .calendario-header .btn-nav {
                font-size: 1rem;
            }
            .calendario-grid {
                gap: 2px;
            }
            .dia {
                height: 40px; /* Torna os quadrados menores */
                font-size: 10px; /* Reduz o tamanho da fonte */
            }
            .dia small {
                display: none; /* Oculta o texto adicional */
            }
        }

        .bg-passed {
    background-color: #f0f0f0; /* Cinza claro */
    color: #6c757d; /* Texto cinza */
    pointer-events: none; /* Desativa cliques */
    opacity: 0.6; /* Indica indisponibilidade */
}

    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="legend">
            <span><i style="background:#d4edda"></i>Disponível</span>
            <span><i style="background:#fff3cd"></i>Pendente</span>
            <span><i style="background:#f8d7da"></i>Reservado</span>
            <span><i style="background:#f0f0f0"></i>Passado</span>
        </div>
        <div class="calendario">
            <!-- Cabeçalho -->
            <div class="calendario-header">
                <!-- Bloqueio de navegação para meses anteriores -->
                <button class="btn-nav btn-prev" 
                <?php 
                    $ano_mes_atual = date('Y-m'); // Ano e mês atual
                    $ano_mes_exibido = sprintf('%04d-%02d', $ano, $mes); // Ano e mês exibido no calendário
                    if ($ano_mes_exibido <= $ano_mes_atual) {
                        echo 'disabled'; // Desativa o botão se o mês exibido for anterior ou igual ao atual
                    }
                ?>
                onclick="window.location.href='?ano=<?= $ano ?>&mes=<?= $mes - 1 <= 0 ? 12 : $mes - 1 ?>&ano=<?= $mes - 1 <= 0 ? $ano - 1 : $ano ?>'"
            >
                &larr;
                </button>
                <h2><?= $meses[intval($mes)] ?> de <?= $ano ?></h2>
                <button class="btn-nav btn-next" 
        <?php 
            $ano_atual = date('Y'); // Ano atual
            $ano_limite = $ano_atual + 1; // Ano limite (atual + 1)
            if ($ano > $ano_limite || ($ano == $ano_limite && $mes >= 12)) {
                echo 'disabled'; // Desativa o botão se o mês exibido for dezembro do ano limite
            }
        ?>
        onclick="window.location.href='?ano=<?= $ano ?>&mes=<?= $mes + 1 > 12 ? 1 : $mes + 1 ?>&ano=<?= $mes + 1 > 12 ? $ano + 1 : $ano ?>'"
    >
        &rarr;
    </button>
            </div>

            <!-- Grid do calendário -->
            <div class="calendario-grid">
                <!-- Cabeçalho com os dias da semana -->
                <div class="text-center fw-bold">Dom</div>
                <div class="text-center fw-bold">Seg</div>
                <div class="text-center fw-bold">Ter</div>
                <div class="text-center fw-bold">Qua</div>
                <div class="text-center fw-bold">Qui</div>
                <div class="text-center fw-bold">Sex</div>
                <div class="text-center fw-bold">Sáb</div>

                <!-- Preenchimento dos dias do mês -->
                <?php
                    for ($i = 0; $i < $primeiro_dia_semana; $i++) {
                        echo '<div class="dia bg-light"></div>';
                    }

                    for ($dia = 1; $dia <= $dias_no_mes; $dia++) {
                        $data_atual = sprintf("%04d-%02d-%02d", $ano, $mes, $dia);
                        $hoje = date('Y-m-d'); // Data de hoje
                        $classe_dia = '';
                                
                        $title = ($data_atual < $hoje) ? 'Data passada' : (isset($datas_ocupadas[$data_atual]) ? (($datas_ocupadas[$data_atual]==='bg-pending')?'Pendente':'Reservado') : 'Disponível');
                        // Define a classe de acordo com a condição
                        if ($data_atual < $hoje) {
                            $classe_dia = 'bg-passed'; // Datas passadas
                        } elseif (isset($datas_ocupadas[$data_atual])) {
                            $classe_dia = $datas_ocupadas[$data_atual]; // Datas ocupadas
                        } else {
                            $classe_dia = 'bg-available'; // Datas disponíveis
                        }

                        // Desativa o clique para datas passadas
                        $atributo_click = ($data_atual >= $hoje && !isset($datas_ocupadas[$data_atual])) ? "data-bs-toggle='modal' data-bs-target='#formModal' data-data='$data_atual'" : '';

                        // Renderiza o dia
                        echo "<div class='dia $classe_dia' title='".$title."' $atributo_click>
                            <span>$dia</span>
                            <small class='text-muted'>" . ($data_atual < $hoje ? 'Passado' : (isset($datas_ocupadas[$data_atual]) ? 'Ocupado' : 'Disponível')) . "</small>
                        </div>";
                    }
                    ?>
            </div>
        </div>
    </div>

<!-- Modal chacara-->
<div class="modal fade" id="chModal" tabindex="-1" aria-labelledby="chModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="chForm" class="modal-content" autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title" id="chModalLabel">Reservar Chácara</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body">
        <!-- Data da reserva (exibição e hidden) -->
        <div class="mb-3">
          <label class="form-label">Data</label>
          <input type="text" class="form-control" id="ch_data_visu" disabled>
          <input type="hidden" name="data_reserva">
        </div>

        <!-- Tipo de locatário (alinha com enum: socio, parente, externo) -->
        <div class="mb-3">
          <label class="form-label">Quem vai?</label>
          <select name="tipo_locatario" class="form-select" required>
            <option value="socio">Sócio (titular)</option>
            <option value="dependente">Dependente (homologado)</option>
            <option value="parente">Parente/Convidado</option>
          </select>
        </div>

        <!-- Dependente (visível quando tipo_locatario=dependente) -->
        <div class="mb-3 d-none">
          <label class="form-label">Selecione o dependente</label>
          <select name="dependente_id" class="form-select">
            <!-- Popular no server (lista homologados) ou via JS -->
            <?php if (!empty($dependentes)): foreach ($dependentes as $dep):
              if (($dep['status'] ?? '') !== 'homologado') continue; ?>
              <option value="<?= (int)$dep['id'] ?>"><?= htmlspecialchars($dep['nome'] ?? '') ?></option>
            <?php endforeach; endif; ?>
          </select>
        </div>

        <!-- Parente/Externo: nome do locatário -->
        <div class="mb-3 d-none">
          <label class="form-label">Nome do parente/convidado</label>
          <input type="text" name="nome_parente" class="form-control" maxlength="255" placeholder="Nome do locatário">
        </div>

        <!-- Contato (telefone) -->
        <div class="mb-3">
          <label class="form-label">Telefone de contato</label>
          <input type="text" name="contato" class="form-control" maxlength="50" placeholder="(99) 99999-9999" required>
        </div>

        <!-- Tipo de reserva (enum) -->
        <div class="mb-3">
          <label class="form-label">Tipo de reserva</label>
          <select name="tipo_reserva" class="form-select">
            <option value="padrao">Padrão</option>
            <option value="Casamento">Casamento</option>
            <option value="Casamento Filho(a)">Casamento Filho(a)</option>
            <option value="Casamento Neto(a)">Casamento Neto(a)</option>
            <option value="Aniversário Sócio(a)">Aniversário Sócio(a)</option>
            <option value="Aniversário Cônjuge">Aniversário Cônjuge</option>
            <option value="Aniversário Filho(a)">Aniversário Filho(a)</option>
            <option value="Aniversário Neto(a)">Aniversário Neto(a)</option>
            <option value="Festa de Empresa">Festa de Empresa</option>
            <option value="Festa do Sindicato">Festa do Sindicato</option>
            <option value="Festa de Parente">Festa de Parente</option>
            <option value="Outros (especificar)">Outros (especificar)</option>
          </select>
        </div>

        <!-- Responsável (nome exibido no contrato/agenda) -->
        <div class="mb-3">
          <label class="form-label">Responsável pela reserva</label>
          <input type="text" name="responsavel_reserva" class="form-control" maxlength="255" value="<?= htmlspecialchars($socio['nome'] ?? '') ?>">
        </div>

        <!-- Observações -->
        <div class="mb-3">
          <label class="form-label">Observações</label>
          <textarea name="observacoes" class="form-control" rows="3" placeholder="Observações úteis (horário, convidados, etc.)"></textarea>
        </div>

        <!-- Valores (opcionais; backend pode calcular por tipo e retornar no JSON) -->
        <div class="row g-2">
          <div class="col-4">
            <label class="form-label">Valor total</label>
            <input type="number" step="0.01" name="valor_total" class="form-control" placeholder="0,00">
          </div>
          <div class="col-4">
            <label class="form-label">Valor pago</label>
            <input type="number" step="0.01" name="valor_pago" class="form-control" placeholder="0,00">
          </div>
          <div class="col-4">
            <label class="form-label">A pagar</label>
            <input type="number" step="0.01" name="valor_a_pagar



<!-- Modal Veiculo-->
<div class="modal fade" id="formModal" tabindex="-1" aria-labelledby="formModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="form-reserva" onsubmit="salvarReserva(event)">
        <div class="modal-header">
          <h5 class="modal-title" id="formModalLabel">Nova Reserva</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-bold">Data Escolhida</label>
            <p id="data-escolhida" class="text-primary"></p>
          </div>

          <input type="hidden" id="data_reserva" name="data_reserva">
          <input type="hidden" name="csrf_token" value="<?= sanitize_output($csrf_token) ?>">
          <input type="hidden" id="socio_id" name="socio_id" value="">

          <div class="mb-3">
            <label for="nome" class="form-label">Nome do Locatário</label>
            <input type="text" class="form-control" id="nome" name="nome" required>
          </div>

          <?php if ($tipo_usuario === 'diretor'): ?>
            <div class="mb-3">
              <label for="tipo_locatario" class="form-label">Tipo de Locatário</label>
              <select class="form-control" id="tipo_locatario" name="tipo_locatario" required>
                <option value="" disabled selected>Selecione</option>
                <option value="socio">Sócio</option>
                <option value="parente">Parente</option>
                <option value="externo">Externo</option>
              </select>
            </div>
            <div id="campo_socio" class="mb-3 d-none">
              <label for="socio" class="form-label">Sócio</label>
              <input type="text" id="socio" name="socio" class="form-control" placeholder="Digite o nome do sócio..." autocomplete="off">
              <div id="sugestoes" class="list-group position-absolute w-100"></div>
            </div>
          <?php elseif ($tipo_usuario === 'socio'): ?>
            <div class="mb-3">
              <label for="tipo_locatario" class="form-label">Reserva para:</label>
              <select class="form-control" id="tipo_locatario" name="tipo_locatario" required>
                <option value="proprio">Para mim</option>
                <option value="parente">Parente</option>
              </select>
            </div>
          <?php else: ?>
            <div class="mb-3">
                <input type="hidden" id="tipo_locatario" name="tipo_locatario" value="externo">

              <label for="email" class="form-label">E-mail</label>
              <input type="email" class="form-control" id="email" name="email" required>
              <input type="hidden" id="tipo_locatario" name="tipo_locatario" value="externo">
            </div>
            <div class="mb-3">
              <label for="telefone" class="form-label">Telefone</label>
              <input type="text" class="form-control" id="telefone" name="telefone" required>
            </div>
          <?php endif; ?>

          <!-- Verificação de sócio por matrícula/CPF (reutiliza seu envio de e-mail) -->
          <div class="mb-3">
            <label class="form-label">Matrícula ou CPF (sócio)</label>
            <div class="input-group">
              <input type="text" class="form-control" id="ident_socio" placeholder="Se for sócio, informe matrícula ou CPF">
              <button type="button" class="btn btn-outline-primary" id="btn-enviar-codigo">Enviar código</button>
            </div>
            <div class="mt-2 d-none" id="bloco-codigo">
              <label class="form-label">Código recebido</label>
              <div class="input-group">
                <input type="text" class="form-control" id="codigo_socio" placeholder="6 dígitos">
                <button type="button" class="btn btn-outline-success" id="btn-validar-codigo">Validar</button>
              </div>
              <small class="text-muted">O código expira em 10 minutos.</small>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Salvar</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function goMonth(y,m){
  const url = new URL(window.location.href);
  url.searchParams.set('ano', y);
  url.searchParams.set('mes', m);
  window.location.href = url.toString();
}

function paraBR(iso) {
  // espera "YYYY-MM-DD"
  if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
  const [y, m, d] = iso.split('-');
  return `${d}/${m}/${y}`;
}

const formModal = document.getElementById('formModal');
formModal.addEventListener('show.bs.modal', function (event) {
  const button = event.relatedTarget;
  const data = button.getAttribute('data-data');
  document.getElementById('data_reserva').value = data;
  document.getElementById('data-escolhida').textContent = paraBR(data);
});

// Salvar reserva
async function salvarReserva(e){
  e.preventDefault();
  const formData = new FormData(document.getElementById('form-reserva'));
  const r = await fetch('/gestao_socios/modules/locacoes/salvar_reserva.php', { method:'POST', body: formData });
  const j = await r.json();
  alert(j.message || j.msg || 'OK');
  if (j.success) location.reload();
}

// Mostrar/ocultar campo sócio para diretor
const tipoSel = document.getElementById('tipo_locatario');
if (tipoSel) {
  tipoSel.addEventListener('change', function(){
    const campo = document.getElementById('campo_socio');
    if (this.value==='socio' || this.value==='parente') campo.classList.remove('d-none');
    else { campo.classList.add('d-none'); document.getElementById('socio').value=''; document.getElementById('socio_id').value=''; }
  });
}

// Autocomplete de sócio (diretor)
const socioInput = document.getElementById('socio');
if (socioInput){
  socioInput.addEventListener('input', function(){
    const query = this.value.trim();
    const sugestoes = document.getElementById('sugestoes');
    if (query.length >= 2) {
      fetch('/gestao_socios/modules/locacoes/buscar_socios.php?query='+encodeURIComponent(query))
        .then(r=>r.json())
        .then(data=>{
          sugestoes.innerHTML='';
          data.forEach(s=>{
            const item = document.createElement('div');
            item.classList.add('list-group-item','list-group-item-action');
            item.textContent = s.nome + ' ('+s.matricula+')';
            item.addEventListener('click', ()=>{
              document.getElementById('socio').value = s.nome;
              document.getElementById('socio_id').value = s.id;
              sugestoes.innerHTML='';
            });
            sugestoes.appendChild(item);
          });
        });
    } else { sugestoes.innerHTML=''; }
  });
}

// Envio/validação de código usando seus endpoints
document.getElementById('btn-enviar-codigo').addEventListener('click', async ()=>{
  const ident = document.getElementById('ident_socio').value.trim();
  if (!ident) { alert('Informe matrícula ou CPF'); return; }
  const form = new FormData();
  form.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
  // manter chave como 'matricula' para compatibilidade; servidor também aceita CPF
  form.append('matricula', ident);
  const r = await fetch('/gestao_socios/modules/locacoes/enviar_codigo.php', { method: 'POST', body: form, credentials: 'same-origin' });
  const j = await r.json();
  alert(j.msg || 'OK');
  if (j.ok) document.getElementById('bloco-codigo').classList.remove('d-none');
});

document.getElementById('btn-validar-codigo').addEventListener('click', async ()=>{
  const ident = document.getElementById('ident_socio').value.trim();
  const codigo = document.getElementById('codigo_socio').value.trim();
  if (!/^\d{6}$/.test(codigo)) { alert('Código inválido'); return; }
  const form = new FormData();
  form.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
  form.append('matricula', ident);
  form.append('codigo', codigo);
  const r = await fetch('/gestao_socios/modules/locacoes/verificar_codigo.php', { method: 'POST', body: form, credentials: 'same-origin' });
  const j = await r.json();
  alert(j.msg || 'OK');
  if (j.ok) {
    const ident = document.getElementById('ident_socio');
    if (ident) ident.setAttribute('readonly','readonly');
    const tipoHidden = document.getElementById('tipo_locatario');
    if (tipoHidden) tipoHidden.value = 'socio';

  }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>