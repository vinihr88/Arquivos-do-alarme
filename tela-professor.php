<?php
require_once 'config.php';
date_default_timezone_set('America/Sao_Paulo');
// 🔹 Horários limites por período
$limites = [
    "manha" => "12:00",
    "tarde" => "18:00",
    "noite" => "23:59"
];

$hoje = date("Y-m-d");
$agora = date("H:i");


// 🔹 Excluir reservas antigas automaticamente
$stmt = $pdo->prepare("
    DELETE FROM reservas 
    WHERE data_reserva < :hoje
       OR (data_reserva = :hoje AND (
            (periodo = 'manha' AND :agora > :manha) OR
            (periodo = 'tarde' AND :agora > :tarde) OR
            (periodo = 'noite' AND :agora > :noite)
       ))
");
$stmt->execute([
    ':hoje' => $hoje,
    ':agora' => $agora,
    ':manha' => $limites['manha'],
    ':tarde' => $limites['tarde'],
    ':noite' => $limites['noite']
]);

// 🔹 Proteção da página
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'professor') {
    header('Location: login.php');
    exit();
}
$usuario = $_SESSION['usuario'];

// 🔹 Nova reserva
if (isset($_POST['sala_id'], $_POST['data_reserva'], $_POST['periodo'])) {
    $sala_id = $_POST['sala_id'];
    $data_reserva = $_POST['data_reserva'];
    $periodo = $_POST['periodo'];

    if ($data_reserva < $hoje || ($data_reserva == $hoje && $agora > $limites[$periodo])) {
        header("Location: tela-professor.php?menu=salas_todas&msg=tempo_expirado");
        exit();
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reservas (id_sala, id_professor, data_reserva, periodo) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$sala_id, $usuario['id_professor'], $data_reserva, $periodo]);
            header("Location: tela-professor.php?menu=salas_todas&msg=reservada");
            exit();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                header("Location: tela-professor.php?menu=salas_todas&msg=ja_reservada");
                exit();
            } else {
                throw $e;
            }
        }
    }
}

// 🔹 Cancelar reserva
if (isset($_POST['cancelar_id'])) {
    $reserva_id = $_POST['cancelar_id'];
    $stmt = $pdo->prepare("DELETE FROM reservas WHERE id_reserva = ? AND id_professor = ?");
    $stmt->execute([$reserva_id, $usuario['id_professor']]);
    
    // Redirecionar para a seção de origem ou "Minhas Reservas" por padrão
    $redirect_section = $_POST['redirect_section'] ?? 'minhas_reservas';
    header("Location: tela-professor.php?menu=$redirect_section&msg=cancelada");
    exit();
}

// 🔹 Cadastrar aula (professor)
if (isset($_POST['criar_aula'])) {
    $id_sala = $_POST['id_sala'] ?? '';
    $data_aula = $_POST['data_aula'] ?? '';
    $hora_inicio = $_POST['hora_inicio'] ?? '';
    $hora_fim = $_POST['hora_fim'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');

    if ($id_sala === '' || $data_aula === '' || $hora_inicio === '' || $hora_fim === '' || $descricao === '') {
        header("Location: tela-professor.php?menu=aulas_adicionar&msg=erro");
        exit();
    }

    if ($data_aula < $hoje) {
        header("Location: tela-professor.php?menu=aulas_adicionar&msg=tempo_expirado");
        exit();
    }

    if (strtotime($hora_fim) <= strtotime($hora_inicio)) {
        header("Location: tela-professor.php?menu=aulas_adicionar&msg=erro");
        exit();
    }

    $stmt = $pdo->prepare("
        INSERT INTO aulas (id_professor, id_sala, data_aula, hora_inicio, hora_fim, descricao)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$usuario['id_professor'], $id_sala, $data_aula, $hora_inicio, $hora_fim, $descricao]);
    header("Location: tela-professor.php?menu=aulas_minhas&msg=aula_criada");
    exit();
}

// 🔹 Excluir aula (somente do próprio professor)
if (isset($_POST['excluir_aula'])) {
    $id_aula = $_POST['id_aula'] ?? '';
    if ($id_aula !== '') {
        $stmt = $pdo->prepare("DELETE FROM aulas WHERE id_aula = ? AND id_professor = ?");
        $stmt->execute([$id_aula, $usuario['id_professor']]);
    }
    header("Location: tela-professor.php?menu=aulas_minhas&msg=aula_excluida");
    exit();
}

