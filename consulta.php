<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['medico']);

$atendimentoId = (int) ($_GET['atendimento'] ?? $_POST['atendimento_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT * FROM vw_historico_atendimentos
      WHERE atendimento_id = ? AND status = 'aguardando_consulta'"
);
$stmt->execute([$atendimentoId]);
$at = $stmt->fetch();

if (!$at) {
    definir_mensagem('erro', 'Atendimento não encontrado ou já finalizado.');
    redirecionar('fila_consulta.php');
}

$stmt = $pdo->prepare("SELECT data_nascimento, genero, cns FROM pacientes WHERE id = ?");
$stmt->execute([$at['paciente_id']]);
$paciente = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT atendimento_id, data_atendimento, cid, diagnostico, medico_nome
       FROM vw_historico_atendimentos
      WHERE paciente_id = ? AND status = 'finalizado'
      ORDER BY data_atendimento DESC, atendimento_id DESC"
);
$stmt->execute([$at['paciente_id']]);
$anteriores = $stmt->fetchAll();

$erros = [];
$dados = [
    'queixa_principal' => '', 'anamnese' => '', 'cid' => '', 'diagnostico' => '',
    'relato_diagnostico' => '', 'medicamentos' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();

    foreach ($dados as $campo => $valor) {
        $dados[$campo] = trim($_POST[$campo] ?? '');
    }
    $dados['cid'] = strtoupper(str_replace(' ', '', $dados['cid']));

    foreach ($dados as $campo => $valor) {
        if ($valor === '') {
            $erros[] = 'Preencha todos os campos da consulta.';
            break;
        }
    }
    if ($dados['cid'] !== '' && !preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,2})?$/', $dados['cid'])) {
        $erros[] = 'CID inválido. Use o formato J11 ou J11.1';
    }

    if (!$erros) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO consultas
                    (atendimento_id, medico_id, queixa_principal, anamnese, cid, diagnostico,
                     relato_diagnostico, medicamentos, data_atendimento, horario_final)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $atendimentoId, $_SESSION['usuario_id'], $dados['queixa_principal'], $dados['anamnese'],
                $dados['cid'], $dados['diagnostico'], $dados['relato_diagnostico'], $dados['medicamentos'],
                date('Y-m-d'), date('H:i:s'),
            ]);

            $stmt = $pdo->prepare(
                "UPDATE atendimentos SET status = 'finalizado'
                  WHERE id = ? AND status = 'aguardando_consulta'"
            );
            $stmt->execute([$atendimentoId]);

            $pdo->commit();

            redirecionar('fila_consulta.php?finalizado=' . $atendimentoId);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $erros[] = 'Erro ao salvar a consulta. Talvez outro médico já tenha atendido este paciente.';
        }
    }
}

$titulo = 'Consulta médica';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2>Paciente</h2>
    <table class="tabela tabela-dados">
        <tr><th>Nome</th><td><?= e($at['paciente_nome']) ?></td></tr>
        <tr><th>CPF / CNS</th><td><?= e(formatar_cpf($at['paciente_cpf'])) ?> / <?= e($paciente['cns']) ?></td></tr>
        <tr><th>Idade / gênero</th><td><?= idade($paciente['data_nascimento']) ?> anos - <?= e($paciente['genero']) ?></td></tr>
        <tr><th>Motivo da procura</th><td><?= e($at['motivo']) ?></td></tr>
    </table>
</section>

