<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['medico', 'enfermeiro']);

$busca      = trim($_GET['busca'] ?? '');
$pacienteId = (int) ($_GET['paciente'] ?? 0);
$resultados = [];
$paciente   = null;
$historico  = [];

if ($busca !== '') {
    $buscaCpf = so_numeros($busca);
    $sql = "SELECT id, nome, cpf, data_nascimento FROM pacientes WHERE nome LIKE ?";
    $parametros = ['%' . $busca . '%'];

    if ($buscaCpf !== '') {
        $sql .= " OR cpf LIKE ?";
        $parametros[] = $buscaCpf . '%';
    }
    $sql .= " ORDER BY nome LIMIT 30";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $resultados = $stmt->fetchAll();

    if (count($resultados) === 1) {
        $pacienteId = (int) $resultados[0]['id'];
    }
}

if ($pacienteId > 0) {
    $stmt = $pdo->prepare(
        "SELECT p.id, p.nome, p.cpf, p.cns, p.data_nascimento, p.genero, p.telefone, p.nome_mae
           FROM pacientes p WHERE p.id = ?"
    );
    $stmt->execute([$pacienteId]);
    $paciente = $stmt->fetch();

    if ($paciente) {
        $stmt = $pdo->prepare(
            "SELECT * FROM vw_historico_atendimentos
              WHERE paciente_id = ? AND status <> 'cancelado'
              ORDER BY data_abertura DESC"
        );
        $stmt->execute([$pacienteId]);
        $historico = $stmt->fetchAll();
    }
}

$titulo = 'Histórico de pacientes';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2>Pesquisar paciente</h2>

    <form method="GET" action="historico.php" class="busca">
        <input type="search" name="busca" placeholder="CPF ou nome do paciente" value="<?= e($busca) ?>" autofocus>
        <button type="submit" class="botao">Pesquisar</button>
    </form>

    <?php if ($busca !== '' && count($resultados) !== 1): ?>
        <div class="tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr><th>Nome</th><th>CPF</th><th>Nascimento</th><th>Ação</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($resultados as $r): ?>
                        <tr>
                            <td><?= e($r['nome']) ?></td>
                            <td><?= e(formatar_cpf($r['cpf'])) ?></td>
                            <td><?= e(data_br($r['data_nascimento'])) ?></td>
                            <td><a href="historico.php?paciente=<?= (int) $r['id'] ?>" class="botao botao-pequeno">Ver histórico</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$resultados): ?>
                        <tr><td colspan="4" class="vazio">Nenhum paciente encontrado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($paciente): ?>

    <section class="painel">
        <h2><?= e($paciente['nome']) ?></h2>
        <table class="tabela tabela-dados">
            <tr><th>CPF</th><td><?= e(formatar_cpf($paciente['cpf'])) ?></td></tr>
            <tr><th>CNS</th><td><?= e($paciente['cns']) ?></td></tr>
            <tr><th>Nascimento</th><td><?= e(data_br($paciente['data_nascimento'])) ?> (<?= idade($paciente['data_nascimento']) ?> anos) - <?= e($paciente['genero']) ?></td></tr>
            <tr><th>Telefone</th><td><?= e(formatar_telefone($paciente['telefone'])) ?></td></tr>
            <tr><th>Nome da mãe</th><td><?= e($paciente['nome_mae']) ?></td></tr>
        </table>
    </section>

    <section class="painel">
        <h2>Atendimentos (<?= count($historico) ?>)</h2>
        <p class="dica">Clique em um atendimento para ver os detalhes.</p>

        <?php foreach ($historico as $h): ?>
            <details class="registro">
                <summary>
                    <?= e(data_br($h['data_abertura'])) ?> -
                    <?= e(nome_status_atendimento($h['status'])) ?>
                    <?= $h['diagnostico'] ? ' - ' . e($h['cid'] . ' ' . $h['diagnostico']) : '' ?>
                </summary>

                <div class="corpo">
                    <p><strong>Motivo da procura:</strong> <?= e($h['motivo']) ?></p>

                    <?php if ($h['data_triagem']): ?>
                        <h3>Triagem</h3>
                        <table class="tabela tabela-dados">
                            <tr><th>Risco</th><td><?= e($h['risco']) ?></td></tr>
                            <tr><th>Sinais vitais</th><td>
                                Temp. <?= e(number_format((float) $h['temperatura'], 1, ',', '')) ?> °C -
                                PA <?= e($h['pressao_arterial']) ?> -
                                FC <?= (int) $h['frequencia_cardiaca'] ?> bpm -
                                FR <?= (int) $h['frequencia_respiratoria'] ?> rpm -
                                Glicemia <?= (int) $h['glicemia'] ?> mg/dL
                            </td></tr>
                            <tr><th>Peso / altura / IMC</th><td>
                                <?= e(number_format((float) $h['peso'], 2, ',', '')) ?> kg /
                                <?= e(number_format((float) $h['altura'], 2, ',', '')) ?> m /
                                <?= e(number_format((float) $h['imc'], 2, ',', '')) ?>
                            </td></tr>
                            <tr><th>Alergias</th><td><?= nl2br(e($h['alergias'])) ?></td></tr>
                            <tr><th>Comorbidades</th><td><?= nl2br(e($h['comorbidades'])) ?></td></tr>
                            <tr><th>Observações</th><td><?= nl2br(e($h['observacoes'])) ?></td></tr>
                            <tr><th>Enfermeiro(a)</th><td><?= e($h['enfermeiro_nome']) ?> - <?= e(data_hora_br($h['data_triagem'])) ?></td></tr>
                        </table>
                    <?php endif; ?>

                    <?php if ($h['data_atendimento']): ?>
                        <h3>Consulta médica</h3>
                        <table class="tabela tabela-dados">
                            <tr><th>Queixa principal</th><td><?= nl2br(e($h['queixa_principal'])) ?></td></tr>
                            <tr><th>Anamnese</th><td><?= nl2br(e($h['anamnese'])) ?></td></tr>
                            <tr><th>CID / diagnóstico</th><td><?= e($h['cid']) ?> - <?= e($h['diagnostico']) ?></td></tr>
                            <tr><th>Relato do diagnóstico</th><td><?= nl2br(e($h['relato_diagnostico'])) ?></td></tr>
                            <tr><th>Medicamentos</th><td><?= nl2br(e($h['medicamentos'])) ?></td></tr>
                            <tr><th>Médico(a)</th><td><?= e($h['medico_nome']) ?> - <?= e(data_br($h['data_atendimento'])) ?> às <?= e(substr($h['horario_final'], 0, 5)) ?></td></tr>
                        </table>
                        <p class="espaco-topo">
                            <a href="pdf.php?atendimento=<?= (int) $h['atendimento_id'] ?>" target="_blank" class="botao botao-pequeno">Abrir PDF</a>
                        </p>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; ?>

        <?php if (!$historico): ?>
            <p>Este paciente ainda não possui atendimentos.</p>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php require __DIR__ . '/php/rodape.php'; ?>
