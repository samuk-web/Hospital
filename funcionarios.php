<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$generos = ['Masculino', 'Feminino', 'Outro'];
$erros   = [];
$dados   = [
    'id' => 0, 'nome' => '', 'sobrenome' => '', 'data_nascimento' => '', 'genero' => '',
    'cpf' => '', 'cargo_id' => 0, 'numero_conselho' => '', 'cns' => '',
    'celular' => '', 'email' => '', 'status' => 'ativo',
];

$cargos = $pdo->query("SELECT id, nome FROM cargos ORDER BY nome")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'status') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id === (int) $_SESSION['usuario_id']) {
            definir_mensagem('erro', 'Você não pode desativar o seu próprio acesso.');
        } else {
            $stmt = $pdo->prepare(
                "UPDATE funcionarios
                    SET status = CASE WHEN status = 'ativo' THEN 'inativo' ELSE 'ativo' END
                  WHERE id = ?"
            );
            $stmt->execute([$id]);
            definir_mensagem('sucesso', 'Status do funcionário alterado.');
        }
        redirecionar('funcionarios.php');
    }

    $dados['id'] = (int) ($_POST['id'] ?? 0);
    foreach (['nome', 'sobrenome', 'data_nascimento', 'genero', 'numero_conselho', 'email'] as $campo) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['cpf']      = so_numeros($_POST['cpf'] ?? '');
    $dados['cns']      = so_numeros($_POST['cns'] ?? '');
    $dados['celular']  = so_numeros($_POST['celular'] ?? '');
    $dados['cargo_id'] = (int) ($_POST['cargo_id'] ?? 0);
    $dados['status']   = ($_POST['status'] ?? 'ativo') === 'inativo' ? 'inativo' : 'ativo';
    $senha             = $_POST['senha'] ?? '';

    if ($dados['nome'] === '' || $dados['sobrenome'] === '') {
        $erros[] = 'Informe o nome e o sobrenome.';
    }
    if (!data_valida($dados['data_nascimento']) || $dados['data_nascimento'] >= date('Y-m-d')) {
        $erros[] = 'Informe uma data de nascimento válida.';
    }
    if (!in_array($dados['genero'], $generos, true)) {
        $erros[] = 'Selecione o gênero.';
    }
    if (!cpf_valido($dados['cpf'])) {
        $erros[] = 'CPF inválido.';
    }
    if ($dados['cargo_id'] <= 0) {
        $erros[] = 'Selecione o cargo.';
    }
    if (strlen($dados['cns']) !== 15) {
        $erros[] = 'O CNS deve ter 15 números.';
    }
    if (strlen($dados['celular']) < 10 || strlen($dados['celular']) > 11) {
        $erros[] = 'Celular deve ter DDD + número (10 ou 11 dígitos).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || strlen($dados['email']) > 32) {
        $erros[] = 'Informe um e-mail válido com até 32 caracteres (limite do login).';
    }
    if ($dados['id'] === 0 || $senha !== '') {
        if (strlen($senha) < 6 || strlen($senha) > 32) {
            $erros[] = 'A senha deve ter entre 6 e 32 caracteres.';
        }
    }
    if ($dados['id'] === (int) $_SESSION['usuario_id'] && $dados['status'] === 'inativo') {
        $erros[] = 'Você não pode desativar o seu próprio acesso.';
    }

    if (!$erros) {
        $conselho = $dados['numero_conselho'] === '' ? null : $dados['numero_conselho'];

        try {
            if ($dados['id'] > 0) {

                $sql = "UPDATE funcionarios SET
                            nome = ?, sobrenome = ?, data_nascimento = ?, genero = ?, cpf = ?,
                            cargo_id = ?, numero_conselho = ?, cns = ?, celular = ?, email = ?, status = ?";
                $parametros = [
                    $dados['nome'], $dados['sobrenome'], $dados['data_nascimento'], $dados['genero'],
                    $dados['cpf'], $dados['cargo_id'], $conselho, $dados['cns'], $dados['celular'],
                    $dados['email'], $dados['status'],
                ];

                if ($senha !== '') {
                    $sql .= ", senha_hash = ?";
                    $parametros[] = password_hash($senha, PASSWORD_DEFAULT);
                }

                $sql .= " WHERE id = ?";
                $parametros[] = $dados['id'];

                $pdo->prepare($sql)->execute($parametros);
                definir_mensagem('sucesso', 'Funcionário atualizado com sucesso.');

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO funcionarios
                        (nome, sobrenome, data_nascimento, genero, cpf, cargo_id, numero_conselho,
                         cns, celular, email, senha_hash, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $dados['nome'], $dados['sobrenome'], $dados['data_nascimento'], $dados['genero'],
                    $dados['cpf'], $dados['cargo_id'], $conselho, $dados['cns'], $dados['celular'],
                    $dados['email'], password_hash($senha, PASSWORD_DEFAULT), $dados['status'],
                ]);
                definir_mensagem('sucesso', 'Funcionário cadastrado com sucesso.');
            }

            redirecionar('funcionarios.php');

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Já existe um funcionário com esse CPF, CNS ou e-mail.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o funcionário.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare(
        "SELECT id, nome, sobrenome, data_nascimento, genero, cpf, cargo_id, numero_conselho,
                cns, celular, email, status
           FROM funcionarios WHERE id = ?"
    );
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca      = trim($_GET['busca'] ?? '');
$buscaCpf   = so_numeros($busca);

$sql = "SELECT f.id, f.nome, f.sobrenome, f.cpf, f.email, f.celular, f.status,
               f.data_cadastro, c.nome AS cargo
          FROM funcionarios f
          INNER JOIN cargos c ON c.id = f.cargo_id
         WHERE CONCAT(f.nome, ' ', f.sobrenome) LIKE ? OR f.email LIKE ?";
$parametros = ['%' . $busca . '%', '%' . $busca . '%'];

if ($buscaCpf !== '') {
    $sql .= " OR f.cpf LIKE ?";
    $parametros[] = $buscaCpf . '%';
}
$sql .= " ORDER BY f.nome, f.sobrenome";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$funcionarios = $stmt->fetchAll();

$titulo = 'Funcionários';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar funcionário' : 'Novo funcionário' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="funcionarios.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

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
                <?php foreach ($generos as $g): ?>
                    <option value="<?= $g ?>" <?= $dados['genero'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="cpf">CPF</label>
            <input type="text" id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00"
                   value="<?= e(formatar_cpf($dados['cpf'])) ?>" required>
        </div>
        <div class="campo">
            <label for="cargo_id">Cargo</label>
            <select id="cargo_id" name="cargo_id" required>
                <option value="">Selecione</option>
                <?php foreach ($cargos as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $dados['cargo_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="numero_conselho">Número do conselho <span class="dica">(CRM, COREN... deixe vazio se não tiver)</span></label>
            <input type="text" id="numero_conselho" name="numero_conselho" maxlength="20" value="<?= e($dados['numero_conselho']) ?>">
        </div>
        <div class="campo">
            <label for="cns">Cartão Nacional de Saúde (CNS)</label>
            <input type="text" id="cns" name="cns" maxlength="18" placeholder="15 números" value="<?= e($dados['cns']) ?>" required>
        </div>

        <div class="campo">
            <label for="celular">Celular</label>
            <input type="text" id="celular" name="celular" maxlength="15" placeholder="(85) 90000-0000"
                   value="<?= e(formatar_telefone($dados['celular'])) ?>" required>
        </div>
        <div class="campo">
            <label for="email">E-mail <span class="dica">(usado no login, até 32 caracteres)</span></label>
            <input type="email" id="email" name="email" maxlength="32" value="<?= e($dados['email']) ?>" required>
        </div>

        <div class="campo">
            <label for="senha">Senha <?= $dados['id'] ? '<span class="dica">(deixe em branco para manter a atual)</span>' : '' ?></label>
            <input type="password" id="senha" name="senha" minlength="6" maxlength="32" <?= $dados['id'] ? '' : 'required' ?>>
        </div>
        <div class="campo">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="ativo" <?= $dados['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
            </select>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="funcionarios.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Funcionários cadastrados</h2>

    <form method="GET" action="funcionarios.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por nome, CPF ou e-mail" value="<?= e($busca) ?>">
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>CPF</th>
                    <th>Cargo</th>
                    <th>E-mail</th>
                    <th>Cadastro</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($funcionarios as $f): ?>
                    <tr>
                        <td><?= e($f['nome'] . ' ' . $f['sobrenome']) ?></td>
                        <td><?= e(formatar_cpf($f['cpf'])) ?></td>
                        <td><?= e($f['cargo']) ?></td>
                        <td><?= e($f['email']) ?></td>
                        <td><?= e(data_br($f['data_cadastro'])) ?></td>
                        <td><span class="etiqueta status-<?= e($f['status']) ?>"><?= $f['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?></span></td>
                        <td>
                            <a href="funcionarios.php?editar=<?= (int) $f['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a>

                            <?php if ((int) $f['id'] !== (int) $_SESSION['usuario_id']): ?>
                                <form method="POST" action="funcionarios.php" class="form-inline">
                                    <?= campo_csrf() ?>
                                    <input type="hidden" name="acao" value="status">
                                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                    <button type="submit" class="botao botao-pequeno <?= $f['status'] === 'ativo' ? 'botao-perigo' : '' ?>">
                                        <?= $f['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$funcionarios): ?>
                    <tr><td colspan="7" class="vazio">Nenhum funcionário encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
