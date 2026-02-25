<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

$conn = db_connect();
$csrf_token = csrf_token_generate();

$data = isset($_GET['data']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['data']) ? $_GET['data'] : date('Y-m-d');

// Agregado do dia
$stmt = $conn->prepare("
  SELECT 
    SUM(1 + av.numero_acompanhantes) AS total_pessoas,
    DATE_FORMAT(SUBTIME(MIN(av.hora_consulta), '02:00:00'), '%H:%i') AS saida_prevista
  FROM agenda_veiculo av
  WHERE av.status IN ('pendente','aprovada') AND av.data_viagem = ?
");
$stmt->bind_param('s',$data);
$stmt->execute();
$agg = $stmt->get_result()->fetch_assoc() ?: ['total_pessoas'=>0,'saida_prevista'=>null];

// Detalhes
$stmt2 = $conn->prepare("
  SELECT 
    av.id, av.socio_id,
    av.passageiro_tipo, av.dependente_id, av.telefone_contato,
    av.numero_acompanhantes, av.hora_consulta, av.destino,
    av.observacoes,
    av.status, av.motivo_cancelamento, av.diretor_id, av.created_at,
    s.nome AS socio_nome, s.matricula AS socio_matricula, s.cpf AS socio_cpf,
    d.nome AS dependente_nome, d.parentesco AS dependente_parentesco,
    u.username AS diretor_username
  FROM agenda_veiculo av
  LEFT JOIN socios s ON s.id = av.socio_id
  LEFT JOIN dependentes d ON d.id = av.dependente_id
  LEFT JOIN usuarios u ON u.id = av.diretor_id
  WHERE av.data_viagem = ?
  ORDER BY av.hora_consulta ASC, av.id ASC
");
$stmt2->bind_param('s',$data);
$stmt2->execute();
$rows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$map = [
  'pendente'  => ['label'=>'Pendente','cls'=>'status-pendente'],
  'aprovada'  => ['label'=>'Aprovada','cls'=>'status-aprovada'],
  'negada'    => ['label'=>'Negada','cls'=>'status-negada'],
  'cancelada' => ['label'=>'Cancelada','cls'=>'status-cancelada'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Admin Veículo — <?= htmlspecialchars(date('d/m/Y', strtotime($data))) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .status-badge { font-weight:600; }
    .status-pendente  { background:#fff3cd; color:#856404; }
    .status-aprovada  { background:#d4edda; color:#155724; }
    .status-negada    { background:#e2e3e5; color:#383d41; }
    .status-cancelada { background:#f8d7da; color:#721c24; }
    .table td, .table th { font-size:.92rem; vertical-align: middle; }
    .actions { display:flex; flex-wrap:wrap; gap:.35rem; justify-content:flex-end; }
    .small-muted { font-size:.85rem; color:#6c757d; }
  </style>
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Veículo — Dia <?= htmlspecialchars(date('d/m/Y', strtotime($data))) ?></h4>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="index.php?route=veiculo/admin_veiculo_lista_mes&ano=<?= (int)date('Y', strtotime($data)) ?>&mes=<?= (int)date('m', strtotime($data)) ?>">Voltar ao mês</a>
      <a class="btn btn-outline-secondary" href="index.php?route=veiculo/admin_veiculo">Voltar à lista</a>
    </div>
  </div>

  <div class="alert <?= ((int)($agg['total_pessoas']??0) >= 5) ? 'alert-warning' : 'alert-info' ?>">
    Total de pessoas: <strong><?= (int)($agg['total_pessoas'] ?? 0) ?></strong>
    <?php if (!empty($agg['saida_prevista'])): ?>
      • Saída prevista: <strong><?= htmlspecialchars($agg['saida_prevista']) ?></strong>
    <?php endif; ?>
  </div>

  <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead class="table-light">
        <tr>
          <th>Hora</th>
          <th>Sócio (titular)</th>
          <th>Passageiro</th>
          <th>Qtd</th>
          <th>Destino</th>
          <th>Telefone</th>
          <th>Obs.</th>
          <th>Status</th>
          <th class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="9" class="text-center text-muted">Sem reservas neste dia</td></tr>
        <?php else: foreach ($rows as $r): 
          $qtd = 1 + (int)$r['numero_acompanhantes'];
          $info = $map[$r['status']] ?? ['label'=>ucfirst($r['status']),'cls'=>'status-pendente'];
          $dir = $r['diretor_username'] ?? '';
          $mot = $r['motivo_cancelamento'] ?? '';
          $sub = '';
          if ($r['status']==='aprovada') {
            if ($dir) $sub = "<div class=\"small-muted\">por ".htmlspecialchars($dir)."</div>";
          } elseif ($r['status']==='negada' || $r['status']==='cancelada') {
            if ($dir || $mot) $sub = "<div class=\"small-muted\">por ".htmlspecialchars($dir).($mot ? " — Motivo: ".htmlspecialchars($mot):"")."</div>";
          }
          // Passageiro
          $passageiro = ($r['passageiro_tipo']==='dependente' && !empty($r['dependente_nome']))
            ? ('Dependente: '.htmlspecialchars($r['dependente_nome']).(!empty($r['dependente_parentesco'])?' ('.htmlspecialchars($r['dependente_parentesco']).')':''))
            : 'Sócio (titular)';
        ?>
        <tr data-id="<?= (int)$r['id'] ?>">
          <td><?= htmlspecialchars(substr($r['hora_consulta'] ?? '',0,5)) ?></td>
          <td><?= htmlspecialchars(($r['socio_nome'] ?? '').' ('.($r['socio_matricula'] ?? '').')') ?></td>
          <td><?= $passageiro ?></td>
          <td><?= $qtd ?></td>
          <td><?= htmlspecialchars($r['destino'] ?? '') ?></td>
          <td><?= htmlspecialchars($r['telefone_contato'] ?? '') ?></td>
          <td><?= nl2br(htmlspecialchars($r['observacoes'] ?? '')) ?></td>
          <td><span class="badge <?= htmlspecialchars($info['cls']) ?> status-badge"><?= htmlspecialchars($info['label']) ?></span><?= $sub ?></td>
          <td class="text-end">
            <div class="actions">
              <?php if ($r['status']==='pendente'): ?>
                <button class="btn btn-success btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'aprovada')">Aprovar</button>
                <button class="btn btn-secondary btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'negada')">Negar</button>
                <button class="btn btn-danger btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'cancelada')">Cancelar</button>
              <?php elseif ($r['status']==='aprovada'): ?>
                <button class="btn btn-danger btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'cancelada')">Cancelar</button>
              <?php elseif ($r['status']==='negada'): ?>
                <button class="btn btn-success btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'aprovada')">Aprovar</button>
                <button class="btn btn-danger btn-sm" onclick="alterarStatus(<?= (int)$r['id'] ?>,'cancelada')">Cancelar</button>
              <?php else: ?>
                <span class="text-muted">N/A</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const csrf = document.getElementById('csrf_token').value;
async function alterarStatus(id, novoStatus){
  let motivo = '';
  if ( novoStatus === 'negada' || novoStatus === 'cancelada') {
    motivo = prompt('Informe o motivo ('+novoStatus+'):');
    if (motivo === null) return;
    motivo = motivo.trim();
    if (motivo.length < 3) { alert('Motivo muito curto.'); return; }
  }
  if (!confirm('Confirmar alteração para "'+novoStatus+'"?')) return;

  const form = new FormData();
  form.append('id', id);
  form.append('status', novoStatus);
  form.append('csrf_token', csrf);
  if (motivo) form.append('motivo', motivo);

  const url = new URL('index.php', window.location.origin);
  url.searchParams.set('route','veiculo/alterar_status_veiculo');

  const r = await fetch(url, { method:'POST', body: form, credentials:'same-origin' });
  const j = await r.json();
  alert(j.message || (j.success?'OK':'Erro'));
  if (j.success) location.reload();
}
</script>
</body>
</html>
