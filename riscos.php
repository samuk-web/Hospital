<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$erros = [];
$dados = ['id' => 0, 'descricao' => '', 'prioridade' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id']         = (int) ($_POST['id'] ?? 0);
    $dados['descricao']  = trim($_POST['descricao'] ?? '');
    $dados['prioridade'] = (int) ($_POST['prioridade'] ?? 0);

    if ($dados['descricao'] === '') {
        $erros[] = 'Informe a descrição do risco.';
    }
    if ($dados['prioridade'] < 1 || $dados['prioridade'] > 9) {
        $erros[] = 'A prioridade deve ser um número de 1 a 9.';
    }

    if (!$erros) {
        try {
            if ($dados['id'] > 0) {
                $stmt = $pdo->prepare("UPDATE riscos SET descricao = ?, prioridade = ? WHERE id = ?");
                $stmt->execute([$dados['descricao'], $dados['prioridade'], $dados['id']]);
                definir_mensagem('sucesso', 'Risco atualizado com sucesso.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO riscos (descricao, prioridade) VALUES (?, ?)");
                $stmt->execute([$dados['descricao'], $dados['prioridade']]);
                definir_mensagem('sucesso', 'Risco cadastrado com sucesso.');
            }
            redirecionar('riscos.php');

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Já existe um risco com essa descrição.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o risco.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare("SELECT id, descricao, prioridade FROM riscos WHERE id = ?");
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare("SELECT id, descricao, prioridade FROM riscos WHERE descricao LIKE ? ORDER BY prioridade, descricao");
$stmt->execute(['%' . $busca . '%']);
$riscos = $stmt->fetchAll();

$titulo = 'Riscos';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar risco' : 'Novo risco' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="riscos.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo">
            <label for="descricao">Descrição do risco</label>
            <input type="text" id="descricao" name="descricao" maxlength="50" value="<?= e($dados['descricao']) ?>" required>
        </div>

        <div class="campo">
            <label for="prioridade">Prioridade <span class="dica">(1 = mais urgente)</span></label>
            <input type="number" id="prioridade" name="prioridade" min="1" max="9" value="<?= e($dados['prioridade']) ?>" required>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="riscos.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Riscos cadastrados</h2>

    <form method="GET" action="riscos.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por descrição" value="<?= e($busca) ?>">
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Prioridade</th>
                    <th>Descrição</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($riscos as $r): ?>
                    <tr>
                        <td><?= (int) $r['prioridade'] ?></td>
                        <td><span class="<?= classe_risco($r['prioridade']) ?>"><?= e($r['descricao']) ?></span></td>
                        <td><a href="riscos.php?editar=<?= (int) $r['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$riscos): ?>
                    <tr><td colspan="3" class="vazio">Nenhum risco encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
