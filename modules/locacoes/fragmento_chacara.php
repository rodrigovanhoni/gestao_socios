<?php
// modules/chacara/fragmento_chacara.php
// Retorna SOMENTE as células (.cal-cell) do mês para injetar em #ch-grid
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: text/html; charset=UTF-8');

// Entrada: ano, mes
$ano = isset($_GET['ano']) ? max(1970, (int)$_GET['ano']) : (int)date('Y');
$mes = isset($_GET['mes']) ? max(1, min(12, (int)$_GET['mes'])) : (int)date('n');

// Cálculo de posicionamento (domingo=0 .. sábado=6), compatível com o cabeçalho “Dom Seg Ter ...”
$primeiroSemana = (int)date('w', strtotime("$ano-$mes-01"));
$totalDias = (int)cal_days_in_month(CAL_GREGORIAN, $mes, $ano);

$ano_mes_atual = date('Y-m');
$ano_mes_exibido = sprintf('%04d-%02d', $ano, $mes);
$hojeStr = date('Y-m-d');

// 1) Placeholders antes do dia 1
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
?>
  <div class="cal-cell">
    <div class="cal-daynum"><?= $dia ?></div>
    <div class="cal-body">
      <?php if ($isPastDay): ?>
        <span class="cal-item text-muted"></span>
      <?php else: ?>
        <!-- Placeholder a ser preenchido por chLoadStatus(ano,mes) -->
        <span class="ch-info-<?= $dataStr ?>">
          <span class="badge text-bg-light">Carregando...</span>
        </span>

        <!-- Botão desktop (em mobile, CSS oculta e JS mostra ícone “+”) -->
        <button class="btn btn-sm btn-primary w-100 mt-1"
                type="button"
                data-ch-data="<?= $dataStr ?>"
                onclick="chAbrir('<?= $dataStr ?>')">Reservar</button>
      <?php endif; ?>
    </div>
  </div>
<?php endfor; ?>

<?php
// 3) Placeholders finais para completar múltiplo de 7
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
