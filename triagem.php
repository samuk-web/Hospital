<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['enfermeiro']);

$atendimentoId = (int) ($_GET['atendimento'] ?? $_POST['atendimento_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT a.id, a.motivo, a.data_abertura,
            p.id AS paciente_id, p.nome, p.cpf, p.data_nascimento, p.genero
       FROM atendimentos a
       INNER JOIN pacientes p ON p.id = a.paciente_id
      WHERE a.id = ? AND a.status = 'aguardando_triagem'"
);
$stmt->execute([$atendimentoId]);
$atendimento = $stmt->fetch();

if (!$atendimento) {
    definir_mensagem('erro', 'Atendimento não encontrado ou já triado.');
    redirecionar('fila_triagem.php');
}

$riscos = $pdo->query("SELECT id, descricao, prioridade FROM riscos ORDER BY prioridade")->fetchAll();

$erros = [];
$dados = [
    'temperatura' => '', 'pressao_arterial' => '', 'frequencia_cardiaca' => '',
    'frequencia_respiratoria' => '', 'glicemia' => '', 'peso' => '', 'altura' => '',
    'alergias' => '', 'comorbidades' => '', 'observacoes' => '', 'risco_id' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    foreach ($dados as $campo => $valor) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['risco_id'] = (int) $dados['risco_id'];

    $temperatura = numero_decimal($dados['temperatura']);
    $fc          = numero_decimal($dados['frequencia_cardiaca']);
    $fr          = numero_decimal($dados['frequencia_respiratoria']);
    $glicemia    = numero_decimal($dados['glicemia']);
    $peso        = numero_decimal($dados['peso']);
    $altura      = numero_decimal($dados['altura']);

    if ($altura !== null && $altura > 3) {
        $altura = $altura / 100;
    }

    if ($temperatura === null || $temperatura < 30 || $temperatura > 45) {
        $erros[] = 'Temperatura deve estar entre 30 e 45 °C.';
    }
    if (!preg_match('/^\d{2,3}\/\d{2,3}$/', $dados['pressao_arterial'])) {
        $erros[] = 'Pressão arterial no formato 120/80.';
    }
    if ($fc === null || $fc < 20 || $fc > 250) {
        $erros[] = 'Frequência cardíaca deve estar entre 20 e 250 bpm.';
    }
    if ($fr === null || $fr < 5 || $fr > 80) {
        $erros[] = 'Frequência respiratória deve estar entre 5 e 80 rpm.';
    }
    if ($glicemia === null || $glicemia < 10 || $glicemia > 1000) {
        $erros[] = 'Glicemia deve estar entre 10 e 1000 mg/dL.';
    }
    if ($peso === null || $peso <= 0 || $peso > 400) {
        $erros[] = 'Peso deve estar entre 0 e 400 kg.';
    }
    if ($altura === null || $altura < 0.3 || $altura > 2.5) {
        $erros[] = 'Altura deve estar entre 0,30 e 2,50 m.';
    }
    if ($dados['alergias'] === '' || $dados['comorbidades'] === '' || $dados['observacoes'] === '') {
        $erros[] = 'Preencha alergias, comorbidades e observações (escreva "Nenhuma" se não houver).';
    }
    if ($dados['risco_id'] <= 0) {
        $erros[] = 'Classifique o grau de risco.';
    }

    if (!$erros) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO triagens
                    (atendimento_id, enfermeiro_id, temperatura, pressao_arterial,
                     frequencia_cardiaca, frequencia_respiratoria, glicemia, peso, altura,
                     alergias, comorbidades, observacoes, risco_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $atendimentoId, $_SESSION['usuario_id'], $temperatura, $dados['pressao_arterial'],
                (int) $fc, (int) $fr, (int) $glicemia, $peso, round($altura, 2),
                $dados['alergias'], $dados['comorbidades'], $dados['observacoes'], $dados['risco_id'],
            ]);

            $stmt = $pdo->prepare(
                "UPDATE atendimentos SET status = 'aguardando_consulta'
                  WHERE id = ? AND status = 'aguardando_triagem'"
            );
            $stmt->execute([$atendimentoId]);

            $pdo->commit();

            $stmt = $pdo->prepare("SELECT imc FROM triagens WHERE atendimento_id = ?");
            $stmt->execute([$atendimentoId]);
            $imc = $stmt->fetchColumn();

            definir_mensagem(
                'sucesso',
                'Triagem de ' . $atendimento['nome'] . ' registrada (IMC calculado: '
                . number_format((float) $imc, 2, ',', '') . '). Paciente encaminhado para a consulta médica.'
            );
            redirecionar('fila_triagem.php');

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $erros[] = 'Erro ao salvar a triagem. Talvez outro enfermeiro já tenha triado este paciente.';
        }
    }
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM atendimentos WHERE paciente_id = ? AND status = 'finalizado'");
$stmt->execute([$atendimento['paciente_id']]);
$anteriores = (int) $stmt->fetchColumn();

