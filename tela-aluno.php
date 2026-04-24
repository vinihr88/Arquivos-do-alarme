<?php
require_once 'config.php';
date_default_timezone_set('America/Sao_Paulo');

// Proteção da página
if (!isset($_SESSION['usuario']) || ($_SESSION['tipo'] ?? '') !== 'aluno') {
    header('Location: login.php');
    exit();
}

$usuario = $_SESSION['usuario'];
$alunoName = $usuario['nome_aluno'] ?? 'Aluno';

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// ---- Respostas AJAX ----
if (isset($_GET['ajax'])) {
    $menu = $_GET['menu'] ?? 'aulas_hoje';

    if ($menu === 'aulas_hoje') {
        $data = date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT a.id_aula, a.data_aula, a.hora_inicio, a.hora_fim, a.descricao,
                   p.nome_professor, s.bloco, s.numero_sala
            FROM aulas a
            JOIN professor p ON a.id_professor = p.id_professor
            JOIN salas s ON a.id_sala = s.id_sala
            WHERE a.data_aula = ?
            ORDER BY a.hora_inicio, p.nome_professor
        ");
        $stmt->execute([$data]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<div class='table-container'><h2>Aulas de Hoje (" . h(date('d/m/Y')) . ")</h2>";
        if (!$rows) {
            echo "<p>Nenhuma aula cadastrada para hoje.</p></div>";
            exit;
        }

        echo "<table class='table'><thead><tr><th>Horário</th><th>Professor</th><th>Sala</th><th>Descrição</th></tr></thead><tbody>";
        foreach ($rows as $r) {
            $hor = h(substr($r['hora_inicio'], 0, 5)) . " - " . h(substr($r['hora_fim'], 0, 5));
            $prof = h($r['nome_professor']);
            $sala = "Bloco " . h($r['bloco']) . " - Sala " . h($r['numero_sala']);
            $desc = h($r['descricao']);
            echo "<tr><td>{$hor}</td><td>{$prof}</td><td>{$sala}</td><td>{$desc}</td></tr>";
        }
        echo "</tbody></table></div>";
        exit;
    }

    if ($menu === 'buscar') {
        $data = $_GET['data'] ?? date('Y-m-d');
        $prof = $_GET['prof'] ?? '';

        echo "<div class='table-container'><h2>Buscar Aulas</h2>";
        echo "<form class='form-inline' onsubmit=\"event.preventDefault();buscarAulas(this)\">";
        echo "<label>Data:</label><input class='form-input' type='date' name='data' value='" . h($data) . "'>";
        echo "<label>Professor:</label><input class='form-input' type='text' name='prof' placeholder='(opcional)' value='" . h($prof) . "'>";
        echo "<button class='btn btn-primary' type='submit'>Buscar</button></form>";

        $sql = "
            SELECT a.id_aula, a.data_aula, a.hora_inicio, a.hora_fim, a.descricao,
                   p.nome_professor, s.bloco, s.numero_sala
            FROM aulas a
            JOIN professor p ON a.id_professor = p.id_professor
            JOIN salas s ON a.id_sala = s.id_sala
            WHERE a.data_aula = ?
        ";
        $params = [$data];
        if ($prof !== '') {
            $sql .= " AND p.nome_professor LIKE ? ";
            $params[] = '%' . $prof . '%';
        }
        $sql .= " ORDER BY a.hora_inicio, p.nome_professor";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            echo "<p>Nenhuma aula encontrada.</p></div>";
            exit;
        }

        echo "<table class='table'><thead><tr><th>Data</th><th>Horário</th><th>Professor</th><th>Sala</th><th>Descrição</th></tr></thead><tbody>";
        foreach ($rows as $r) {
            $dt = h(date('d/m/Y', strtotime($r['data_aula'])));
            $hor = h(substr($r['hora_inicio'], 0, 5)) . " - " . h(substr($r['hora_fim'], 0, 5));
            $profN = h($r['nome_professor']);
            $sala = "Bloco " . h($r['bloco']) . " - Sala " . h($r['numero_sala']);
            $desc = h($r['descricao']);
            echo "<tr><td>{$dt}</td><td>{$hor}</td><td>{$profN}</td><td>{$sala}</td><td>{$desc}</td></tr>";
        }
        echo "</tbody></table></div>";
        exit;
    }

    if ($menu === 'professores') {
        $stmt = $pdo->query("SELECT nome_professor FROM professor ORDER BY nome_professor");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<div class='table-container'><h2>Professores</h2>";
        if (!$rows) {
            echo "<p>Nenhum professor cadastrado.</p></div>";
            exit;
        }
        echo "<ul style='margin:0;padding-left:18px'>";
        foreach ($rows as $r) {
            echo "<li>" . h($r['nome_professor']) . "</li>";
        }
        echo "</ul></div>";
        exit;
    }

    echo "<div class='table-container'><p>Menu não encontrado.</p></div>";
    exit;
}
?>
<!doctype html>
<html lang="pt-br" data-theme="light">
<head>
  <meta charset="utf-8">
  <title>Painel do Aluno - SENAI</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="shortcut icon" href="img/logo.png" type="image/x-icon">
  <link rel="stylesheet" href="css/admin.css">
