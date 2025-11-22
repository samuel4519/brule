<?php
// Membros:
// Samuel Almeida de Sousa/ RGM: 11251101354

// Configurações do Banco de Dados (Padrão XAMPP)
$servidor = "localhost";
$usuario = "root";
$senha = ""; 
$banco_de_dados = "brule";
$mensagem = ""; // Variável para armazenar a mensagem de sucesso ou erro

// 1. CONEXÃO COM O BANCO DE DADOS (CORREÇÃO: FORA DO IF POST)
// A variável $conn é definida aqui, garantindo que exista para ser fechada no final.
$conn = new mysqli($servidor, $usuario, $senha, $banco_de_dados);

// Verifica a conexão e encerra o script se houver falha
if ($conn->connect_error) {
    die("Falha na conexão com o Banco de Dados: " . $conn->connect_error);
}

// 2. VERIFICAÇÃO E COLETA DE DADOS DO FORMULÁRIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Coleta e sanitiza os dados
    $nome = htmlspecialchars(trim($_POST['nome']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $telefone = htmlspecialchars(trim($_POST['telefone']));
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $pessoas = (int)$_POST['pessoas'];

    // 3. PREPARAÇÃO DA QUERY (USANDO PREPARED STATEMENTS)
    $stmt = $conn->prepare("INSERT INTO reservas (nome_cliente, email, telefone, data_reserva, hora_reserva, num_pessoas) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Liga os parâmetros (tipos: s=string, i=integer)
    $stmt->bind_param("sssssi", $nome, $email, $telefone, $data, $hora, $pessoas);

    // 4. EXECUÇÃO E FEEDBACK
    if ($stmt->execute()) {
        $mensagem = "
            <h2>Reserva Confirmada! 🎉</h2>
            <p>Obrigado, $nome! Sua reserva foi registrada com sucesso.</p>
            <ul>
                <li><strong>Data:</strong> " . date('d/m/Y', strtotime($data)) . "</li>
                <li><strong>Hora:</strong> $hora</li>
                <li><strong>Pessoas:</strong> $pessoas</li>
            </ul>
            <p>Aguardamos você no Sabores da Villa.</p>
            <a href='reserva.html'>Fazer nova reserva</a> | <a href='index.html'>Voltar ao Cardápio</a>
        ";
    } else {
        $mensagem = "
            <h2>Erro na Reserva 🛑</h2>
            <p>Houve um erro ao registrar sua reserva. Tente novamente.</p>
            <p>Detalhes do erro: " . $stmt->error . "</p>
            <a href='reserva.html'>Voltar ao Formulário</a>
        ";
    }

    // Fecha a declaração preparada
    $stmt->close();
    
} else {
    // Caso alguém tente acessar o script diretamente sem o formulário
    $mensagem = "
        <h2>Acesso Inválido</h2>
        <p>Este arquivo deve ser acessado via formulário de reserva.</p>
        <a href='reserva.html'>Ir para a página de Reserva</a>
    ";
}

// 5. FECHAMENTO DA CONEXÃO
// CORREÇÃO: $conn existe aqui, pois foi definida no início do script.
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status da Reserva - Brûlé</title>
    <link rel="stylesheet" href="css/style.css" />
</head>
<body>
    <header class="header-principal">
        <h5 style="text-align: center;">Brûlé</h5>
        <h1>Status da Reserva</h1>
        <hr />
    </header>

    <main>
        <section class="historia-section" style="text-align: center;">
            <?php echo $mensagem; ?>
        </section>
    </main>
    
    <footer class="cardapio-footer">
        <h4>Brûlé</h4>
        <a href="#inicio" class="voltar-inicio">Voltar ao Início</a>
    </footer>
</body>
</html>