<section class="painel">
    <h2>Triagem</h2>
    <table class="tabela tabela-dados">
        <tr><th>Classificação de risco</th><td><strong><?= e($at['risco']) ?></strong></td></tr>
        <tr><th>Temperatura</th><td><?= e(number_format((float) $at['temperatura'], 1, ',', '')) ?> °C</td></tr>
        <tr><th>Pressão arterial</th><td><?= e($at['pressao_arterial']) ?> mmHg</td></tr>
        <tr><th>Frequência cardíaca</th><td><?= (int) $at['frequencia_cardiaca'] ?> bpm</td></tr>
        <tr><th>Frequência respiratória</th><td><?= (int) $at['frequencia_respiratoria'] ?> rpm</td></tr>
        <tr><th>Glicemia</th><td><?= (int) $at['glicemia'] ?> mg/dL</td></tr>
        <tr><th>Peso / altura / IMC</th><td>
            <?= e(number_format((float) $at['peso'], 2, ',', '')) ?> kg /
            <?= e(number_format((float) $at['altura'], 2, ',', '')) ?> m /
            IMC <?= e(number_format((float) $at['imc'], 2, ',', '')) ?>
        </td></tr>
        <tr><th>Alergias</th><td><?= nl2br(e($at['alergias'])) ?></td></tr>
        <tr><th>Comorbidades</th><td><?= nl2br(e($at['comorbidades'])) ?></td></tr>
        <tr><th>Observações</th><td><?= nl2br(e($at['observacoes'])) ?></td></tr>
        <tr><th>Enfermeiro(a)</th><td><?= e($at['enfermeiro_nome']) ?> em <?= e(data_hora_br($at['data_triagem'])) ?></td></tr>
    </table>
</section>

<section class="painel">
    <h2>Atendimentos anteriores (<?= count($anteriores) ?>)</h2>

    <?php if ($anteriores): ?>
        <div class="tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr><th>Data</th><th>CID</th><th>Diagnóstico</th><th>Médico(a)</th><th>Documento</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($anteriores as $ant): ?>
                        <tr>
                            <td><?= e(data_br($ant['data_atendimento'])) ?></td>
                            <td><?= e($ant['cid']) ?></td>
                            <td><?= e($ant['diagnostico']) ?></td>
                            <td><?= e($ant['medico_nome']) ?></td>
                            <td><a href="pdf.php?atendimento=<?= (int) $ant['atendimento_id'] ?>" target="_blank">PDF</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="espaco-topo"><a href="historico.php?paciente=<?= (int) $at['paciente_id'] ?>" target="_blank">Ver histórico completo</a></p>
    <?php else: ?>
        <p>Primeiro atendimento deste paciente.</p>
    <?php endif; ?>
</section>

<section class="painel">
    <h2>Registro da consulta</h2>

    <?php mostrar_erros($erros); ?>

    <form method="POST" action="consulta.php?atendimento=<?= $atendimentoId ?>" class="grade-form">
        <?= campo_csrf() ?>
        <input type="hidden" name="atendimento_id" value="<?= $atendimentoId ?>">

        <div class="campo campo-inteiro">
            <label for="queixa_principal">Queixa principal</label>
            <textarea id="queixa_principal" name="queixa_principal" required><?= e($dados['queixa_principal']) ?></textarea>
        </div>

        <div class="campo campo-inteiro">
            <label for="anamnese">Relato de anamnese</label>
            <textarea id="anamnese" name="anamnese" required><?= e($dados['anamnese']) ?></textarea>
        </div>

        <div class="campo">
            <label for="cid">CID <span class="dica">(ex.: J11)</span></label>
            <input type="text" id="cid" name="cid" maxlength="10" value="<?= e($dados['cid']) ?>" required>
        </div>
        <div class="campo">
            <label for="diagnostico">Diagnóstico</label>
            <input type="text" id="diagnostico" name="diagnostico" maxlength="255" value="<?= e($dados['diagnostico']) ?>" required>
        </div>

        <div class="campo campo-inteiro">
            <label for="relato_diagnostico">Relato do diagnóstico</label>
            <textarea id="relato_diagnostico" name="relato_diagnostico" required><?= e($dados['relato_diagnostico']) ?></textarea>
        </div>

        <div class="campo campo-inteiro">
            <label for="medicamentos">Medicamento para tratamento <span class="dica">(nome, dose e posologia)</span></label>
            <textarea id="medicamentos" name="medicamentos" required><?= e($dados['medicamentos']) ?></textarea>
        </div>

        <div class="campo">
            <label for="data_atendimento">Data do atendimento</label>
            <input type="text" id="data_atendimento" value="<?= date('d/m/Y') ?>" readonly>
        </div>
        <div class="campo">
            <label for="horario_final">Horário final</label>
            <input type="text" id="horario_final" value="Registrado ao finalizar" readonly>
        </div>

        <div class="acoes campo-inteiro">
            <button type="submit" class="botao">Finalizar consulta e gerar PDF</button>
            <a href="fila_consulta.php" class="botao botao-secundario">Voltar à fila</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
