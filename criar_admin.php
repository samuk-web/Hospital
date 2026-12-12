<?php
session_start();

require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/funcoes.php';

$totalAdmins = (int) $pdo->query(
    "SELECT COUNT(*) FROM funcionarios f
       INNER JOIN cargos c ON c.id = f.cargo_id
      WHERE c.perfil = 'admin'"
)->fetchColumn();

$erros   = [];
$criado  = false;
$dados   = [
    'nome' => '', 'sobrenome' => '', 'data_nascimento' => '', 'genero' => '',
    'cpf' => '', 'cns' => '', 'celular' => '', 'email' => '',
];

if ($totalAdmins === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    foreach ($dados as $campo => $valor) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['cpf']     = so_numeros($dados['cpf']);
    $dados['cns']     = so_numeros($dados['cns']);
    $dados['celular'] = so_numeros($dados['celular']);
    $senha            = $_POST['senha'] ?? '';
    $confirmacao      = $_POST['confirmacao'] ?? '';

    if ($dados['nome'] === '' || $dados['sobrenome'] === '') {
        $erros[] = 'Informe o nome e o sobrenome.';
    }
    if (!data_valida($dados['data_nascimento'])) {
        $erros[] = 'Informe uma data de nascimento válida.';
    }
    if (!in_array($dados['genero'], ['Masculino', 'Feminino', 'Outro'], true)) {
        $erros[] = 'Selecione o gênero.';
    }
    if (!cpf_valido($dados['cpf'])) {
        $erros[] = 'CPF inválido.';
    }
    if (strlen($dados['cns']) !== 15) {
        $erros[] = 'O CNS deve ter 15 números.';
    }
    if (strlen($dados['celular']) < 10 || strlen($dados['celular']) > 11) {
        $erros[] = 'Celular deve ter DDD + número (10 ou 11 dígitos).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || strlen($dados['email']) > 32) {
        $erros[] = 'Informe um e-mail válido com até 32 caracteres.';
    }
    if (strlen($senha) < 6 || strlen($senha) > 32) {
        $erros[] = 'A senha deve ter entre 6 e 32 caracteres.';
    }
    if ($senha !== $confirmacao) {
        $erros[] = 'A confirmação da senha não confere.';
    }

    if (!$erros) {
        $cargoAdmin = $pdo->query("SELECT id FROM cargos WHERE perfil = 'admin' ORDER BY id LIMIT 1")->fetchColumn();

        if (!$cargoAdmin) {
            $erros[] = 'Não existe cargo com perfil de administrador. Importe o vidasaude.sql novamente.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO funcionarios
                        (nome, sobrenome, data_nascimento, genero, cpf, cargo_id,
                         cns, celular, email, senha_hash)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $dados['nome'], $dados['sobrenome'], $dados['data_nascimento'],
                    $dados['genero'], $dados['cpf'], $cargoAdmin,
                    $dados['cns'], $dados['celular'], $dados['email'],
                    password_hash($senha, PASSWORD_DEFAULT),
                ]);
                $criado = true;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $erros[] = 'Não foi possível salvar. Verifique se o CPF, CNS ou e-mail já existem.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VidaSaúde | Criar administrador</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="pagina-login">

    <main class="caixa-login caixa-larga">

        <div class="marca-login">
            <h1>VidaSaúde</h1>
            <p>Configuração inicial</p>
        </div>

        <?php if ($criado): ?>

            <p class="alerta alerta-sucesso">Administrador criado com sucesso.</p>
            <p><strong>Importante:</strong> apague o arquivo <code>criar_admin.php</code> da pasta do projeto.</p>
            <p><a href="login.php" class="botao botao-largo">Ir para o login</a></p>

        <?php elseif ($totalAdmins > 0): ?>

            <p class="alerta alerta-erro">Já existe um administrador cadastrado. Esta página foi desativada.</p>
            <p>Apague o arquivo <code>criar_admin.php</code> da pasta do projeto.</p>
            <p><a href="login.php" class="botao botao-largo">Ir para o login</a></p>

        <?php else: ?>

            <h2>Criar o primeiro administrador</h2>

            <?php mostrar_erros($erros); ?>

            <form method="POST" class="grade-form">
                <?= campo_csrf() ?>

                <div class="campo">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" maxlength="80" value="<?= e($dados['nome']) ?>" required>
                </div>
                <div class="campo">
                    <label for="sobrenome">Sobrenome</label>
                    <input type="text" id="sobrenome" name="sobrenome" maxlength="120" value="<?= e($dados['sobrenome']) ?>" required>
                </div>
                <div class="campo">
                    <label for="data_nascimento">Data de nascimento</label>
                    <input type="date" id="data_nascimento" name="data_nascimento" value="<?= e($dados['data_nascimento']) ?>" required>
                </div>
                <div class="campo">
                    <label for="genero">Gênero</label>
                    <select id="genero" name="genero" required>
                        <option value="">Selecione</option>
                        <?php foreach (['Masculino', 'Feminino', 'Outro'] as $g): ?>
                            <option value="<?= $g ?>" <?= $dados['genero'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="cpf">CPF</label>
                    <input type="text" id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00" value="<?= e($dados['cpf']) ?>" required>
                </div>
                <div class="campo">
                    <label for="cns">Cartão Nacional de Saúde (CNS)</label>
                    <input type="text" id="cns" name="cns" maxlength="18" placeholder="15 números" value="<?= e($dados['cns']) ?>" required>
                </div>
                <div class="campo">
                    <label for="celular">Celular</label>
                    <input type="text" id="celular" name="celular" maxlength="15" placeholder="(85) 90000-0000" value="<?= e($dados['celular']) ?>" required>
                </div>
                <div class="campo">
                    <label for="email">E-mail (usado no login)</label>
                    <input type="email" id="email" name="email" maxlength="32" value="<?= e($dados['email']) ?>" required>
                </div>
                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" minlength="6" maxlength="32" required>
                </div>
                <div class="campo">
                    <label for="confirmacao">Confirme a senha</label>
                    <input type="password" id="confirmacao" name="confirmacao" minlength="6" maxlength="32" required>
                </div>

                <div class="acoes campo-inteiro">
                    <button type="submit" class="botao">Criar administrador</button>
                </div>
            </form>

        <?php endif; ?>

    </main>

</body>

</html>
