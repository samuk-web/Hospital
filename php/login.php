<?php
session_start();

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

function falhar_login($mensagem, $email)
{
    $_SESSION['erro_login']  = $mensagem;
    $_SESSION['email_login'] = $email;
    header('Location: ../login.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === ''
    || strlen($email) > 32 || strlen($senha) > 32) {
    falhar_login('Preencha o e-mail e a senha corretamente.', $email);
}

try {

    $sql = "SELECT f.id, f.nome, f.senha_hash, c.perfil
              FROM funcionarios f
              INNER JOIN cargos c ON c.id = f.cargo_id
             WHERE f.email = ? AND f.status = 'ativo'
             LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senha_hash'])) {

        session_regenerate_id(true);

        $_SESSION['usuario_id']     = $usuario['id'];
        $_SESSION['usuario_nome']   = $usuario['nome'];
        $_SESSION['usuario_perfil'] = $usuario['perfil'];
        $_SESSION['ultimo_acesso']  = time();

        header('Location: ../index.php');
        exit;
    }

    falhar_login('E-mail ou senha inválidos, ou acesso desativado.', $email);

} catch (PDOException $e) {

    error_log($e->getMessage());
    falhar_login('Ocorreu um erro ao realizar o login. Tente novamente.', $email);
}
