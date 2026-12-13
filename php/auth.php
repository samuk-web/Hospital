<?php
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/funcoes.php';

const TEMPO_INATIVIDADE = 300;

function voltar_para_login($aviso)
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['erro_login'] = $aviso;
    redirecionar('login.php');
}

if (empty($_SESSION['usuario_id'])) {
    redirecionar('login.php');
}

if (isset($_SESSION['ultimo_acesso']) && time() - $_SESSION['ultimo_acesso'] > TEMPO_INATIVIDADE) {
    voltar_para_login('Sua sessão foi encerrada após 5 minutos de inatividade. Entre novamente.');
}

$_SESSION['ultimo_acesso'] = time();

$stmt = $pdo->prepare(
    "SELECT f.nome, f.sobrenome, c.nome AS cargo, c.perfil
       FROM funcionarios f
       INNER JOIN cargos c ON c.id = f.cargo_id
      WHERE f.id = ? AND f.status = 'ativo'"
);
$stmt->execute([$_SESSION['usuario_id']]);
$usuarioLogado = $stmt->fetch();

if (!$usuarioLogado) {
    voltar_para_login('Seu acesso foi desativado. Procure o administrador.');
}

$_SESSION['usuario_nome']   = $usuarioLogado['nome'];
$_SESSION['usuario_perfil'] = $usuarioLogado['perfil'];
$_SESSION['usuario_cargo']  = $usuarioLogado['cargo'];

function exigir_perfil(array $perfisPermitidos)
{
    if (!in_array($_SESSION['usuario_perfil'], $perfisPermitidos, true)) {
        definir_mensagem('erro', 'Você não tem permissão para acessar aquela página.');
        redirecionar('index.php');
    }
}
