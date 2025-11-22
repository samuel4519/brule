<?php
include 'conexao.php';

if(!isset($_GET['id'])) die("ID inválido.");
$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM reservas WHERE id=?");
$stmt->bind_param("i", $id);
if($stmt->execute()) header("Location: reserva.php?msg=excluido");
else echo "Erro ao excluir: ".$stmt->error;

$stmt->close();
$conn->close();
?>
