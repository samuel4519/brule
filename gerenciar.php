<?php
include 'conexao.php';

// Define ação
$acao = $_GET['acao'] ?? 'listar';

// ------------------ CADASTRAR ------------------
if ($acao == "cadastrar" && $_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $mensagem = trim($_POST['mensagem']);

    $stmt = $conn->prepare("INSERT INTO contato (nome,email,mensagem) VALUES (?,?,?)");
    $stmt->bind_param("sss", $nome, $email, $mensagem);
    $stmt->execute();
    $stmt->close();

    header("Location: gerenciar.php?acao=listar");
    exit;
}

// ------------------ EXCLUIR ------------------
if ($acao == "excluir" && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM contato WHERE id=$id");
    header("Location: gerenciar.php?acao=listar");
    exit;
}

// ------------------ EDITAR (SALVAR) ------------------
if ($acao == "salvar_edicao" && $_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id']);
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $mensagem = trim($_POST['mensagem']);

    $stmt = $conn->prepare("UPDATE contato SET nome=?, email=?, mensagem=? WHERE id=?");
    $stmt->bind_param("sssi", $nome, $email, $mensagem, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: gerenciar.php?acao=listar");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Gerenciar Contatos</title>
<style>
body { background:#111; color:white; font-family:Arial; padding:20px; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
table tr:nth-child(even){ background:#222; }
table td, table th { padding:12px; border-bottom:1px solid #444; }
a { color:#0fc; text-decoration:none; }
input, textarea {
    width:100%; padding:10px; margin:8px 0; border:none; border-radius:4px;
}
button {
    background:#0fc; color:black; padding:10px 18px;
    border:none; border-radius:4px; cursor:pointer;
}
</style>
</head>
<body>

<?php
// ------------------ FORM EDITAR ------------------
if ($acao == "editar" && isset($_GET['id'])):
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT * FROM contato WHERE id=$id");
    $dado = $res->fetch_assoc();
?>
<h2>Editar Cadastro</h2>
<form method="POST" action="gerenciar.php?acao=salvar_edicao">
    <input type="hidden" name="id" value="<?= $dado['id'] ?>">
    <input type="text" name="nome" value="<?= $dado['nome'] ?>" required>
    <input type="email" name="email" value="<?= $dado['email'] ?>" required>
    <textarea name="mensagem" required><?= $dado['mensagem'] ?></textarea>
    <button type="submit">Salvar alterações</button>
</form>

<a href="gerenciar.php?acao=listar">⬅ Voltar</a>

<?php
exit;
endif;
?>

<!-- ------------------ CADASTRAR FORM ------------------ -->
<?php if ($acao == "cadastrar"): ?>
<h2>Cadastrar Novo</h2>

<form method="POST" action="gerenciar.php?acao=cadastrar">
    <input type="text" name="nome" placeholder="Nome" required>
    <input type="email" name="email" placeholder="E-mail" required>
    <textarea name="mensagem" placeholder="Mensagem" required></textarea>
    <button type="submit">Cadastrar</button>
</form>

<a href="gerenciar.php?acao=listar">⬅ Voltar</a>

<?php exit; endif; ?>

<!-- ------------------ LISTAR ------------------ -->
<h2>Lista de Contatos</h2>
<a href="gerenciar.php?acao=cadastrar">➕ Cadastrar Novo</a>

<table>
    <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Email</th>
        <th>Mensagem</th>
        <th>Ações</th>
    </tr>

<?php
$res = $conn->query("SELECT * FROM contato ORDER BY id DESC");
if ($res->num_rows > 0):
while ($row = $res->fetch_assoc()):
?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['nome'] ?></td>
    <td><?= $row['email'] ?></td>
    <td><?= $row['mensagem'] ?></td>
    <td>
        <a href="gerenciar.php?acao=editar&id=<?= $row['id'] ?>">✏ Editar</a> |
        <a href="gerenciar.php?acao=excluir&id=<?= $row['id'] ?>" onclick="return confirm('Tem certeza que deseja excluir?')">🗑 Excluir</a>
    </td>
</tr>
<?php endwhile; endif; ?>

</table>

</body>
</html>
