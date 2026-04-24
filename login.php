<?php
require_once 'config.php';

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = trim($_POST['nome'] ?? '');
    $tipo = $_POST['tipo'] ?? '';
    $senha = $_POST['senha'] ?? '';

    // validação básica
    if ($id === '' || $nome === '' || $tipo === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } else {
        $res = attempt_login($id, $nome, $tipo, $senha);
        if ($res['success']) {
            // redireciona de acordo com tipo
            if ($tipo === 'professor') {
                header('Location: tela-professor.php');
                exit();
            } elseif ($tipo === 'aluno') {
                header('Location: tela-aluno.php');
                exit();
            } else {
                header('Location: tela-admin.php');
                exit();
            }
        } else {
            $erro = $res['message'];
        }
    }
}
?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
  <link rel="shortcut icon" href="img/logo.png" type="image/x-icon">
  <title>Login - SENAI</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/login.css">
</head>
<body>
  <div class="container">
    <div class="img-box">
      <img src="img/login.png" alt="Imagem SENAI">
    </div>
    <div class="form-box">
      <form method="post" novalidate>
        <h2>PORTAL EDUCACIONAL <span>SENAI</span></h2>
        <p>DIGITE SUAS CREDENCIAIS</p>

        <label for="id">Digite o ID:</label>
        <input type="number" name="id" id="id" placeholder="Digite o ID cadastrado pelo ADM" required>

        <label for="nome">Digite o Nome:</label>
        <input type="text" name="nome" id="nome" placeholder="Digite o Nome" required>

        <label for="tipo">Selecione o Tipo:</label>
        <select name="tipo" id="tipo" required>
          <option value="" disabled selected>-- Selecione --</option>
          <option value="professor">Professor</option>
          <option value="aluno">Aluno</option>
          <option value="administrador">Administrador</option>
        </select>

        <label for="senha">Digite a Senha:</label>
        <input type="password" name="senha" id="senha" placeholder="Digite a Senha" required>

        <?php if ($erro): ?>
          <p style="color:red;text-align:center;"><?php echo htmlspecialchars($erro); ?></p>
        <?php endif; ?>

        <button type="submit">ENTRAR</button>
      </form>
    </div>
  </div>

  <script>
    // Carregar tema salvo ou detectar preferência do sistema
    function loadTheme() {
      const savedTheme = localStorage.getItem('theme');
      const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

      if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
      } else if (systemPrefersDark) {
        document.documentElement.setAttribute('data-theme', 'dark');
      }
    }

    loadTheme();

    // Escutar mudanças na preferência do sistema (quando usuário não escolheu manualmente)
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
      if (!localStorage.getItem('theme')) {
        document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
      }
    });
  </script>
</body>
</html>
