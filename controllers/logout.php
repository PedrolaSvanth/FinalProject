
<?php
include '../config/conexao.php';

// Destrói todas as variáveis de sessão
$_SESSION = array();

// Destrói a sessão
session_destroy();

// Redireciona para a página de login
header("Location: ../index.html");
exit();
?>