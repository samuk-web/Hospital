<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['medico']);

$fila = $pdo->query(
    "SELECT a.id, a.motivo, p.nome, p.cpf, p.data_nascimento,
            t.data_triagem, r.descricao AS risco, r.prioridade
       FROM atendimentos a
       INNER JOIN pacientes p ON p.id = a.paciente_id
       INNER JOIN triagens t  ON t.atendimento_id = a.id
       INNER JOIN riscos r    ON r.id = t.risco_id
      WHERE a.status = 'aguardando_consulta'
      ORDER BY r.prioridade ASC, t.data_triagem ASC"
)->fetchAll();

$finalizado = (int) ($_GET['finalizado'] ?? 0);

$titulo = 'Fila de consulta';
require __DIR__ . '/php/topo.php';
?>

<?php if ($finalizado > 0): ?>
    <div class="alerta alerta-sucesso">
        Consulta do atendimento nº <?= $finalizado ?> finalizada.
        <a href="pdf.php?atendimento=<?= $finalizado ?>" target="_blank">Abrir documento PDF do atendimento</a>
    </div>
<?php endif; ?>

<section class="painel">
    <h2>Pacientes aguardando consulta (<?= count($fila) ?>)</h2>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Risco</th>
                    <th>Paciente</th>
                    <th>Idade</th>
                    <th>Motivo</th>
                    <th>Triado em</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fila as $a): ?>
                    <tr>
                        <td><span class="<?= classe_risco($a['prioridade']) ?>"><?= e($a['risco']) ?></span></td>
                        <td><?= e($a['nome']) ?><br><small><?= e(formatar_cpf($a['cpf'])) ?></small></td>
                        <td><?= idade($a['data_nascimento']) ?> anos</td>
                        <td><?= e($a['motivo']) ?></td>
                        <td><?= e(data_hora_br($a['data_triagem'])) ?></td>
                        <td><a href="consulta.php?atendimento=<?= (int) $a['id'] ?>" class="botao botao-pequeno">Atender</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$fila): ?>
                    <tr><td colspan="6" class="vazio">Nenhum paciente aguardando consulta.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="acoes"><a href="fila_consulta.php" class="botao botao-secundario">Atualizar fila</a></p>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
