<?php

require_once 'includes/header.php';


?>



    <div class="container mt-5">
        <h1 class="h3 mb-4">Adicionar Novo Sócio</h1>

        <form id="form-socio" action="modules/process_add_socio.php" class="p-4 border rounded bg-light" enctype="multipart/form-data" novalidate>
            <!-- Abas -->
             <!-- Área para mensagens -->
            <div id="form-message" class="alert d-none"></div>
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="socio-tab" data-bs-toggle="tab" data-bs-target="#socio" type="button" role="tab">Dados do Sócio</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="endereco-tab" data-bs-toggle="tab" data-bs-target="#endereco" type="button" role="tab">Endereço</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="telefone-tab" data-bs-toggle="tab" data-bs-target="#telefone" type="button" role="tab">Telefones</button>
                </li>
            </ul>
            <div class="tab-content mt-4" id="myTabContent">
                <!-- Tab Dados do Sócio -->
                <div class="tab-pane fade show active" id="socio" role="tabpanel">
                    <div class="mb-3">
                        <label for="matricula" class="form-label">Matrícula</label>
                        <input type="text" id="matricula" name="matricula" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" id="nome" name="nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="cpf" class="form-label">CPF</label>
                        <input type="text" id="cpf" name="cpf" class="form-control" maxlength="14" 
                        pattern="\d{3}\.\d{3}\.\d{3}-\d{2}"
                        placeholder="000.000.000-00"
                        required>
                        <div class="invalid-feedback">CPF inválido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" id="aposentado" name="aposentado" class="form-check-input">
                        <label for="aposentado" class="form-check-label">Aposentado</label>
                    </div>
                    <div class="mb-3" id="data-aposentadoria-group" style="display: none;">
                        <label for="data_aposentadoria" class="form-label">Data de Aposentadoria</label>
                        <input type="date" id="data_aposentadoria" name="data_aposentadoria" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="email_pessoal" class="form-label">E-mail Pessoal</label>
                        <input type="email" id="email_pessoal" name="email_pessoal" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="email_empresarial" class="form-label">E-mail Empresarial</label>
                        <input type="email" id="email_empresarial" name="email_empresarial" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="cargo_id" class="form-label">Cargo</label>
                        <select id="cargo_id" name="cargo_id" class="form-select">
                            <option value="">Selecione um cargo</option>
                            <?php
                            require_once 'includes/db.php';
                            $conn = db_connect();
                            $cargos = $conn->query("SELECT id, nome FROM cargos ORDER BY nome");
                            while ($cargo = $cargos->fetch_assoc()):
                            ?>
                                <option value="<?php echo $cargo['id']; ?>"><?php echo $cargo['nome']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="data_associacao" class="form-label">Data de Associação</label>
                        <input type="date" id="data_associacao" name="data_associacao" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status_id" class="form-select" required>
                            <option value="">Selecione o status</option>
                            <?php
                            // Consulta os status disponíveis no banco
                            $status_result = $conn->query("SELECT id, nome FROM status ORDER BY nome ASC");
                            while ($status = $status_result->fetch_assoc()):
                            ?>
                                <option value="<?php echo $status['id']; ?>"><?php echo $status['nome']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="foto" class="form-label">Foto</label>
                        <div class="input-group">
                            <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                            <button class="btn btn-outline-secondary" type="button" onclick="limparFoto()">Limpar</button>
                        </div>
                        <div id="previewFoto" class="mt-2" style="display:none;">
                            <img id="fotoPreview" src="" alt="Preview" style="max-width: 200px; max-height: 200px;">
                        </div>
                        <div class="error-feedback" id="foto-error"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="sexo" class="form-label required">Sexo</label>
                        <select id="sexo" name="sexo" class="form-select" required>
                            <option value="">Selecione</option>
                            <option value="M">Masculino</option>
                            <option value="F">Feminino</option>
                        </select>
                        <div class="error-feedback" id="sexo-error"></div>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="goToTab('endereco')">Próximo</button>
                </div>

                <!-- Tab Endereço -->
                <div class="tab-pane fade" id="endereco" role="tabpanel">
                     <div class="mb-3 position-relative" style="max-width: 300px;">
                        <label for="cep" class="form-label">CEP</label>
                        <input type="text" id="cep" name="cep" class="form-control"
                            value="" required maxlength="9" autocomplete="off">
                        <span id="cep-spinner" class="spinner-border spinner-border-sm text-primary"
                            style="position: absolute; right: 10px; top: 38px; display:none;"
                            role="status" aria-hidden="true"></span>
                    </div>
                    <div class="mb-3">
                        <label for="rua" class="form-label">Rua</label>
                        <input type="text" id="rua" name="rua" class="form-control" value="" required>
                    </div>
                    <div class="mb-3">
                        <label for="numero" class="form-label">Número</label>
                        <input type="text" id="numero" name="numero" class="form-control" value="" required>
                    </div>
                    <div class="mb-3">
                        <label for="bairro" class="form-label">Bairro</label>
                        <input type="text" id="bairro" name="bairro" class="form-control" value="" required>
                    </div>
                    <div class="mb-3">
                        <label for="cidade" class="form-label">Cidade</label>
                        <input type="text" id="cidade" name="cidade" class="form-control" value="" required>
                    </div>
                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado</label>
                        <select id="estado" name="estado" class="form-select" required>
                            <?php
                                // Lista de estados brasileiros
                                $estados = [
                                    'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 
                                    'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 
                                    'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'
                                ];

                                foreach ($estados as $estado) {
                                    echo "<option value=\"$estado\" >$estado</option>";
                                }
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="complemento" class="form-label">Complemento</label>
                        <input type="text" id="complemento" name="complemento" class="form-control" value="<?php echo htmlspecialchars($endereco['complemento'] ?? ''); ?>">
                    </div>
                <button type="button" class="btn btn-secondary" onclick="goToTab('socio')">Anterior</button>
                <button type="button" class="btn btn-primary" onclick="goToTab('telefone')">Próximo</button>
                </div>

                <!-- Tab Telefones -->
                <div class="tab-pane fade" id="telefone" role="tabpanel">
                    <div id="phone-fields">
                        <div class="mb-3 phone-group">
                            <div class="row align-items-center">
                                
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-info" onclick="addPhoneField()">Adicionar Telefone</button>
                    <button type="button" class="btn btn-secondary" onclick="goToTab('endereco')">Anterior</button>
                    <button type="submit" class="btn btn-success" id="btn-salvar">Salvar Alterações</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function goToTab(tabId) {
            const tab = new bootstrap.Tab(document.querySelector(`#${tabId}-tab`));
            tab.show();
        }
        // Função para adicionar campos de telefone dinamicamente
        function addPhoneField() {
            const phoneFields = document.querySelector('#phone-fields');
            const newField = document.createElement('div');
            newField.className = 'mb-3 phone-group';
            newField.innerHTML = `
                <div class="row align-items-center">
                    <div class="col-md-8">
                    <input type="text" name="telefones[numero][]" 
                                        class="form-control tel-mask" 
                                        maxlength="15" 
                                        pattern="\(?\d{2}\)?\s?\d{4,5}-\d{4}" 
                                        placeholder="(99) 99999-9999" required>
                       </div>
                    <div class="col-md-3">
                        <select name="telefones[tipo][]" class="form-select" required>
                            <option value="residencial">Residencial</option>
                            <option value="celular">Celular</option>
                            <option value="comercial">Comercial</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger" onclick="this.closest('.phone-group').remove()">X</button>
                    </div>
                </div>
            `;
            phoneFields.appendChild(newField);
        }


        // Adicionar ao bloco de script existente