// 🔹 Respostas Ajax
if (isset($_GET['ajax'])) {
    $menu = $_GET['menu'] ?? 'salas_todas';

    switch ($menu) {
        case 'salas_todas':
            $data_hoje = date('Y-m-d');
            $stmt = $pdo->query("SELECT * FROM salas ORDER BY bloco, numero_sala");
            echo "<h2>Todas as Salas - Disponibilidade Hoje ($data_hoje)</h2>";
            echo "<table><tr><th>Bloco</th><th>Número</th><th>Manhã</th><th>Tarde</th><th>Noite</th><th>Ação</th></tr>";
            
            while ($row = $stmt->fetch()) {
                $sala_id = $row['id_sala'];
                
                // Verificar reservas para hoje
                $stmt_reservas = $pdo->prepare("SELECT periodo FROM reservas WHERE id_sala = ? AND data_reserva = ?");
                $stmt_reservas->execute([$sala_id, $data_hoje]);
                $reservas_hoje = $stmt_reservas->fetchAll(PDO::FETCH_COLUMN);
                
                $manha = in_array('manha', $reservas_hoje) ? '🔴 Ocupada' : '🟢 Livre';
                $tarde = in_array('tarde', $reservas_hoje) ? '🔴 Ocupada' : '🟢 Livre';
                $noite = in_array('noite', $reservas_hoje) ? '🔴 Ocupada' : '🟢 Livre';
                
                echo "<tr>
                        <td>{$row['bloco']}</td>
                        <td>{$row['numero_sala']}</td>
                        <td>$manha</td>
                        <td>$tarde</td>
                        <td>$noite</td>
                        <td><button class='abrir-form reservar' 
                              data-sala='{$row['id_sala']}'
                              data-bloco='{$row['bloco']}'
                              data-numero='{$row['numero_sala']}'>Reservar</button></td>
                      </tr>";
            }
            echo "</table>";
            break;

        case 'salas_reservadas':
            $stmt = $pdo->query("SELECT r.*, s.numero_sala, s.bloco, p.id_professor, p.codigo_professor, p.nome_professor 
                                 FROM reservas r 
                                 JOIN salas s ON r.id_sala = s.id_sala
                                 JOIN professor p ON r.id_professor = p.id_professor
                                 ORDER BY r.data_reserva, r.periodo");
            echo "<h2>Salas Reservadas</h2><table><tr><th>Data</th><th>Período</th><th>Bloco</th><th>Número</th><th>Professor (ID)</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr>
                        <td>{$row['data_reserva']}</td>
                        <td>{$row['periodo']}</td>
                        <td>{$row['bloco']}</td>
                        <td>{$row['numero_sala']}</td>
                        <td>{$row['nome_professor']} ({$row['id_professor']})</td>
                      </tr>";
            }
            echo "</table>";
            break;

        case 'salas_minhas':
            $stmt = $pdo->prepare("SELECT r.*, s.numero_sala, s.bloco 
                                   FROM reservas r 
                                   JOIN salas s ON r.id_sala = s.id_sala
                                   WHERE r.id_professor = ?
                                   ORDER BY r.data_reserva, r.periodo");
            $stmt->execute([$usuario['id_professor']]);
            echo "<h2>Minhas Reservas</h2><table><tr><th>Data</th><th>Período</th><th>Bloco</th><th>Número</th><th>Ação</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr>
                        <td>{$row['data_reserva']}</td>
                        <td>{$row['periodo']}</td>
                        <td>{$row['bloco']}</td>
                        <td>{$row['numero_sala']}</td>
                        <td>
                          <form method='post' onsubmit='return confirm(\"Deseja cancelar esta reserva?\")'>
                            <input type='hidden' name='cancelar_id' value='{$row['id_reserva']}'>
                            <input type='hidden' name='redirect_section' value='minhas_reservas'>
                            <button type='submit' class='btn-cancelar'>Cancelar</button>
                          </form>
                        </td>
                      </tr>";
            }
            echo "</table>";
            break;

        case 'professores':
            $stmt = $pdo->query("SELECT * FROM professor ORDER BY nome_professor");
            echo "<h2>Professores</h2><table><tr><th>Código</th><th>Nome</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr><td>{$row['codigo_professor']}</td><td>{$row['nome_professor']}</td></tr>";
            }
            echo "</table>";
            break;

        case 'administradores':
            $stmt = $pdo->query("SELECT * FROM administrador ORDER BY nome_administrador");
            echo "<h2>Administradores</h2><table><tr><th>Código</th><th>Nome</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr><td>{$row['codigo_administrador']}</td><td>{$row['nome_administrador']}</td></tr>";
            }
            echo "</table>";
            break;

        case 'aulas_minhas':
            $stmt = $pdo->prepare("
                SELECT a.id_aula, a.data_aula, a.hora_inicio, a.hora_fim, a.descricao,
                       s.bloco, s.numero_sala
                FROM aulas a
                JOIN salas s ON a.id_sala = s.id_sala
                WHERE a.id_professor = ?
                ORDER BY a.data_aula DESC, a.hora_inicio DESC
            ");
            $stmt->execute([$usuario['id_professor']]);
            echo "<h2>Minhas Aulas</h2>";
            echo "<p><button class='abrir-form' onclick=\"carregar('aulas_adicionar')\">Adicionar nova aula</button></p>";
            echo "<table><tr><th>Data</th><th>Horário</th><th>Sala</th><th>Descrição</th><th>Ação</th></tr>";
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dt = date('d/m/Y', strtotime($row['data_aula']));
                $hor = substr($row['hora_inicio'], 0, 5) . " - " . substr($row['hora_fim'], 0, 5);
                $sala = "Bloco {$row['bloco']} - Sala {$row['numero_sala']}";
                $desc = htmlspecialchars($row['descricao']);
                $id_aula = (int)$row['id_aula'];
                echo "<tr>
                        <td>{$dt}</td>
                        <td>{$hor}</td>
                        <td>{$sala}</td>
                        <td>{$desc}</td>
                        <td>
                          <form method='post' onsubmit='return confirm(\"Excluir esta aula?\")'>
                            <input type='hidden' name='excluir_aula' value='1'>
                            <input type='hidden' name='id_aula' value='{$id_aula}'>
                            <button type='submit' class='btn-cancelar'>Excluir</button>
                          </form>
                        </td>
                      </tr>";
            }
            echo "</table>";
            break;

        case 'aulas_adicionar':
            echo "<h2>Adicionar Aula</h2>";
            echo "<form method='post' class='reserva-form' style='max-width:520px'>";
            echo "<input type='hidden' name='criar_aula' value='1'>";
            echo "<div class='form-group'><label for='data_aula'>Data:</label><input type='date' id='data_aula' name='data_aula' min='" . date('Y-m-d') . "' required></div>";
            echo "<div class='form-group'><label for='hora_inicio'>Hora início:</label><input type='time' id='hora_inicio' name='hora_inicio' required></div>";
            echo "<div class='form-group'><label for='hora_fim'>Hora fim:</label><input type='time' id='hora_fim' name='hora_fim' required></div>";

            // salas
            $salas = $pdo->query("SELECT id_sala, bloco, numero_sala FROM salas ORDER BY bloco, numero_sala")->fetchAll(PDO::FETCH_ASSOC);
            echo "<div class='form-group'><label for='id_sala'>Sala:</label><select id='id_sala' name='id_sala' required>";
            echo "<option value=''>Selecione</option>";
            foreach ($salas as $s) {
                $id = (int)$s['id_sala'];
                $label = "Bloco {$s['bloco']} - Sala {$s['numero_sala']}";
                echo "<option value='{$id}'>" . htmlspecialchars($label) . "</option>";
            }
            echo "</select></div>";

            echo "<div class='form-group'><label for='descricao'>Descrição:</label><input type='text' id='descricao' name='descricao' placeholder='Ex.: Aula de Redes - Turma A' required></div>";
            echo "<button type='submit' class='btn-confirm'>Cadastrar Aula</button>";
            echo "</form>";
            break;

        case 'verificar_disponibilidade':
            $sala_id = $_GET['sala_id'] ?? '';
            $data = $_GET['data'] ?? '';
            
            if ($sala_id && $data) {
                $stmt = $pdo->prepare("SELECT periodo FROM reservas WHERE id_sala = ? AND data_reserva = ?");
                $stmt->execute([$sala_id, $data]);
                $reservas = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                $resultado = [
                    'data' => $data,
                    'manha' => in_array('manha', $reservas),
                    'tarde' => in_array('tarde', $reservas),
                    'noite' => in_array('noite', $reservas)
                ];
                
                header('Content-Type: application/json');
                echo json_encode($resultado);
            }
            break;
    }
    exit;
}
?>



