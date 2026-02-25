<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Consulta de Carteirinha - SINTRAPORT</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f3f4f6;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .form-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 12px #0001;
      padding: 2.2rem 1.5rem;
      max-width: 340px;
      width: 98vw;
    }
  </style>
</head>
<body>
  <form class="form-card" id="cpf-form" autocomplete="off">
    <h2 class="mb-4 text-primary text-center">Consulta de Carteirinha</h2>
    <div class="mb-3">
      <label for="cpf" class="form-label">Digite seu CPF</label>
      <input type="text" class="form-control" id="cpf" maxlength="14"
        placeholder="000.000.000-00" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary w-100">Consultar</button>
    <div class="form-text mt-3">
      Digite o seu CPF para visualizar sua carteirinha.
    </div>
  </form>
  
  <script>
    // Máscara simples de CPF
    document.getElementById('cpf').addEventListener('input', function(e) {
      let value = this.value.replace(/\D/g, '');
      if (value.length > 11) value = value.slice(0,11);
      value = value.replace(/(\d{3})(\d)/, "$1.$2");
      value = value.replace(/(\d{3})(\d)/, "$1.$2");
      value = value.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
      this.value = value;
    });

    // Redireciona ao enviar, mantendo a máscara
    document.getElementById('cpf-form').addEventListener('submit', function(e) {
      e.preventDefault();
      let cpf = document.getElementById('cpf').value.trim();
      // Validação: deve estar no formato 000.000.000-00
      if (!/^\d{3}\.\d{3}\.\d{3}-\d{2}$/.test(cpf)) {
        alert('Digite o CPF completo, incluindo pontos e traço.');
        return;
      }
      // Redireciona com a máscara
      window.location.href = 'carteirav6.php?doc=' + encodeURIComponent(cpf);
    });
  </script>
</body>
</html>