</head>
<body>
  <button class="menu-toggle" aria-label="Abrir menu">☰</button>
  <div class="overlay"></div>

  <aside class="sidebar" role="navigation">
    <div class="sidebar-logo">
      <img src="img/SENAI_São_Paulo_logo.png" alt="SENAI">
    </div>

    <nav class="sidebar-nav" aria-label="Menu principal">
      <button id="btn-aulas_hoje" class="active" onclick="carregar('aulas_hoje')">Aulas de Hoje</button>
      <button id="btn-buscar" onclick="carregar('buscar')">Buscar</button>
      <button id="btn-professores" onclick="carregar('professores')">Professores</button>
    </nav>

    <div class="sidebar-footer">
      <span class="admin-name"><?php echo h($alunoName); ?></span>
      <a href="logout.php" class="logout-link">Sair</a>
    </div>
  </aside>

  <main class="dashboard-main">
    <header class="dashboard-header">
      <h1>Painel do Aluno</h1>
      <div class="dashboard-user">Bem-vindo, <strong><?php echo h($alunoName); ?></strong></div>
    </header>

    <section class="dashboard-content" id="conteudo">
      <div class="panel"><p>Carregando...</p></div>
    </section>
  </main>

  <script>
    let currentMenu = 'aulas_hoje';

    function carregar(menu) {
      currentMenu = menu;
      fetch('tela-aluno.php?ajax=1&menu=' + menu)
        .then(r => r.text())
        .then(html => {
          document.querySelector('.dashboard-content').innerHTML = html;
          document.querySelectorAll('.sidebar-nav button').forEach(b => b.classList.remove('active'));
          const btn = document.getElementById('btn-' + menu);
          if (btn) btn.classList.add('active');
        })
        .catch(err => {
          document.querySelector('.dashboard-content').innerHTML =
            '<div class="panel"><p>Erro ao carregar: ' + err + '</p></div>';
        });
    }

    function buscarAulas(form) {
      const data = encodeURIComponent(form.data.value || '');
      const prof = encodeURIComponent(form.prof.value || '');
      fetch('tela-aluno.php?ajax=1&menu=buscar&data=' + data + '&prof=' + prof)
        .then(r => r.text())
        .then(html => {
          document.querySelector('.dashboard-content').innerHTML = html;
          document.querySelectorAll('.sidebar-nav button').forEach(b => b.classList.remove('active'));
          const btn = document.getElementById('btn-buscar');
          if (btn) btn.classList.add('active');
        });
    }

    // Menu toggle
    const menuToggle = document.querySelector('.menu-toggle');
    const aside = document.querySelector('.sidebar');
    const overlay = document.querySelector('.overlay');

    menuToggle.addEventListener('click', () => {
      aside.classList.toggle('active');
      overlay.classList.toggle('active');
    });

    overlay.addEventListener('click', () => {
      aside.classList.remove('active');
      overlay.classList.remove('active');
    });

    document.addEventListener('DOMContentLoaded', () => carregar(currentMenu));
  </script>
</body>
</html>

