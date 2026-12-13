<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$perfis = ['admin', 'recepcionista', 'enfermeiro', 'medico'];
$erros  = [];
$dados  = ['id' => 0, 'nome' => '', 'perfil' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id']     = (int) ($_POST['id'] ?? 0);
    $dados['nome']   = trim($_POST['nome'] ?? '');
    $dados['perfil'] = $_POST['perfil'] ?? '';

    if ($dados['nome'] === '') {
        $erros[] = 'Informe o nome do cargo.';
    }
    if (!in_array($dados['perfil'], $perfis, true)) {
        $erros[] = 'Selecione o perfil de acesso.';
    }

    if (!$erros) {
        try {
            if ($dados['id'] > 0) {
                $stmt = $pdo->prepare("UPDATE cargos SET nome = ?, perfil = ? WHERE id = ?");
                $stmt->execute([$dados['nome'], $dados['perfil'], $dados['id']]);
                definir_mensagem('sucesso', 'Cargo atualizado com sucesso.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO cargos (nome, perfil) VALUES (?, ?)");
                $stmt->execute([$dados['nome'], $dados['perfil']]);
                definir_mensagem('sucesso', 'Cargo cadastrado com sucesso.');
            }
            redirecionar('cargos.php');

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Já existe um cargo com esse nome.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o cargo.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare("SELECT id, nome, perfil FROM cargos WHERE id = ?");
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca = trim($_GET['busca'] ?? '');

$stmt = $pdo->prepare(
    "SELECT c.id, c.nome, c.perfil,
            (SELECT COUNT(*) FROM funcionarios f WHERE f.cargo_id = c.id) AS total
       FROM cargos c
      WHERE c.nome LIKE ?
      ORDER BY c.nome"
);
$stmt->execute(['%' . $busca . '%']);
$cargos = $stmt->fetchAll();

$titulo = 'Cargos';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar cargo' : 'Novo cargo' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="cargos.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo">
            <label for="nome">Nome do cargo</label>
            <input type="text" id="nome" name="nome" maxlength="80" value="<?= e($dados['nome']) ?>" required>
        </div>

        <div class="campo">
            <label for="perfil">Perfil de acesso <span class="dica">(o que este cargo pode usar no sistema)</span></label>
            <select id="perfil" name="perfil" required>
                <option value="">Selecione</option>
                <?php foreach ($perfis as $p): ?>
                    <option value="<?= $p ?>" <?= $dados['perfil'] === $p ? 'selected' : '' ?>><?= e(nome_perfil($p)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="cargos.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Cargos cadastrados</h2>

    <form method="GET" action="cargos.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por nome" value="<?= e($busca) ?>">
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Perfil de acesso</th>
                    <th>Funcionários</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cargos as $c): ?>
                    <tr>
                        <td><?= e($c['nome']) ?></td>
                        <td><?= e(nome_perfil($c['perfil'])) ?></td>
                        <td><?= (int) $c['total'] ?></td>
                        <td><a href="cargos.php?editar=<?= (int) $c['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$cargos): ?>
                    <tr><td colspan="4" class="vazio">Nenhum cargo encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
