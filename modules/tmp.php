<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adicionar Sócio</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Função para mudar para a próxima aba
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
                        <input type="text" name="telefones[numero][]" class="form-control" placeholder="Número do Telefone" required>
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
    </script>
</head>
<body>
    <div class="container mt-5">
        <h1 class="h3 mb-4">Adicionar Novo Sócio</h1>

        <form method="POST" action="process_add_socio.php" class="p-4 border rounded bg-light">
            <!-- Abas -->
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
                        <input type="text" id="cpf" name="cpf" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" required>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="goToTab('endereco')">Próximo</button>
                </div>

                <!-- Tab Endereço -->
                <div class="tab-pane fade" id="endereco" role="tabpanel">
                    <div class="mb-3">
                        <label for="rua" class="form-label">Rua</label>
                        <input type="text" id="rua" name="rua" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="numero" class="form-label">Número</label>
                        <input type="text" id="numero" name="numero" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="bairro" class="form-label">Bairro</label>
                        <input type="text" id="bairro" name="bairro" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="cidade" class="form-label">Cidade</label>
                        <input type="text" id="cidade" name="cidade" class="form-control" required>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="goToTab('socio')">Anterior</button>
                    <button type="button" class="btn btn-primary" onclick="goToTab('telefone')">Próximo</button>
                </div>

                <!-- Tab Telefones -->
                <div class="tab-pane fade" id="telefone" role="tabpanel">
                    <div id="phone-fields">
                        <div class="mb-3 phone-group">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <input type="text" name="telefones[numero][]" class="form-control" placeholder="Número do Telefone" required>
                                </div>
                                <div class="col-md-3">
                                    <select name="telefones[tipo][]" class="form-select" required>
                                        <option value="residencial">Residencial</option>
                                        <option value="celular">Celular</option>
                                        <option value="comercial">Comercial</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-info mt-2" onclick="addPhoneField()">Adicionar Telefone</button>
                    <button type="button" class="btn btn-secondary" onclick="goToTab('endereco')">Anterior</button>
                    <button type="submit" class="btn btn-success mt-2">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>