<?php
// Realizando a conexão com o banco de dados 
$host = 'localhost';
$username = 'root';
$password = 'Pedro147896!'; // Aqui é a senha que você utiliza para entrar no mysql 
$dbname = 'pedros_maps'; // Aqui vai o nome do Banco que você criou 

// Conectar 
$conn = new mysqli($host, $username, $password, $dbname);

// Verificar conexão
if($conn->connect_error){
    die("Erro ao conectar: ".$conn->connect_error);
}

// Configurar charset
$conn->set_charset("utf8mb4");

// Inicia a sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Função para verificar se usuário está logado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Função para redirecionar
function redirect($url) {
    header("Location: " . $url);
    exit();
}
?>