<!DOCTYPE html>
<html lang="pt-br" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Professor - SENAI</title>
  <link rel="shortcut icon" href="img/logo.png" type="image/x-icon">
  <link rel="stylesheet" href="css/professor.css">
  <script>
    function carregar(menu) {
      const section = document.querySelector("section");
      
      // Adicionar indicador de carregamento
      section.style.opacity = "0.6";
      section.innerHTML = '<div style="text-align: center; padding: 50px;"><div style="display: inline-block; width: 40px; height: 40px; border: 3px solid #f3f3f3; border-top: 3px solid #2c3e50; border-radius: 50%; animation: spin 1s linear infinite;"></div><p style="margin-top: 15px; color: #666;">Carregando...</p></div>';
      
      fetch("tela-professor.php?ajax=1&menu=" + menu)
        .then(resp => resp.text())
        .then(html => {
          setTimeout(() => {
            section.innerHTML = html;
            section.style.opacity = "1";
            document.querySelectorAll("aside nav button").forEach(b => b.classList.remove("active"));
            document.getElementById("btn-" + menu).classList.add("active");
          }, 200); // Pequeno delay para suavizar a transição
        })
        .catch(err => {
          section.innerHTML = '<div style="text-align: center; padding: 50px; color: #dc3545;"><h3>Erro ao carregar</h3><p>Tente novamente em alguns instantes.</p></div>';
          section.style.opacity = "1";
        });
    }
    document.addEventListener("DOMContentLoaded", () => {
      // Verificar se há parâmetro de menu na URL
      const urlParams = new URLSearchParams(window.location.search);
      const menu = urlParams.get('menu') || 'salas_todas';
      carregar(menu);
    });
  </script>
