<?php
// Incluir o cabeçalho
require_once 'includes/header.php';

require_once 'includes/db.php';

$conn = db_connect();

// Consultar dependentes pendentes
$sql = "
    SELECT d.*, 
       p.nome AS parentesco_nome, 
       s.nome AS socio_nome, 
       s.matricula AS socio_matricula 
FROM dependentes d
LEFT JOIN parentescos p ON d.parentesco = p.id
JOIN socios s ON d.socio_id = s.id
WHERE d.status = 'pendente'
ORDER BY d.nome
";
$result = $conn->query($sql);
?>
<!-- Div para exibir mensagens -->
<div id="resultado-ajax" class="mt-4"></div>
<div class="mb-3">
    <input type="text" id="busca-dependentes" class="form-control" placeholder="Digite para buscar dependentes...">
</div>
    <table class="table table-bordered table-hover mt-4" id="dependentes-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Data de Nascimento</th>
                <th>Documento</th>
                <th>Parentesco</th>
                <th>Foto</th>
                <th>Documentos</th>
                <th>Associado</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody id="dependentes-tbody">
            <?php while ($dependente = $result->fetch_assoc()): ?>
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
                <?php
                    $docsDir = "images/dependentes/docs/" . intval($dependente['id']);
                    $temDocs = false;
                    if (is_dir($docsDir)) {
                        foreach (scandir($docsDir) as $f) {
                            if ($f !== '.' && $f !== '..') { $temDocs = true; break; }
                        }
                    }
                    ?>
                 <td>
                    <?php if ($temDocs): ?>
                        <button class="btn btn-outline-primary btn-sm btn-docs" data-id="<?= $dependente['id'] ?>">
                        Ver
                        </button>
                    <?php else: ?>
                        <span class="text-muted">Sem documento</span>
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
            <?php endwhile; ?>
        </tbody>
    </table>


</div>

<div class="modal fade" id="modalDocsDep" tabindex="-1" aria-labelledby="modalDocsDepLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalDocsDepLabel">Documentos do dependente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div id="docsDepList" class="row g-3"></div>
      </div>
    </div>
  </div>
</div>


<!-- Modal para motivo de rejeição -->
<div class="modal fade" id="modalRejeicao" tabindex="-1" aria-labelledby="modalRejeicaoLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="modalRejeicaoLabel">Motivo da Rejeição</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <form id="formRejeicao">
          <input type="hidden" id="dependenteIdRejeicao">
          <div class="mb-3">
            <label for="motivoRejeicao" class="form-label">Explique o motivo da rejeição:</label>
            <textarea id="motivoRejeicao" class="form-control" rows="4" required></textarea>
          </div>
          <button type="submit" class="btn btn-danger">Confirmar Rejeição</button>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>

// Abrir modal e carregar documentos
$('#dependentes-tbody').on('click', '.btn-docs', function () {
  const depId = $(this).data('id');
  const listEl = $('#docsDepList');
  listEl.html('<div class="text-muted">Carregando...</div>');
  $.getJSON('modules/listar_docs_dependente.php', { dependente_id: depId })
    .done(function (j) {
      if (!j.success) {
        listEl.html('<div class="text-danger">Erro: '+(j.message||'Falha ao listar documentos')+'</div>');
        return;
      }
      if (!j.docs || !j.docs.length) {
        listEl.html('<div class="text-muted">Nenhum documento anexado.</div>');
        return;
      }
      const rows = [];
      j.docs.forEach(function (d) {
        if (d.preview) {
          rows.push(
            '<div class="col-md-6">'+
              '<div class="border rounded p-2">'+
                '<div class="small text-muted mb-1">'+escapeHtml(d.nome)+'</div>'+
                '<img src="'+d.preview+'" class="img-fluid rounded border" alt="Documento">'+
                '<div class="mt-2">'+
                  '<a href="'+d.url+'" target="_blank" class="btn btn-sm btn-outline-primary">Abrir</a>'+
                '</div>'+
              '</div>'+
            '</div>'
          );
        } else {
          rows.push(
            '<div class="col-md-6">'+
              '<div class="border rounded p-2">'+
                '<div class="small text-muted mb-1">'+escapeHtml(d.nome)+'</div>'+
                '<div class="mb-2">Arquivo '+(d.ext ? d.ext.toUpperCase() : '')+'</div>'+
                '<a href="'+d.url+'" target="_blank" class="btn btn-sm btn-outline-primary">Abrir</a>'+
              '</div>'+
            '</div>'
          );
        }
      });
      listEl.html(rows.join(''));
    })
    .fail(function () {
      listEl.html('<div class="text-danger">Falha ao carregar documentos.</div>');
    });
  const m = new bootstrap.Modal(document.getElementById('modalDocsDep'));
  m.show();
});

