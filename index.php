<?php
require_once __DIR__ . '/php/auth.php';

$perfil = $_SESSION['usuario_perfil'];
$hoje   = date('Y-m-d');

function contar($pdo, $sql, array $parametros = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return (int) $stmt->fetchColumn();
}

$resumo  = [];
$atalhos = [];

if ($perfil === 'admin') {
    $resumo['Funcionários ativos']   = contar($pdo, "SELECT COUNT(*) FROM funcionarios WHERE status = 'ativo'");
    $resumo['Funcionários inativos'] = contar($pdo, "SELECT COUNT(*) FROM funcionarios WHERE status = 'inativo'");
    $resumo['Cargos cadastrados']    = contar($pdo, "SELECT COUNT(*) FROM cargos");
    $resumo['Cidades cadastradas']   = contar($pdo, "SELECT COUNT(*) FROM cidades");
    $atalhos = ['funcionarios.php' => 'Cadastrar funcionário', 'cidades.php' => 'Cadastrar cidade'];
}

if ($perfil === 'recepcionista') {
    $resumo['Pacientes cadastrados']   = contar($pdo, "SELECT COUNT(*) FROM pacientes");
    $resumo['Atendimentos abertos hoje'] = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE DATE(data_abertura) = ?", [$hoje]);
    $resumo['Aguardando triagem']      = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status = 'aguardando_triagem'");
    $resumo['Aguardando consulta']     = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status = 'aguardando_consulta'");
    $atalhos = ['pacientes.php' => 'Cadastrar paciente', 'atendimentos.php' => 'Abrir atendimento'];
}

if ($perfil === 'enfermeiro') {
    $resumo['Pacientes aguardando triagem'] = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status = 'aguardando_triagem'");
    $resumo['Triagens feitas por você hoje'] = contar(
        $pdo,
        "SELECT COUNT(*) FROM triagens WHERE enfermeiro_id = ? AND DATE(data_triagem) = ?",
        [$_SESSION['usuario_id'], $hoje]
    );
    $atalhos = ['fila_triagem.php' => 'Ver fila de triagem', 'historico.php' => 'Consultar histórico'];
}

if ($perfil === 'medico') {
    $resumo['Pacientes aguardando consulta'] = contar($pdo, "SELECT COUNT(*) FROM atendimentos WHERE status = 'aguardando_consulta'");
    $resumo['Consultas feitas por você hoje'] = contar(
        $pdo,
        "SELECT COUNT(*) FROM consultas WHERE medico_id = ? AND data_atendimento = ?",
        [$_SESSION['usuario_id'], $hoje]
    );
    $atalhos = ['fila_consulta.php' => 'Ver fila de consulta', 'historico.php' => 'Consultar histórico'];
}

$titulo = 'Início';
require __DIR__ . '/php/topo.php';
?>

<section class="painel painel-boas-vindas">
    <p class="dica" style="margin-bottom:6px; letter-spacing:.12em; text-transform:uppercase; font-size:10px; font-weight:700;">PAINEL DE CONTROLE · <?= date('d/m/Y') ?></p>
    <h2>Bem-vindo(a), <?= e($_SESSION['usuario_nome']) ?></h2>
    <p>Você está conectado como <strong><?= e(nome_perfil($perfil)) ?></strong>. Hoje é <?= date('d/m/Y') ?>.</p>
</section>

<section class="painel">
    <h2>Resumo</h2>

    <div class="cartoes">
        <?php foreach ($resumo as $texto => $numero): ?>
            <div class="cartao">
                <span class="numero"><?= $numero ?></span>
                <span class="texto"><?= e($texto) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="acoes">
        <?php foreach ($atalhos as $arquivo => $texto): ?>
            <a href="<?= e($arquivo) ?>" class="botao"><?= e($texto) ?></a>
        <?php endforeach; ?>
    </p>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
