<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['recepcionista']);

$generos = ['Masculino', 'Feminino', 'Outro'];
$erros   = [];
$dados   = [
    'id' => 0, 'nome' => '', 'cns' => '', 'data_nascimento' => '', 'genero' => '',
    'cpf' => '', 'endereco' => '', 'cidade_id' => 0, 'estado_civil_id' => 0,
    'telefone' => '', 'email' => '', 'naturalidade_id' => 0, 'nome_mae' => '',
    'escolaridade' => '', 'nome_responsavel' => '',
];

$cidades = $pdo->query(
    "SELECT c.id, c.nome, e.sigla
       FROM cidades c INNER JOIN estados e ON e.id = c.estado_id
      ORDER BY c.nome, e.sigla"
)->fetchAll();
$estadosCivis = $pdo->query("SELECT id, descricao FROM estados_civis ORDER BY descricao")->fetchAll();
$escolaridades = [
    'Sem escolaridade', 'Ensino fundamental incompleto', 'Ensino fundamental completo',
    'Ensino médio incompleto', 'Ensino médio completo', 'Ensino superior incompleto',
    'Ensino superior completo', 'Pós-graduação',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    $dados['id'] = (int) ($_POST['id'] ?? 0);
    foreach (['nome', 'data_nascimento', 'genero', 'endereco', 'email', 'nome_mae', 'escolaridade', 'nome_responsavel'] as $campo) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['cpf']             = so_numeros($_POST['cpf'] ?? '');
    $dados['cns']             = so_numeros($_POST['cns'] ?? '');
    $dados['telefone']        = so_numeros($_POST['telefone'] ?? '');
    $dados['cidade_id']       = (int) ($_POST['cidade_id'] ?? 0);
    $dados['estado_civil_id'] = (int) ($_POST['estado_civil_id'] ?? 0);
    $dados['naturalidade_id'] = (int) ($_POST['naturalidade_id'] ?? 0);

    if ($dados['nome'] === '') {
        $erros[] = 'Informe o nome do paciente.';
    }
    if (strlen($dados['cns']) !== 15) {
        $erros[] = 'O CNS deve ter 15 números.';
    }
    if (!data_valida($dados['data_nascimento']) || $dados['data_nascimento'] > date('Y-m-d')) {
        $erros[] = 'Informe uma data de nascimento válida.';
    }
    if (!in_array($dados['genero'], $generos, true)) {
        $erros[] = 'Selecione o gênero.';
    }
    if (!cpf_valido($dados['cpf'])) {
        $erros[] = 'CPF inválido.';
    }
    if ($dados['endereco'] === '' || $dados['cidade_id'] <= 0) {
        $erros[] = 'Informe o endereço e a cidade.';
    }
    if ($dados['estado_civil_id'] <= 0) {
        $erros[] = 'Selecione o estado civil.';
    }
    if (strlen($dados['telefone']) < 10 || strlen($dados['telefone']) > 11) {
        $erros[] = 'Telefone deve ter DDD + número (10 ou 11 dígitos).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if ($dados['naturalidade_id'] <= 0) {
        $erros[] = 'Selecione a naturalidade (cidade de nascimento).';
    }
    if ($dados['nome_mae'] === '') {
        $erros[] = 'Informe o nome da mãe.';
    }
    if ($dados['escolaridade'] !== '' && !in_array($dados['escolaridade'], $escolaridades, true)) {
        $erros[] = 'Escolaridade inválida.';
    }

    if (!$erros) {
        $escolaridade = $dados['escolaridade'] === '' ? null : $dados['escolaridade'];
        $responsavel  = $dados['nome_responsavel'] === '' ? null : $dados['nome_responsavel'];

        $valores = [
            $dados['nome'], $dados['cns'], $dados['data_nascimento'], $dados['genero'], $dados['cpf'],
            $dados['endereco'], $dados['cidade_id'], $dados['estado_civil_id'], $dados['telefone'],
            $dados['email'], $dados['naturalidade_id'], $dados['nome_mae'], $escolaridade, $responsavel,
        ];

        try {
            if ($dados['id'] > 0) {
                $valores[] = $dados['id'];
                $stmt = $pdo->prepare(
                    "UPDATE pacientes SET
                        nome = ?, cns = ?, data_nascimento = ?, genero = ?, cpf = ?, endereco = ?,
                        cidade_id = ?, estado_civil_id = ?, telefone = ?, email = ?, naturalidade_id = ?,
                        nome_mae = ?, escolaridade = ?, nome_responsavel = ?
                      WHERE id = ?"
                );
                $stmt->execute($valores);
                definir_mensagem('sucesso', 'Paciente atualizado com sucesso.');
                redirecionar('pacientes.php?busca=' . urlencode($dados['cpf']));

            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO pacientes
                        (nome, cns, data_nascimento, genero, cpf, endereco, cidade_id, estado_civil_id,
                         telefone, email, naturalidade_id, nome_mae, escolaridade, nome_responsavel)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute($valores);
                definir_mensagem('sucesso', 'Paciente cadastrado com sucesso. Agora você já pode abrir um atendimento.');
                redirecionar('atendimentos.php?paciente_id=' . (int) $pdo->lastInsertId());
            }

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $erros[] = 'Já existe um paciente com esse CPF ou CNS. Use a pesquisa abaixo.';
            } else {
                error_log($e->getMessage());
                $erros[] = 'Erro ao salvar o paciente.';
            }
        }
    }

} elseif (isset($_GET['editar'])) {

    $stmt = $pdo->prepare(
        "SELECT id, nome, cns, data_nascimento, genero, cpf, endereco, cidade_id, estado_civil_id,
                telefone, email, naturalidade_id, nome_mae, escolaridade, nome_responsavel
           FROM pacientes WHERE id = ?"
    );
    $stmt->execute([(int) $_GET['editar']]);
    $dados = $stmt->fetch() ?: $dados;
}

