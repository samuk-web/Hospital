<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['enfermeiro']);

$fila = $pdo->query(
    "SELECT a.id, a.motivo, a.data_abertura,
            p.nome, p.cpf, p.data_nascimento, p.genero
       FROM atendimentos a
       INNER JOIN pacientes p ON p.id = a.paciente_id
      WHERE a.status = 'aguardando_triagem'
      ORDER BY a.data_abertura ASC"
)->fetchAll();

$titulo = 'Fila de triagem';
require __DIR__ . '/php/topo.php';
?>

<section class="painel">
    <h2>Pacientes aguardando triagem (<?= count($fila) ?>)</h2>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Ordem</th>
                    <th>Chegada</th>
                    <th>Paciente</th>
                    <th>Idade</th>
                    <th>Motivo</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fila as $posicao => $a): ?>
                    <tr>
                        <td><?= $posicao + 1 ?>º</td>
                        <td><?= e(data_hora_br($a['data_abertura'])) ?></td>
                        <td><?= e($a['nome']) ?><br><small><?= e(formatar_cpf($a['cpf'])) ?> - <?= e($a['genero']) ?></small></td>
                        <td><?= idade($a['data_nascimento']) ?> anos</td>
                        <td><?= e($a['motivo']) ?></td>
                        <td><a href="triagem.php?atendimento=<?= (int) $a['id'] ?>" class="botao botao-pequeno">Iniciar triagem</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$fila): ?>
                    <tr><td colspan="6" class="vazio">Nenhum paciente aguardando triagem.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="acoes"><a href="fila_triagem.php" class="botao botao-secundario">Atualizar fila</a></p>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
