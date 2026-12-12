<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$erros = [];
$dados = ['id' => 0, 'nome' => '', 'sigla' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id']    = (int) ($_POST['id'] ?? 0);
    $dados['nome']  = trim($_POST['nome'] ?? '');
    $dados['sigla'] = strtoupper(trim($_POST['sigla'] ?? ''));

    if ($dados['nome'] === '') {
        $erros[] = 'Informe o nome do estado.';
    }
    if (!preg_match('/^[A-Z]{2}$/', $dados['sigla'])) {
        $erros[] = 'A sigla deve ter 2 letras (ex.: CE).';
    }

    if (!$erros) {
        try {
            if ($dados['id'] > 0) {
                $stmt = $pdo->prepare("UPDATE estados SET nome = ?, sigla = ? WHERE id = ?");
                $stmt->execute([$dados['nome'], $dados['sigla'], $dados['id']]);
                definir_mensagem('sucesso', 'Estado atualizado com sucesso.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO estados (nome, sigla) VALUES (?, ?)");
                $stmt->execute([$dados['nome'], $dados['sigla']]);
                definir_mensagem('sucesso', 'Estado cadastrado com sucesso.');
            }
            redirecionar('estados.php');

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Já existe um estado com esse nome ou sigla.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o estado.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare("SELECT id, nome, sigla FROM estados WHERE id = ?");
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare(
    "SELECT e.id, e.nome, e.sigla,
            (SELECT COUNT(*) FROM cidades c WHERE c.estado_id = e.id) AS total_cidades
       FROM estados e
      WHERE e.nome LIKE ? OR e.sigla LIKE ?
      ORDER BY e.nome"
);
$stmt->execute(['%' . $busca . '%', '%' . $busca . '%']);
$estados = $stmt->fetchAll();

$titulo = 'Estados';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar estado' : 'Novo estado' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="estados.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo">
            <label for="nome">Nome do estado</label>
            <input type="text" id="nome" name="nome" maxlength="50" value="<?= e($dados['nome']) ?>" required>
        </div>

        <div class="campo">
            <label for="sigla">Sigla (UF)</label>
            <input type="text" id="sigla" name="sigla" maxlength="2" value="<?= e($dados['sigla']) ?>" required>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="estados.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Estados cadastrados</h2>

    <form method="GET" action="estados.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por nome ou sigla" value="<?= e($busca) ?>">
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Sigla</th>
                    <th>Nome</th>
                    <th>Cidades</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estados as $uf): ?>
                    <tr>
                        <td><?= e($uf['sigla']) ?></td>
                        <td><?= e($uf['nome']) ?></td>
                        <td><?= (int) $uf['total_cidades'] ?></td>
                        <td><a href="estados.php?editar=<?= (int) $uf['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$estados): ?>
                    <tr><td colspan="4" class="vazio">Nenhum estado encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