$busca     = trim($_GET['busca'] ?? '');
$buscaCpf  = so_numeros($busca);
$pacientes = [];

if ($busca !== '') {
    $sql = "SELECT p.id, p.nome, p.cpf, p.data_nascimento, p.telefone, c.nome AS cidade, e.sigla
              FROM pacientes p
              INNER JOIN cidades c ON c.id = p.cidade_id
              INNER JOIN estados e ON e.id = c.estado_id
             WHERE p.nome LIKE ?";
    $parametros = ['%' . $busca . '%'];

    if ($buscaCpf !== '') {
        $sql .= " OR p.cpf LIKE ? OR p.cns = ?";
        $parametros[] = $buscaCpf . '%';
        $parametros[] = $buscaCpf;
    }
    $sql .= " ORDER BY p.nome LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $pacientes = $stmt->fetchAll();
} else {
    $pacientes = $pdo->query(
        "SELECT p.id, p.nome, p.cpf, p.data_nascimento, p.telefone, c.nome AS cidade, e.sigla
           FROM pacientes p
           INNER JOIN cidades c ON c.id = p.cidade_id
           INNER JOIN estados e ON e.id = c.estado_id
          ORDER BY p.id DESC LIMIT 10"
    )->fetchAll();
}

function opcoes_cidades(array $cidades, $selecionada)
{
    $html = '<option value="">Selecione</option>';
    foreach ($cidades as $c) {
        $sel = (int) $selecionada === (int) $c['id'] ? ' selected' : '';
        $html .= '<option value="' . (int) $c['id'] . '"' . $sel . '>' . e($c['nome'] . ' - ' . $c['sigla']) . '</option>';
    }
    return $html;
}

