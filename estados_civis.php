<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$erros = [];
$dados = ['id' => 0, 'descricao' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id']        = (int) ($_POST['id'] ?? 0);
    $dados['descricao'] = trim($_POST['descricao'] ?? '');

    if ($dados['descricao'] === '') {
        $erros[] = 'Informe a descrição do estado civil.';
    }

    if (!$erros) {
        try {
            if ($dados['id'] > 0) {
                $stmt = $pdo->prepare("UPDATE estados_civis SET descricao = ? WHERE id = ?");
                $stmt->execute([$dados['descricao'], $dados['id']]);
                definir_mensagem('sucesso', 'Estado civil atualizado com sucesso.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO estados_civis (descricao) VALUES (?)");
                $stmt->execute([$dados['descricao']]);
                definir_mensagem('sucesso', 'Estado civil cadastrado com sucesso.');
            }
            redirecionar('estados_civis.php');

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Esse estado civil já está cadastrado.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o estado civil.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare("SELECT id, descricao FROM estados_civis WHERE id = ?");
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare("SELECT id, descricao FROM estados_civis WHERE descricao LIKE ? ORDER BY descricao");
$stmt->execute(['%' . $busca . '%']);
$lista = $stmt->fetchAll();

$titulo = 'Estados civis';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar estado civil' : 'Novo estado civil' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="estados_civis.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo">
            <label for="descricao">Descrição do estado civil</label>
            <input type="text" id="descricao" name="descricao" maxlength="50" value="<?= e($dados['descricao']) ?>" required>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="estados_civis.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Estados civis cadastrados</h2>

    <form method="GET" action="estados_civis.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por descrição" value="<?= e($busca) ?>">
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Descrição</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista as $item): ?>
                    <tr>
                        <td><?= e($item['descricao']) ?></td>
                        <td><a href="estados_civis.php?editar=<?= (int) $item['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lista): ?>
                    <tr><td colspan="2" class="vazio">Nenhum estado civil encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