</head>
<body>
  <button class="menu-toggle">☰</button>
  <div class="overlay"></div>

  <!-- Sidebar -->
  <aside>
    <div class="logo"><img src="img/SENAI_São_Paulo_logo.png" alt="SENAI"></div>
    <nav>
      <button id="btn-salas_todas" onclick="carregar('salas_todas')">Todas as Salas</button>
      <button id="btn-salas_reservadas" onclick="carregar('salas_reservadas')">Reservadas</button>
      <button id="btn-salas_minhas" onclick="carregar('salas_minhas')">Minhas Reservas</button>
      <button id="btn-aulas_minhas" onclick="carregar('aulas_minhas')">Minhas Aulas</button>
      <button id="btn-aulas_adicionar" onclick="carregar('aulas_adicionar')">Adicionar Aula</button>
      <button id="btn-professores" onclick="carregar('professores')">Professores</button>
      <button id="btn-administradores" onclick="carregar('administradores')">Administradores</button>
    </nav>
    <div class="footer">
      <?= htmlspecialchars($usuario['nome_professor']); ?><br>
      <a href="logout.php">Sair</a>
    </div>
  </aside>

  <!-- Conteúdo -->
  <main>
    <header>
      <h1>Painel do Professor</h1>
      <h1><?php
echo "Hoje: $hoje, Agora: $agora";?></h1>
      <div class="user">Bem-vindo, <?= htmlspecialchars($usuario['nome_professor']); ?></div>
    </header>
    
    <?php
    // 🔹 Sistema de mensagens de feedback
    if (isset($_GET['msg'])) {
        $msg_type = $_GET['msg'];
        $messages = [
            'cancelada' => ['text' => 'Reserva cancelada com sucesso!', 'type' => 'success'],
            'reservada' => ['text' => 'Sala reservada com sucesso!', 'type' => 'success'],
            'aula_criada' => ['text' => 'Aula cadastrada com sucesso!', 'type' => 'success'],
            'aula_excluida' => ['text' => 'Aula excluída com sucesso!', 'type' => 'success'],
            'tempo_expirado' => ['text' => 'Não é possível reservar em data/horário que já passou.', 'type' => 'error'],
            'ja_reservada' => ['text' => 'Esta sala já está reservada para este dia e período.', 'type' => 'error'],
            'erro' => ['text' => 'Ocorreu um erro. Tente novamente.', 'type' => 'error']
        ];
        
        if (isset($messages[$msg_type])) {
            $msg = $messages[$msg_type];
            echo "<div class='message {$msg['type']}' id='feedbackMsg'>
                    <span>{$msg['text']}</span>
                    <button onclick='fecharMensagem()' class='close-msg'>&times;</button>
                  </div>";
        }
    }
    ?>
    
    <section></section>
  </main>

  <!-- Modal -->
  <div id="reservaModal" class="modal" style="display:none;">
    <div class="modal-content">
      <span id="fecharModal" class="close-btn">&times;</span>
      <h2>Reservar Sala</h2>
      <p id="salaInfo" class="info"></p>
      <form method="post" class="reserva-form">
        <input type="hidden" name="sala_id" id="sala_id">
        <div class="form-group">
          <label for="data_reserva">Data:</label>
          <input type="date" name="data_reserva" id="data_reserva" min="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label for="periodo">Período:</label>
          <select name="periodo" id="periodo" required>
            <option value="">Selecione o período</option>
            <option value="manha">Manhã (00:00 - 12:00)</option>
            <option value="tarde">Tarde (12:00 - 18:00)</option>
            <option value="noite">Noite (18:00 - 23:00)</option>
          </select>
        </div>
        <div id="disponibilidade" class="disponibilidade-info"></div>
        <div class="form-group">
          <label>Professor:</label>
          <input type="text" value="<?= htmlspecialchars($usuario['nome_professor']); ?>" disabled>
        </div>
        <button type="submit" class="btn-confirm">Confirmar Reserva</button>
      </form>
    </div>
  </div>
  <script>
    const menuToggle = document.querySelector('.menu-toggle');
    const aside = document.querySelector('aside');
    const overlay = document.querySelector('.overlay');

    menuToggle.addEventListener('click', () => {
      aside.classList.toggle('active');
      overlay.classList.toggle('active');
    });
    overlay.addEventListener('click', () => {
      aside.classList.remove('active');
      overlay.classList.remove('active');
    });

    document.addEventListener("click", function(e) {
      if (e.target.classList.contains("abrir-form")) {
        document.getElementById("sala_id").value = e.target.dataset.sala;
        document.getElementById("reservaModal").style.display = "flex";
        document.getElementById("salaInfo").innerText =
          "Bloco " + e.target.dataset.bloco + " - Sala " + e.target.dataset.numero;
        verificarDisponibilidade();
      }
    });
    
    document.getElementById("fecharModal").addEventListener("click", () => {
      document.getElementById("reservaModal").style.display = "none";
    });

    function verificarDisponibilidade() {
      const salaId = document.getElementById("sala_id").value;
      const data = document.getElementById("data_reserva").value;
      const periodo = document.getElementById("periodo").value;
      
      if (salaId && data) {
        fetch(`tela-professor.php?ajax=1&menu=verificar_disponibilidade&sala_id=${salaId}&data=${data}`)
          .then(resp => resp.json())
          .then(data => {
            let html = '<h4>Disponibilidade para ' + data.data + ':</h4>';
            html += '<div class="periodos">';
            html += `<span class="periodo ${data.manha ? 'ocupado' : 'livre'}">Manhã: ${data.manha ? 'Ocupada' : 'Livre'}</span>`;
            html += `<span class="periodo ${data.tarde ? 'ocupado' : 'livre'}">Tarde: ${data.tarde ? 'Ocupada' : 'Livre'}</span>`;
            html += `<span class="periodo ${data.noite ? 'ocupado' : 'livre'}">Noite: ${data.noite ? 'Ocupada' : 'Livre'}</span>`;
            html += '</div>';
            document.getElementById("disponibilidade").innerHTML = html;
          });
      }
    }

    document.getElementById("data_reserva").addEventListener("change", verificarDisponibilidade);
    document.getElementById("periodo").addEventListener("change", verificarDisponibilidade);
    
    // 🔔 Sistema de mensagens
    function fecharMensagem() {
      const msg = document.getElementById('feedbackMsg');
      if (msg) {
        msg.style.animation = 'slideOut 0.3s ease-in';
        setTimeout(() => msg.remove(), 300);
      }
    }
    
    // Auto-fechar mensagem após 5 segundos
    if (document.getElementById('feedbackMsg')) {
      setTimeout(fecharMensagem, 5000);
    }

    // Função para alternar entre modo claro e escuro
    function toggleTheme() {
      const html = document.documentElement;
      const currentTheme = html.getAttribute('data-theme');
      const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
      
      html.setAttribute('data-theme', newTheme);
      localStorage.setItem('theme', newTheme);
    }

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

    // Carregar tema ao inicializar a página
    loadTheme();

    // Escutar mudanças na preferência do sistema
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
      if (!localStorage.getItem('theme')) {
        document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
      }
    });
  </script>
  
  <style>
    @keyframes slideOut {
      from {
        transform: translateX(0);
        opacity: 1;
      }
      to {
        transform: translateX(100%);
        opacity: 0;
      }
    }
  </style>
</body>
</html>