$titulo = 'Triagem clínica';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2>Paciente</h2>
    <table class="tabela tabela-dados">
        <tr><th>Nome</th><td><?= e($atendimento['nome']) ?></td></tr>
        <tr><th>CPF</th><td><?= e(formatar_cpf($atendimento['cpf'])) ?></td></tr>
        <tr><th>Idade / gênero</th><td><?= idade($atendimento['data_nascimento']) ?> anos - <?= e($atendimento['genero']) ?></td></tr>
        <tr><th>Motivo da procura</th><td><?= e($atendimento['motivo']) ?></td></tr>
        <tr><th>Chegada</th><td><?= e(data_hora_br($atendimento['data_abertura'])) ?></td></tr>
    </table>
    <?php if ($anteriores > 0): ?>
        <p class="espaco-topo">
            Este paciente tem <?= $anteriores ?> atendimento(s) anterior(es).
            <a href="historico.php?paciente=<?= (int) $atendimento['paciente_id'] ?>" target="_blank">Ver histórico</a>
        </p>
    <?php endif; ?>
</section>

<section class="painel">
    <h2>Dados da triagem</h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="triagem.php?atendimento=<?= $atendimentoId ?>" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="atendimento_id" value="<?= $atendimentoId ?>">

        <h3 class="campo-inteiro">Sinais vitais</h3>

        <div class="campo">
            <label for="temperatura">Temperatura (°C)</label>
            <input type="text" inputmode="decimal" id="temperatura" name="temperatura" placeholder="36,5" value="<?= e($dados['temperatura']) ?>" required>
        </div>
        <div class="campo">
            <label for="pressao_arterial">Pressão arterial (mmHg)</label>
            <input type="text" id="pressao_arterial" name="pressao_arterial" maxlength="7" placeholder="120/80" value="<?= e($dados['pressao_arterial']) ?>" required>
        </div>
        <div class="campo">
            <label for="frequencia_cardiaca">Frequência cardíaca (bpm)</label>
            <input type="number" id="frequencia_cardiaca" name="frequencia_cardiaca" min="20" max="250" value="<?= e($dados['frequencia_cardiaca']) ?>" required>
        </div>
        <div class="campo">
            <label for="frequencia_respiratoria">Frequência respiratória (rpm)</label>
            <input type="number" id="frequencia_respiratoria" name="frequencia_respiratoria" min="5" max="80" value="<?= e($dados['frequencia_respiratoria']) ?>" required>
        </div>
        <div class="campo">
            <label for="glicemia">Teste de glicemia (mg/dL)</label>
            <input type="number" id="glicemia" name="glicemia" min="10" max="1000" value="<?= e($dados['glicemia']) ?>" required>
        </div>
        <div class="campo"></div>

        <div class="campo">
            <label for="peso">Peso (kg)</label>
            <input type="text" inputmode="decimal" id="peso" name="peso" placeholder="70,5" value="<?= e($dados['peso']) ?>" required>
        </div>
        <div class="campo">
            <label for="altura">Altura (m) <span class="dica">(o IMC é calculado automaticamente ao salvar)</span></label>
            <input type="text" inputmode="decimal" id="altura" name="altura" placeholder="1,75" value="<?= e($dados['altura']) ?>" required>
        </div>

        <h3 class="campo-inteiro">Informações clínicas</h3>

        <div class="campo">
            <label for="alergias">Alergias</label>
            <textarea id="alergias" name="alergias" placeholder="Nenhuma" required><?= e($dados['alergias']) ?></textarea>
        </div>
        <div class="campo">
            <label for="comorbidades">Comorbidades</label>
            <textarea id="comorbidades" name="comorbidades" placeholder="Ex.: hipertensão, diabetes" required><?= e($dados['comorbidades']) ?></textarea>
        </div>
        <div class="campo campo-inteiro">
            <label for="observacoes">Observações</label>
            <textarea id="observacoes" name="observacoes" required><?= e($dados['observacoes']) ?></textarea>
        </div>

        <div class="campo">
            <label for="risco_id">Grau de risco</label>
            <select id="risco_id" name="risco_id" required>
                <option value="">Selecione</option>
                <?php foreach ($riscos as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= $dados['risco_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['descricao']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao">Salvar triagem e encaminhar para consulta</button>
            <a href="fila_triagem.php" class="botao botao-secundario">Voltar à fila</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
