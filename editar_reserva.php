<?php
include 'conexao.php';

if (!isset($_GET['id'])) die("ID inválido.");
$id = intval($_GET['id']);

// Buscar dados da reserva
$stmt = $conn->prepare("SELECT * FROM reservas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$reserva = $res->fetch_assoc();
$stmt->close();

if (!$reserva) die("Reserva não encontrada!");

// Variável para mensagens
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = htmlspecialchars(trim($_POST['nome']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $telefone = preg_replace('/\D/', '', $_POST['telefone']);
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $pessoas = intval($_POST['pessoas']);

    // Validações
    if (strtotime($data) < strtotime(date('Y-m-d'))) {
        $mensagem = "<p class='error'>Data inválida. Escolha uma data futura.</p>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "<p class='error'>Email inválido.</p>";
    } elseif (!preg_match('/^\d{10,11}$/', $telefone)) {
        $mensagem = "<p class='error'>Telefone inválido.</p>";
    } elseif ($pessoas < 1 || $pessoas > 15) {
        $mensagem = "<p class='error'>Número de pessoas inválido.</p>";
    } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora)) {
        $mensagem = "<p class='error'>Hora inválida.</p>";
    } else {
        // Verificar se já existe reserva nesse horário (exceto a atual)
        $verifica = $conn->prepare("SELECT COUNT(*) as total FROM reservas WHERE data_reserva=? AND hora_reserva=? AND id<>?");
        $verifica->bind_param("ssi", $data, $hora, $id);
        $verifica->execute();
        $result = $verifica->get_result()->fetch_assoc();
        $verifica->close();

        if ($result['total'] > 0) {
            $mensagem = "<p class='error'>Já existe uma reserva nesse horário. Escolha outro.</p>";
        } else {
            // Atualizar reserva
            $stmt = $conn->prepare("UPDATE reservas SET nome_cliente=?, email=?, telefone=?, data_reserva=?, hora_reserva=?, num_pessoas=? WHERE id=?");
            $stmt->bind_param("ssssssi", $nome, $email, $telefone, $data, $hora, $pessoas, $id);

            if ($stmt->execute()) {
                $mensagem = "<p class='success'>Reserva atualizada com sucesso!</p>";
                // Atualizar os dados exibidos no formulário
                $reserva['nome_cliente'] = $nome;
                $reserva['email'] = $email;
                $reserva['telefone'] = $telefone;
                $reserva['data_reserva'] = $data;
                $reserva['hora_reserva'] = $hora;
                $reserva['num_pessoas'] = $pessoas;
            } else {
                $mensagem = "<p class='error'>Erro ao atualizar: ".$stmt->error."</p>";
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Editar Reserva</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { background:#111; color:white; font-family: Arial, sans-serif; }
form { max-width:500px; margin:30px auto; background:#222; padding:20px; border-radius:10px; }
label { display:block; margin-top:10px; }
input { width:100%; padding:8px; margin-top:5px; border-radius:5px; border:none; }
button { padding:10px 20px; margin-top:15px; background:#4CAF50; color:white; border:none; border-radius:5px; cursor:pointer; }
button:hover { background:#45a049; }
a.botao-cancelar { display:inline-block; padding:10px 20px; margin-top:15px; background:#f44336; color:white; border-radius:5px; text-decoration:none; margin-left:10px; }
a.botao-cancelar:hover { background:#da190b; }
.success { color:#4CAF50; font-weight:bold; margin-top:10px; }
.error { color:#f44336; font-weight:bold; margin-top:10px; }
</style>
</head>
<body>

<h2 style="text-align:center;">Editar Reserva</h2>

<?php if(!empty($mensagem)) echo "<div style='max-width:500px;margin:0 auto;'>$mensagem</div>"; ?>

<form method="POST">
    <label>Nome:</label>
    <input type="text" name="nome" value="<?= htmlspecialchars($reserva['nome_cliente']); ?>" required>

    <label>Email:</label>
    <input type="email" name="email" value="<?= htmlspecialchars($reserva['email']); ?>" required>

    <label>Telefone:</label>
    <input type="text" name="telefone" value="<?= htmlspecialchars($reserva['telefone']); ?>">

    <label>Data:</label>
    <input type="date" name="data" value="<?= $reserva['data_reserva']; ?>" required>

    <label>Hora:</label>
    <input type="time" name="hora" value="<?= $reserva['hora_reserva']; ?>" required>

    <label>Pessoas:</label>
    <input type="number" name="pessoas" value="<?= $reserva['num_pessoas']; ?>" min="1" max="15" required>

    <button type="submit">Salvar Alterações</button>
    <a href="reserva.php" class="botao-cancelar">Cancelar</a>
</form>

</body>
</html>
