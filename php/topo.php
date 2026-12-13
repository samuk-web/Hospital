<?php
$menuPorPerfil = [
    'admin' => [
        ['index.php',         'Início',        'inicio'],
        ['funcionarios.php',  'Funcionários',  'pessoas'],
        ['cargos.php',        'Cargos',        'cracha'],
        ['riscos.php',        'Riscos',        'alerta'],
        ['estados_civis.php', 'Estados civis', 'anel'],
        ['estados.php',       'Estados',       'mapa'],
        ['cidades.php',       'Cidades',       'predios'],
    ],
    'recepcionista' => [
        ['index.php',        'Início',       'inicio'],
        ['pacientes.php',    'Pacientes',    'pessoas'],
        ['atendimentos.php', 'Atendimentos', 'prancheta'],
    ],
    'enfermeiro' => [
        ['index.php',        'Início',                'inicio'],
        ['fila_triagem.php', 'Fila de triagem',       'fila'],
        ['historico.php',    'Histórico de pacientes', 'historico'],
    ],
    'medico' => [
        ['index.php',         'Início',                'inicio'],
        ['fila_consulta.php', 'Fila de consulta',      'fila'],
        ['historico.php',     'Histórico de pacientes', 'historico'],
    ],
];

function icone($nome)
{
    $icones = [
        'inicio'    => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'pessoas'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/>',
        'cracha'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="10" r="2.5"/><path d="M8 17c.7-2 2.2-3 4-3s3.3 1 4 3"/>',
        'alerta'    => '<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5"/><path d="M12 18v.01"/>',
        'anel'      => '<circle cx="12" cy="15" r="6"/><path d="M9 4h6l2 3-5 3-5-3 2-3z"/>',
        'mapa'      => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14"/><path d="M15 6v14"/>',
        'predios'   => '<path d="M3 21V9l7-4v16"/><path d="M10 21V11h11v10"/><path d="M6 12v.01M6 16v.01M14 14v.01M18 14v.01M14 18v.01M18 18v.01"/>',
        'prancheta' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 12h6M9 16h4"/>',
        'fila'      => '<path d="M4 6h16M4 12h16M4 18h10"/><path d="M19 15v6M16 18h6"/>',
        'historico' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/>',
        'sair'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    ];

    return '<svg class="icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
         . 'aria-hidden="true">' . ($icones[$nome] ?? '') . '</svg>';
}

$itensMenu    = $menuPorPerfil[$_SESSION['usuario_perfil']] ?? [];
$paginaAtual  = basename($_SERVER['PHP_SELF']);
$temLogo      = file_exists(__DIR__ . '/../img/logo.svg');

$inicial = mb_strtoupper(mb_substr(trim($_SESSION['usuario_nome']), 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="refresh" content="<?= TEMPO_INATIVIDADE + 5 ?>;url=index.php">

    <title>VidaSaúde | <?= e($titulo ?? 'Sistema') ?></title>

    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="interno">

    <aside class="menu-lateral">

        <div class="marca">
            <?php if ($temLogo): ?>
                <img src="img/logo.svg" alt="Logotipo VidaSaúde">
            <?php endif; ?>
            <div class="marca-texto">
                <strong>VidaSaúde</strong>
                <span>Gestão de Atendimentos</span>
            </div>
        </div>

        <nav>
            <ul>
                <?php foreach ($itensMenu as $item): ?>
                    <li>
                        <a href="<?= e($item[0]) ?>"
                           class="<?= $paginaAtual === $item[0] ? 'ativo' : '' ?>"
                           <?= $paginaAtual === $item[0] ? 'aria-current="page"' : '' ?>>
                            <?= icone($item[2]) ?>
                            <?= e($item[1]) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <a href="logout.php" class="sair">
            <?= icone('sair') ?>
            Sair do sistema
        </a>

    </aside>

    <div class="conteudo">

        <header class="cabecalho">
            <h1><?= e($titulo ?? '') ?></h1>
            <p class="usuario">
                <span class="avatar"><?= e($inicial) ?></span>
                <span>
                    <span class="nome"><?= e($_SESSION['usuario_nome']) ?></span>
                    <span class="cargo"><?= e($_SESSION['usuario_cargo']) ?></span>
                </span>
            </p>
        </header>

        <main>
            <?php mostrar_mensagem(); ?>
