<?php
// modules/veiculo/fragmento_calendario.php
// Espera receber via GET: ano, mes
declare(strict_types=1);

// Segurança básica
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../../includes/helpers.php';

$ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('n');

// Cálculos de calendário
$primeiroSemana = (int)date('w', strtotime("$ano-$mes-01")); // 0=Dom .. 6=Sáb
$totalDias = (int)cal_days_in_month(CAL_GREGORIAN, $mes, $ano);

$ano_mes_atual = date('Y-m');
$ano_mes_exibido = sprintf('%04d-%02d', $ano, $mes);
$hojeStr = date('Y-m-d');

// IMPORTANTE: Este fragmento deve renderizar APENAS as células (.cal-cell) dentro do #cal-grid.
// O form_edicao_socio.php já contém #cal-panel, #cal-head, #cal-weekdays e o wrapper #cal-grid.
// Aqui retornamos o conteúdo para injetar em #cal-grid via JS.
?>

<?php
// 1) Placeholders antes do dia 1 (para alinhar o primeiro dia na coluna correta)
for ($i = 0; $i < $primeiroSemana; $i++): ?>
  <div class="cal-cell is-empty">
    <div class="cal-daynum"></div>
    <div class="cal-body"></div>
  </div>
<?php endfor; ?>

<?php
// 2) Dias do mês
for ($dia = 1; $dia <= $totalDias; $dia++):
  $dataStr = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
  $isPastDay = ($ano_mes_exibido === $ano_mes_atual) && ($dataStr < $hojeStr);
  $dow = (int)date('w', strtotime($dataStr)); // 0=Dom,6=Sáb
  $isWeekend = ($dow === 0 || $dow === 6);
  $isHoliday = in_array($dataStr, $feriados, true);
?>
  <div class="cal-cell">
    <div class="cal-daynum"><?= $dia ?></div>
    <div class="cal-body">
      <?php if ($isPastDay || $isWeekend || $isHoliday): ?>
                      <span class="cal-item text-muted"></span>
      <?php else: ?>
        <!-- Placeholder para preenchimento via veicLoadAgregado -->
        <span class="info-<?= $dataStr ?>">
          <span class="badge text-bg-light">Carregando...</span>
        </span>
          <!-- Botão “Solicitar” (desktop). Em mobile o CSS o oculta e o JS insere o ícone “+” -->
          <button class="btn btn-sm btn-primary w-100 mt-1"
                type="button"
                data-veic-data="<?= $dataStr ?>"
                onclick="veicAbrir('<?= $dataStr ?>')">Solicitar</button>
        <?php endif; ?>
    </div>
  </div>
<?php endfor; ?>

<?php
// 3) Placeholders finais para completar múltiplo de 7 (fecha a grade)
$cellsEmissao = $primeiroSemana + $totalDias;
$resto = $cellsEmissao % 7;
if ($resto !== 0) {
  for ($i = 0; $i < (7 - $resto); $i++): ?>
    <div class="cal-cell is-empty">
      <div class="cal-daynum"></div>
      <div class="cal-body"></div>
    </div>
<?php
  endfor;
}
?>