// Preview da foto
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validar tipo de arquivo
        if (!file.type.startsWith('image/')) {
            $('#foto-error').text('Por favor, selecione apenas arquivos de imagem').show();
            this.value = '';
            return;
        }
        
        // Validar tamanho (máximo 5MB)
        if (file.size > 5 * 1024 * 1024) {
            $('#foto-error').text('A imagem deve ter no máximo 5MB').show();
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('fotoPreview').src = e.target.result;
            document.getElementById('previewFoto').style.display = 'block';
        };
        reader.readAsDataURL(file);
        $('#foto-error').hide();
    }
});

function limparFoto() {
    document.getElementById('foto').value = '';
    document.getElementById('previewFoto').style.display = 'none';
    document.getElementById('fotoPreview').src = '';
}

// Validação entre abas
function validarAba(abaAtual) {
    let isValid = true;
    const camposObrigatorios = $(`#${abaAtual} input[required], #${abaAtual} select[required]`);
    
    // Limpar feedbacks de erro anteriores
    $('.error-feedback').hide();
    
    // Validar campos obrigatórios da aba atual
    camposObrigatorios.each(function() {
        if (!$(this).val()) {
            const fieldName = $(this).prev('label').text().replace('*', '').trim();
            $(this).siblings('.error-feedback').text(`${fieldName} é obrigatório`).show();
            isValid = false;
        }
    });

    // Validações específicas por aba
    if (abaAtual === 'dados') {
        // Validar CPF
        const cpf = $('#cpf').val().replace(/\D/g, '');
        if (!validarCPF(cpf)) {
            $('#cpf-error').text('CPF inválido').show();
            isValid = false;
        }

        // Validar data de nascimento
        const dataNascimento = new Date($('#data_nascimento').val());
        const hoje = new Date();
        const idade = hoje.getFullYear() - dataNascimento.getFullYear();
        if (idade < 18) {
            $('#data_nascimento-error').text('O sócio deve ter pelo menos 18 anos').show();
            isValid = false;
        }

        // Validar e-mails se preenchidos
        const emailPessoal = $('#email_pessoal').val();
        const emailEmpresarial = $('#email_empresarial').val();
        if (emailPessoal && !validarEmail(emailPessoal)) {
            $('#email_pessoal-error').text('E-mail pessoal inválido').show();
            isValid = false;
        }
        if (emailEmpresarial && !validarEmail(emailEmpresarial)) {
            $('#email_empresarial-error').text('E-mail empresarial inválido').show();
            isValid = false;
        }
    }

    return isValid;
}