$titulo = 'Pacientes';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2>Pesquisar paciente</h2>

    <form method="GET" action="pacientes.php" class="busca">
        <input type="search" name="busca" placeholder="Nome, CPF ou CNS" value="<?= e($busca) ?>" autofocus>
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <p class="dica"><?= $busca === '' ? 'Últimos pacientes cadastrados:' : count($pacientes) . ' resultado(s) para a pesquisa.' ?></p>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>CPF</th>
                    <th>Nascimento</th>
                    <th>Telefone</th>
                    <th>Cidade</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pacientes as $p): ?>
                    <tr>
                        <td><?= e($p['nome']) ?></td>
                        <td><?= e(formatar_cpf($p['cpf'])) ?></td>
                        <td><?= e(data_br($p['data_nascimento'])) ?> (<?= idade($p['data_nascimento']) ?> anos)</td>
                        <td><?= e(formatar_telefone($p['telefone'])) ?></td>
                        <td><?= e($p['cidade'] . ' - ' . $p['sigla']) ?></td>
                        <td>
                            <a href="atendimentos.php?paciente_id=<?= (int) $p['id'] ?>" class="botao botao-pequeno">Abrir atendimento</a>
                            <a href="pacientes.php?editar=<?= (int) $p['id'] ?>" class="botao botao-pequeno botao-secundario">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pacientes): ?>
                    <tr><td colspan="6" class="vazio">Nenhum paciente encontrado. Faça o cadastro abaixo.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="painel" id="formulario">
    <h2><?= $dados['id'] ? 'Editar paciente' : 'Novo paciente' ?></h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="pacientes.php#formulario" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= (int) $dados['id'] ?>">

        <div class="campo campo-inteiro">
            <label for="nome">Nome completo</label>
            <input type="text" id="nome" name="nome" maxlength="150" value="<?= e($dados['nome']) ?>" required>
        </div>

        <div class="campo">
            <label for="cpf">CPF</label>
            <input type="text" id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00"
                   value="<?= e(formatar_cpf($dados['cpf'])) ?>" required>
        </div>
        <div class="campo">
            <label for="cns">Cartão Nacional de Saúde (CNS)</label>
            <input type="text" id="cns" name="cns" maxlength="18" placeholder="15 números" value="<?= e($dados['cns']) ?>" required>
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
            <label for="estado_civil_id">Estado civil</label>
            <select id="estado_civil_id" name="estado_civil_id" required>
                <option value="">Selecione</option>
                <?php foreach ($estadosCivis as $ec): ?>
                    <option value="<?= (int) $ec['id'] ?>" <?= (int) $dados['estado_civil_id'] === (int) $ec['id'] ? 'selected' : '' ?>><?= e($ec['descricao']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="naturalidade_id">Naturalidade <span class="dica">(cidade onde nasceu)</span></label>
            <select id="naturalidade_id" name="naturalidade_id" required>
                <?= opcoes_cidades($cidades, $dados['naturalidade_id']) ?>
            </select>
        </div>

        <div class="campo campo-inteiro">
            <label for="endereco">Endereço <span class="dica">(rua, número e bairro)</span></label>
            <input type="text" id="endereco" name="endereco" maxlength="200" value="<?= e($dados['endereco']) ?>" required>
        </div>

        <div class="campo">
            <label for="cidade_id">Cidade do endereço</label>
            <select id="cidade_id" name="cidade_id" required>
                <?= opcoes_cidades($cidades, $dados['cidade_id']) ?>
            </select>
        </div>
        <div class="campo">
            <label for="telefone">Telefone</label>
            <input type="text" id="telefone" name="telefone" maxlength="15" placeholder="(85) 90000-0000"
                   value="<?= e(formatar_telefone($dados['telefone'])) ?>" required>
        </div>

        <div class="campo">
            <label for="email">E-mail para contato</label>
            <input type="email" id="email" name="email" maxlength="150" value="<?= e($dados['email']) ?>" required>
        </div>
        <div class="campo">
            <label for="nome_mae">Nome da mãe</label>
            <input type="text" id="nome_mae" name="nome_mae" maxlength="150" value="<?= e($dados['nome_mae']) ?>" required>
        </div>

        <div class="campo">
            <label for="escolaridade">Escolaridade <span class="dica">(opcional)</span></label>
            <select id="escolaridade" name="escolaridade">
                <option value="">Não informada</option>
                <?php foreach ($escolaridades as $esc): ?>
                    <option value="<?= e($esc) ?>" <?= $dados['escolaridade'] === $esc ? 'selected' : '' ?>><?= e($esc) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="nome_responsavel">Nome do responsável <span class="dica">(opcional)</span></label>
            <input type="text" id="nome_responsavel" name="nome_responsavel" maxlength="150" value="<?= e($dados['nome_responsavel']) ?>">
        </div>

        <p class="dica campo-inteiro">Não encontrou a cidade? Peça ao administrador para cadastrá-la.</p>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao"><?= $dados['id'] ? 'Salvar alterações' : 'Cadastrar paciente' ?></button>
            <?php if ($dados['id']): ?>
                <a href="pacientes.php" class="botao botao-secundario">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
