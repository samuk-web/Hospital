<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['admin']);

$erros = [];
$dados = ['id' => 0, 'nome' => '', 'estado_id' => 0];

$estados = $pdo->query("SELECT id, nome, sigla FROM estados ORDER BY nome")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id']        = (int) ($_POST['id'] ?? 0);
    $dados['nome']      = trim($_POST['nome'] ?? '');
    $dados['estado_id'] = (int) ($_POST['estado_id'] ?? 0);

    if ($dados['nome'] === '') {
        $erros[] = 'Informe o nome da cidade.';
    }
    if ($dados['estado_id'] <= 0) {
        $erros[] = 'Selecione o estado.';
    }

    if (!$erros) {
        try {
            if ($dados['id'] > 0) {
                $stmt = $pdo->prepare("UPDATE cidades SET nome = ?, estado_id = ? WHERE id = ?");
                $stmt->execute([$dados['nome'], $dados['estado_id'], $dados['id']]);
                definir_mensagem('sucesso', 'Cidade atualizada com sucesso.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO cidades (nome, estado_id) VALUES (?, ?)");
                $stmt->execute([$dados['nome'], $dados['estado_id']]);
                definir_mensagem('sucesso', 'Cidade cadastrada com sucesso.');
            }
            redirecionar('cidades.php');

        } catch (PDOException $e) {
            $codigo = $e->errorInfo[1] ?? 0;
            if ($codigo == 1062) {
                $erros[] = 'Essa cidade já está cadastrada nesse estado.';
            } elseif ($codigo == 1452) {
                $erros[] = 'Estado inválido.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar a cidade.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare("SELECT id, nome, estado_id FROM cidades WHERE id = ?");
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca        = trim($_GET['busca'] ?? '');
$filtroEstado = (int) ($_GET['uf'] ?? 0);

$sql = "SELECT c.id, c.nome, e.sigla, e.nome AS estado
          FROM cidades c
          INNER JOIN estados e ON e.id = c.estado_id
         WHERE c.nome LIKE ?";
$parametros = ['%' . $busca . '%'];

if ($filtroEstado > 0) {
    $sql .= " AND c.estado_id = ?";
    $parametros[] = $filtroEstado;
}
$sql .= " ORDER BY e.sigla, c.nome";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$cidades = $stmt->fetchAll();

$titulo = 'Cidades';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2><?= $dados['id'] ? 'Editar cidade' : 'Nova cidade' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="cidades.php" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo">
            <label for="nome">Nome da cidade</label>
            <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($dados['nome']) ?>" required>
        </div>

        <div class="campo">
            <label for="estado_id">Estado</label>
            <select id="estado_id" name="estado_id" required>
                <option value="">Selecione</option>
                <?php foreach ($estados as $uf): ?>
                    <option value="<?= (int) $uf['id'] ?>" <?= (int) $dados['estado_id'] === (int) $uf['id'] ? 'selected' : '' ?>>
                        <?= e($uf['nome']) ?> (<?= e($uf['sigla']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($dados['id']): ?>
                <a href="cidades.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="painel">
    <h2>Cidades cadastradas</h2>

    <form method="GET" action="cidades.php" class="busca">
        <input type="search" name="busca" placeholder="Pesquisar por nome" value="<?= e($busca) ?>">
        <select name="uf">
            <option value="0">Todos os estados</option>
            <?php foreach ($estados as $uf): ?>
                <option value="<?= (int) $uf['id'] ?>" <?= $filtroEstado === (int) $uf['id'] ? 'selected' : '' ?>><?= e($uf['sigla']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Cidade</th>
                    <th>Estado</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cidades as $c): ?>
                    <tr>
                        <td><?= e($c['nome']) ?></td>
                        <td><?= e($c['estado']) ?> (<?= e($c['sigla']) ?>)</td>
                        <td><a href="cidades.php?editar=<?= (int) $c['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$cidades): ?>
                    <tr><td colspan="3" class="vazio">Nenhuma cidade encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