// Modificar as funções de navegação entre abas
function nextTab(tabName) {
    const abaAtual = $('.tab-pane.active').attr('id');
    if (validarAba(abaAtual)) {
        $(`#${tabName}-tab`).tab('show');
    } else {
        // Scroll até o primeiro erro
        const firstError = $('.error-feedback:visible').first();
        if (firstError.length) {
            $('html, body').animate({
                scrollTop: firstError.offset().top - 100
            }, 200);
        }
    }
}


function setCamposEnderecoDisabled(disabled) {
    document.getElementById('rua').disabled = disabled;
    document.getElementById('bairro').disabled = disabled;
    document.getElementById('cidade').disabled = disabled;
    document.getElementById('estado').disabled = disabled;
}

function mascaraCEP(input) {
    let v = input.value.replace(/\D/g, '').slice(0,8);
    if (v.length > 5) input.value = v.slice(0,5) + '-' + v.slice(5);
    else input.value = v;
}

document.getElementById('cep').addEventListener('input', function() {
    mascaraCEP(this);
});

document.getElementById('cep').addEventListener('blur', function() {
    let cep = this.value.replace(/\D/g, '');
    if (cep.length !== 8) return;

    document.getElementById('cep-spinner').style.display = 'inline-block';
    setCamposEnderecoDisabled(true);

    fetch('https://viacep.com.br/ws/' + cep + '/json/')
        .then(response => response.json())
        .then(data => {
            if (!data.erro) {
                document.getElementById('rua').value = data.logradouro || '';
                document.getElementById('bairro').value = data.bairro || '';
                document.getElementById('cidade').value = data.localidade || '';
                document.getElementById('estado').value = data.uf || '';
            } else {
                limpaCamposEndereco();
                alert('CEP não encontrado!');
            }
        })
        .catch(() => {
            limpaCamposEndereco();
            alert('Erro ao buscar CEP!');
        })
        .finally(() => {
            document.getElementById('cep-spinner').style.display = 'none';
            setCamposEnderecoDisabled(false);
        });
});

function limpaCamposEndereco() {
    document.getElementById('rua').value = '';
    document.getElementById('bairro').value = '';
    document.getElementById('cidade').value = '';
    document.getElementById('estado').value = '';
}


