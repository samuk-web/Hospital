<?php
session_start();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = $_SESSION['erro_login'] ?? '';
unset($_SESSION['erro_login']);

$emailAnterior = $_SESSION['email_login'] ?? '';
unset($_SESSION['email_login']);

$temLogo = file_exists(__DIR__ . '/img/logo.svg');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>VidaSaúde | Login</title>

    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="pagina-login">

    <main class="caixa-login">

        <div class="marca-login">
            <?php if ($temLogo): ?>
                <img src="img/logo.svg" alt="Logotipo VidaSaúde">
            <?php endif; ?>
            <h1>VidaSaúde</h1>
            <p>Sistema de Gerenciamento de Atendimentos</p>
        </div>

        <h2>Acesso ao sistema</h2>
        <p class="dica" style="margin-top:-10px; margin-bottom:18px;">Entre com suas credenciais institucionais para continuar.</p>

        <?php if ($erro): ?>
            <p class="alerta alerta-erro"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form action="php/login.php" method="POST">

            <div class="campo">
                <label for="email">E-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="32"
                    value="<?= htmlspecialchars($emailAnterior, ENT_QUOTES, 'UTF-8') ?>"
                    class="<?= $erro ? 'campo-erro' : '' ?>"
                    required
                    autofocus
                >
            </div>

            <div class="campo">
                <label for="senha">Senha</label>
                <input
                    type="password"
                    id="senha"
                    name="senha"
                    maxlength="32"
                    class="<?= $erro ? 'campo-erro' : '' ?>"
                    required
                >
            </div>

            <button type="submit" class="botao botao-largo">Entrar</button>

        </form>

        <p class="nota-login">Acesso restrito a funcionários cadastrados pelo administrador.</p>

    </main>

</body>

</html>
