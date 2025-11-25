<?php
include '../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $cep = trim($_POST['cep'] ?? '');
    
    // Validações
    if (empty($name) || empty($email) || empty($password) || empty($telefone) || empty($endereco) || empty($cep)) {
        echo "<script>
                alert('❌ Todos os campos são obrigatórios!');
                window.location.href='../cadastro.html';
              </script>";
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>
                alert('❌ Email inválido!');
                window.location.href='../cadastro.html';
              </script>";
        exit;
    }
    
    // Verifica se o email já existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        echo "<script>
                alert('❌ Este email já está cadastrado!');
                window.location.href='../cadastro.html';
              </script>";
        exit;
    }
    
    // Insere o novo usuário
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, telefone, endereco, cep) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $email, $password, $telefone, $endereco, $cep);
    
    if ($stmt->execute()) {
        echo "<script>
                alert('✅ Cadastro realizado com sucesso! Faça login para continuar.');
                window.location.href='../index.html';
              </script>";
    } else {
        echo "<script>
                alert('❌ Erro ao cadastrar. Tente novamente.');
                window.location.href='../cadastro.html';
              </script>";
    }
    
    $stmt->close();
    $conn->close();
}
?>