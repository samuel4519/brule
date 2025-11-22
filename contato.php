<?php
include 'conexao.php';
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = htmlspecialchars(trim($_POST['nome']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $mensagem_texto = htmlspecialchars(trim($_POST['mensagem']));

    $stmt = $conn->prepare("INSERT INTO contato (nome,email,mensagem) VALUES (?,?,?)");
    $stmt->bind_param("sss", $nome,$email,$mensagem_texto);
    if($stmt->execute()){
        $mensagem = "<p class='success'>Mensagem enviada com sucesso!</p>";
    } else {
        $mensagem = "<p class='error'>Erro ao enviar: ".$stmt->error."</p>";
    }
    $stmt->close();
}
$conn->close();
?>
