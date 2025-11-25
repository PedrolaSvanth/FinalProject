<?php
include '../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepara o banco para executar os comandos SQL
    $stmt = $conn->prepare("SELECT id, name, email, password, endereco, cep 
                            FROM users 
                            WHERE email = ?");
    $stmt->bind_param("s", $email); 
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $user = $resultado->fetch_assoc();

        // Verifica se a senha coincide
        if ($password === $user['password']) {
            // Login bem-sucedido - cria a sessão
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_endereco'] = $user['endereco'];
            $_SESSION['user_cep'] = $user['cep'];
            $_SESSION['login_time'] = time();
            
            // Redireciona para o mapa
            header("Location: ../mapa.php");
            exit;

        } else {
            echo "<script> 
                    alert('❌ Email ou senha incorretos.');
                    window.location.href='../index.html';
                  </script>";
            exit;
        }
    } else {
        echo "<script>
                alert('❌ Email não encontrado.');
                window.location.href='../index.html';
              </script>";
        exit;
    }
    
    $stmt->close();
    $conn->close();
}
?>