// Helper simples para escapar
function escapeHtml(s) {
  return String(s||'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}


$(document).ready(function () {
    // Buscar dependentes via AJAX
    $('#busca-dependentes').on('input', function () {
        const termo = $(this).val();

        $.ajax({
            url: 'modules/buscar_dependentes.php',
            type: 'GET',
            data: { busca: termo },
            beforeSend: function () {
                $('#dependentes-tbody').html('<tr><td colspan="7" class="text-center">Buscando...</td></tr>');
            },
            success: function (response) {
                $('#dependentes-tbody').html(response);
            },
            error: function () {
                $('#dependentes-tbody').html('<tr><td colspan="7" class="text-center text-danger">Erro ao buscar dependentes.</td></tr>');
            }
        });
    });

    // Delegar evento para o botão "Homologar"
    $('#dependentes-tbody').on('click', '.btn-homologar', function () {
        const dependenteId = $(this).data('id');
        const acao = $(this).data('acao');
        const linha = $(`#dependente-${dependenteId}`);

        // Enviar requisição AJAX
        $.ajax({
            url: 'modules/homologar_dependente.php',
            type: 'POST',
            data: { dependente_id: dependenteId, acao: acao },
            beforeSend: function () {
                $('#resultado-ajax').html('<div class="alert alert-info">Processando...</div>');
            },
            success: function (response) {
                if (response.success) {
                    // Atualizar a DIV de mensagens
                    $('#resultado-ajax').html(`<div class="alert alert-success">${response.message}</div>`);
                    // Remover a linha do dependente
                    linha.fadeOut(300, function () {
                        $(this).remove();
                    });
                } else {
                    $('#resultado-ajax').html(`<div class="alert alert-danger">${response.message}</div>`);
                }
            },
            error: function () {
                $('#resultado-ajax').html('<div class="alert alert-danger">Erro ao processar a ação. Tente novamente.</div>');
            }
        });
    });

    // Delegar evento para o botão "Rejeitar"
    $('#dependentes-tbody').on('click', '.btn-rejeitar', function () {
        const dependenteId = $(this).data('id');
        $('#dependenteIdRejeicao').val(dependenteId);
        $('#modalRejeicao').modal('show');
    });

    // Enviar motivo de rejeição via AJAX
    $('#formRejeicao').submit(function (e) {
        e.preventDefault();

        const dependenteId = $('#dependenteIdRejeicao').val();
        const motivo = $('#motivoRejeicao').val();

        $.ajax({
            url: 'modules/homologar_dependente.php',
            type: 'POST',
            data: { dependente_id: dependenteId, acao: 'rejeitar', motivo: motivo },
            beforeSend: function () {
                $('#resultado-ajax').html('<div class="alert alert-info">Processando...</div>');
            },
            success: function (response) {
                if (response.success) {
                    $('#resultado-ajax').html(`<div class="alert alert-success">${response.message}</div>`);
                    $(`#dependente-${dependenteId}`).fadeOut(300, function () {
                        $(this).remove();
                    });
                    // Fechar o modal corretamente
                    $('#modalRejeicao').modal('hide'); // Fecha o modal
                    $('.modal-backdrop').remove(); // Remove o backdrop
                    $('body').removeClass('modal-open'); // Remove a classe que impede o scroll
                    $('body').css('overflow', 'auto'); // Restaura o scroll na página
                } else {
                    $('#resultado-ajax').html(`<div class="alert alert-danger">${response.message}</div>`);
                }
            },
            error: function () {
                $('#resultado-ajax').html('<div class="alert alert-danger">Erro ao processar a ação. Tente novamente.</div>');
            }
        });
    });
});

</script>

<?php
// Incluir o rodapé
require_once 'includes/footer.php';
?>