function mascaraTelefone(input) {
    let v = input.value.replace(/\D/g, '');
    if (v.length > 11) v = v.slice(0,11);

    if (v.length > 10) { // Celular: (99) 99999-9999
        v = v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
    } else if (v.length > 6) { // Fixo: (99) 9999-9999 (8 dígitos)
        v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
    } else if (v.length > 2) {
        v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
    } else {
        v = v.replace(/^(\d*)/, '($1');
    }
    input.value = v;
}

// Aplica em inputs já existentes e futuros
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('tel-mask')) {
        mascaraTelefone(e.target);
    }
});

function validaCPF(cpf) {
    cpf = cpf.replace(/[^\d]+/g, '');
    if (cpf.length !== 11 || !!cpf.match(/(\d)\1{10}/)) return false;
    let soma = 0;
    for (let i = 1; i <= 9; i++) soma += parseInt(cpf[i-1]) * (11 - i);
    let resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf[9])) return false;
    soma = 0;
    for (let i = 1; i <= 10; i++) soma += parseInt(cpf[i-1]) * (12 - i);
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf[10])) return false;
    return true;
}

var cpfField = document.getElementById('cpf');

cpfField.addEventListener('blur', function() {
    if (this.value.trim() === "") {
        this.classList.remove('is-invalid');
        return;
    }
    if (!validaCPF(this.value)) {
        this.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
    }
});

document.getElementById('form-socio').addEventListener('submit', function(e) {
    if (!validaCPF(cpfField.value)) {
        cpfField.classList.add('is-invalid');
        e.preventDefault();

        // Abre a aba do CPF antes de focar
        const tab = new bootstrap.Tab(document.querySelector('#socio-tab'));
        tab.show();

        setTimeout(function() {
            cpfField.focus();
            cpfField.scrollIntoView({behavior: "smooth", block: "center"});
            }, 200);
    }   
});

// Máscara dinâmica para CPF (formato: 999.999.999-99)
document.getElementById('cpf').addEventListener('input', function(e) {
    let v = this.value.replace(/\D/g, '').slice(0, 11); // apenas números, máximo 11
    if (v.length > 9)
        v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2})/, "$1.$2.$3-$4");
    else if (v.length > 6)
        v = v.replace(/^(\d{3})(\d{3})(\d{0,3})/, "$1.$2.$3");
    else if (v.length > 3)
        v = v.replace(/^(\d{3})(\d{0,3})/, "$1.$2");
    this.value = v;
});

// Função para mostrar/ocultar a data de aposentadoria
function toggleAposentadoria() {
    const cb = document.getElementById('aposentado');
    const group = document.getElementById('data-aposentadoria-group');
    const input = document.getElementById('data_aposentadoria');
    if (cb.checked) {
        group.style.display = '';
        input.required = true;
    } else {
        group.style.display = 'none';
        input.value = '';
        input.required = false;
    }
}

// Evento ao carregar a página
document.addEventListener('DOMContentLoaded', function() {
    toggleAposentadoria();
    document.getElementById('aposentado').addEventListener('change', toggleAposentadoria);
});



</script>


<script>
(function(){
  const form = document.getElementById('form-socio');
  const btn = document.getElementById('btn-salvar');
  const toast = (msg, ok=true) => {
    // simples; se já usa Bootstrap toast, chame seu showToast existente
    alert(msg);
  };

  form?.addEventListener('submit', async function(ev){
    ev.preventDefault();
    btn.disabled = true;
    const fd = new FormData(form);
    try {
      const res = await fetch(form.action, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        toast(data.message, true);
        // Limpar o formulário para novo cadastro:
        form.reset();
        // Opcional: limpar prévias de foto
        // Opcional: focar no primeiro campo
         
        form.querySelector('input[name="matricula"]')?.focus();

      } else {
        toast(data.message || 'Falha ao salvar.', false);
      }
    } catch (e) {
      toast('Erro de rede ao enviar.', false);
    } finally {
      btn.disabled = false;
    }
  });
})();
</script>



<?php require_once 'includes/footer.php'; ?>