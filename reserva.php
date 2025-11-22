<?php
include 'conexao.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

$mensagem = "";

// Função de mensagens
function mensagem($texto, $tipo="success") {
    return "<p class='$tipo'>$texto</p>";
}

// ------------------- FORMULÁRIO DE RESERVA -------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['acao']) && $_POST['acao']=="nova") {

    $nome = htmlspecialchars(trim($_POST['nome']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $telefone = preg_replace('/\D/', '', $_POST['telefone']);
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $pessoas = filter_var($_POST['pessoas'], FILTER_VALIDATE_INT, ["options"=>["min_range"=>1,"max_range"=>15]]);

    if (strtotime($data) < strtotime(date('Y-m-d'))) {
        $mensagem = mensagem("Data inválida. Escolha uma data futura.", "error");
    } elseif (!$pessoas) {
        $mensagem = mensagem("Número de pessoas inválido.", "error");
    } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) {
        $mensagem = mensagem("Email inválido.", "error");
    } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$hora)) {
        $mensagem = mensagem("Hora inválida. Use HH:MM.", "error");
    } else {
        // Verifica duplicidade
        $verifica = $conn->prepare("SELECT COUNT(*) as total FROM reservas WHERE data_reserva=? AND hora_reserva=?");
        $verifica->bind_param("ss",$data,$hora);
        $verifica->execute();
        $result = $verifica->get_result()->fetch_assoc();
        $verifica->close();

        if ($result['total']>0) {
            $mensagem = mensagem("Já existe uma reserva nesse horário. Escolha outro.", "error");
        } else {
            $stmt = $conn->prepare("INSERT INTO reservas (nome_cliente,email,telefone,data_reserva,hora_reserva,num_pessoas) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("sssssi",$nome,$email,$telefone,$data,$hora,$pessoas);
            if ($stmt->execute()) {
                $mensagem = "
                <h2>Reserva Confirmada!</h2>
                <p>Obrigado, <strong>$nome</strong>! Sua reserva foi registrada com sucesso.</p>
                <ul>
                    <li><strong>Data:</strong> ".date('d/m/Y',strtotime($data))."</li>
                    <li><strong>Hora:</strong> $hora</li>
                    <li><strong>Pessoas:</strong> $pessoas</li>
                </ul>
                ";
            } else {
                $mensagem = mensagem("Erro na reserva: ".$stmt->error,"error");
            }
            $stmt->close();
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg']=="excluido") $mensagem = mensagem("Reserva excluída com sucesso!","success");
    if ($_GET['msg']=="editado") $mensagem = mensagem("Reserva atualizada com sucesso!","success");
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reservas - Brûlé</title>
<link rel="stylesheet" href="css/style.css">
<style>

.reserva-container { max-width:900px; margin:0 auto; display:none; }
.reserva-container table { width:100%; border-collapse:collapse; color:white; }
.reserva-container th, .reserva-container td { border:1px solid #333; padding:8px; text-align:center; }
.reserva-container th { background:#333; }
.botao-toggle { display:block; margin:20px auto; padding:10px 20px; background:#2196F3; color:white; border:none; border-radius:5px; cursor:pointer; }
.botao-toggle:hover { background:#1976D2; }
</style>
</head>
<body>
<!-- ===== HEADER  ===== -->
<header style="text-align:center; margin:20px 0;">
    <img src="Img/logo.png" alt="Logo Brûlé" width="120">
    <h1>Brûlé - Reservas</h1>
</header>

<!-- ===== MENU ===== -->
<nav class="cardapio-nav" style="text-align:center; margin-bottom:20px;">
    <a href="index.html">Cardápio</a> |
    <a href="Mais sobre nós.html">História</a> |
    <a href="Galeria.html">Galeria</a> |
    <a href="contato.html">Contato</a>
</nav>

<!-- ===== FORMULÁRIO DE RESERVA ===== -->
<main>
<div style="max-width:500px; margin:0 auto;">
    <?php if($mensagem!="") echo $mensagem; ?>
    <form method="POST" class="form-reserva">
        <h2>Faça sua reserva</h2>
        <input type="hidden" name="acao" value="nova">
        <label>Nome:</label><input type="text" name="nome" required>
        <label>Email:</label><input type="email" name="email" required>
        <label>Telefone:</label><input type="tel" name="telefone">
        <label>Data:</label><input type="date" name="data" required>
        <label>Hora:</label><input type="time" name="hora" required>
        <label>Pessoas:</label><input type="number" name="pessoas" min="1" max="15" required>
        <button type="submit" class="botao-confirmar">Confirmar Reserva</button>
    </form>

    <!-- BOTÃO GERENCIAR -->
    <button class="botao-toggle" id="btnToggleReservas">Gerenciar Reservas</button>

    <!-- TABELA DE RESERVAS -->
    <div class="reserva-container" id="reservaContainer">
    <?php
    $sql = "SELECT * FROM reservas ORDER BY id DESC";
    $res = $conn->query($sql);
    if($res->num_rows>0): ?>
        <table>
            <tr>
                <th>ID</th><th>Nome</th><th>Email</th><th>Telefone</th><th>Data</th><th>Hora</th><th>Pessoas</th><th>Ações</th>
            </tr>
            <?php while($row = $res->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id']; ?></td>
                <td><?= $row['nome_cliente']; ?></td>
                <td><?= $row['email']; ?></td>
                <td><?= $row['telefone']; ?></td>
                <td><?= date('d/m/Y',strtotime($row['data_reserva'])); ?></td>
                <td><?= $row['hora_reserva']; ?></td>
                <td><?= $row['num_pessoas']; ?></td>
                <td>
                    <a href="editar_reserva.php?id=<?= $row['id']; ?>" style="color:yellow;">Editar</a> |
                    <a href="excluir_reserva.php?id=<?= $row['id']; ?>" style="color:red;" onclick="return confirm('Tem certeza?');">Excluir</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p style="text-align:center;">Nenhuma reserva encontrada.</p>
    <?php endif; ?>
    </div>
</div>
</main>

<!-- ===== RODAPÉ ===== -->
<footer class="cardapio-footer" style="text-align:center; margin-top:50px; color:white;">
    <h4>Brûlé</h4>
    <a href="index.html" class="voltar-inicio">Voltar ao Início</a>
</footer>

<script>
// Toggle tabela de reservas
const btn = document.getElementById("btnToggleReservas");
const container = document.getElementById("reservaContainer");
btn.addEventListener("click",()=>{
    if(container.style.display==="none"||container.style.display==="") {
        container.style.display="block";
        btn.textContent="Ocultar Reservas";
    } else {
        container.style.display="none";
        btn.textContent="Gerenciar Reservas";
    }
});
</script>
</body>
</html>
<?php $conn->close(); ?>
