<?php
require_once __DIR__ . '/php/auth.php';
exigir_perfil(['recepcionista']);

$erros = [];
$motivo = '';

function atendimento_em_aberto($pdo, $pacienteId)
{
    $stmt = $pdo->prepare(
        "SELECT id, status FROM atendimentos
          WHERE paciente_id = ? AND status IN ('aguardando_triagem', 'aguardando_consulta')
          LIMIT 1"
    );
    $stmt->execute([$pacienteId]);
    return $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verificar_csrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'abrir') {

        $pacienteId = (int) ($_POST['paciente_id'] ?? 0);
        $motivo     = trim($_POST['motivo'] ?? '');

        if ($motivo === '') {
            $erros[] = 'Descreva o motivo da solicitação de atendimento.';
        }
        if (atendimento_em_aberto($pdo, $pacienteId)) {
            $erros[] = 'Este paciente já possui um atendimento em andamento.';
        }

        if (!$erros) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO atendimentos (paciente_id, recepcionista_id, motivo) VALUES (?, ?, ?)"
                );
                $stmt->execute([$pacienteId, $_SESSION['usuario_id'], $motivo]);

                definir_mensagem('sucesso', 'Atendimento nº ' . $pdo->lastInsertId() . ' aberto. O paciente foi encaminhado para a fila de triagem.');
                redirecionar('atendimentos.php');

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $erros[] = 'Erro ao abrir o atendimento. Verifique se o paciente existe.';
            }
        }

        $_GET['paciente_id'] = $pacienteId;
    }

    if ($acao === 'cancelar') {
        $stmt = $pdo->prepare(
            "UPDATE atendimentos SET status = 'cancelado'
              WHERE id = ? AND status = 'aguardando_triagem'"
        );
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);

        if ($stmt->rowCount() > 0) {
            definir_mensagem('sucesso', 'Atendimento cancelado.');
        } else {
            definir_mensagem('erro', 'Só é possível cancelar atendimentos que ainda aguardam triagem.');
        }
        redirecionar('atendimentos.php');
    }
}

$paciente = null;
$aberto   = null;

if (!empty($_GET['paciente_id'])) {
    $stmt = $pdo->prepare(
        "SELECT p.id, p.nome, p.cpf, p.cns, p.data_nascimento, p.telefone, p.nome_mae
           FROM pacientes p WHERE p.id = ?"
    );
    $stmt->execute([(int) $_GET['paciente_id']]);
    $paciente = $stmt->fetch();

    if ($paciente) {
        $aberto = atendimento_em_aberto($pdo, $paciente['id']);
    }
}

$busca      = trim($_GET['busca'] ?? '');
$resultados = [];

if ($busca !== '') {
    $buscaCpf = so_numeros($busca);
    $sql = "SELECT id, nome, cpf, data_nascimento FROM pacientes WHERE nome LIKE ?";
    $parametros = ['%' . $busca . '%'];

    if ($buscaCpf !== '') {
        $sql .= " OR cpf LIKE ? OR cns = ?";
        $parametros[] = $buscaCpf . '%';
        $parametros[] = $buscaCpf;
    }
    $sql .= " ORDER BY nome LIMIT 30";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $resultados = $stmt->fetchAll();
}

$stmt = $pdo->prepare(
    "SELECT a.id, a.motivo, a.status, a.data_abertura, p.nome, p.cpf
       FROM atendimentos a
       INNER JOIN pacientes p ON p.id = a.paciente_id
      WHERE a.status IN ('aguardando_triagem', 'aguardando_consulta')
         OR DATE(a.data_abertura) = ?
      ORDER BY a.data_abertura DESC"
);
$stmt->execute([date('Y-m-d')]);
$atendimentos = $stmt->fetchAll();

$titulo = 'Atendimentos';
require __DIR__ . '/php/topo.php';
?>

<?php if ($paciente): ?>

    <section class="painel">
        <h2>Abrir atendimento</h2>

        <table class="tabela tabela-dados">
            <tr><th>Paciente</th><td><?= e($paciente['nome']) ?></td></tr>
            <tr><th>CPF</th><td><?= e(formatar_cpf($paciente['cpf'])) ?></td></tr>
            <tr><th>CNS</th><td><?= e($paciente['cns']) ?></td></tr>
            <tr><th>Nascimento</th><td><?= e(data_br($paciente['data_nascimento'])) ?> (<?= idade($paciente['data_nascimento']) ?> anos)</td></tr>
            <tr><th>Nome da mãe</th><td><?= e($paciente['nome_mae']) ?></td></tr>
        </table>

        <?php mostrar_erros($erros); ?>

        <?php if ($aberto): ?>
            <p class="alerta alerta-erro">
                Este paciente já está na fila (<?= e(nome_status_atendimento($aberto['status'])) ?>).
                Não é possível abrir outro atendimento agora.
            </p>
            <p><a href="atendimentos.php" class="botao botao-secundario">Voltar</a></p>
        <?php else: ?>
            <form method="POST" action="atendimentos.php">
                <?= campo_csrf() ?>
                <input type="hidden" name="acao" value="abrir">
                <input type="hidden" name="paciente_id" value="<?= (int) $paciente['id'] ?>">

                <div class="campo espaco-topo">
                    <label for="motivo">Motivo da solicitação</label>
                    <input type="text" id="motivo" name="motivo" maxlength="255" value="<?= e($motivo) ?>"
                           placeholder="Ex.: dor de cabeça há 2 dias" required autofocus>
                </div>

                <div class="acoes">
                    <button type="submit" class="botao">Abrir atendimento e enviar para triagem</button>
                    <a href="atendimentos.php" class="botao botao-secundario">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </section>

<?php else: ?>

    <section class="painel">
        <h2>1. Pesquisar paciente</h2>

        <form method="GET" action="atendimentos.php" class="busca">
            <input type="search" name="busca" placeholder="Nome, CPF ou CNS do paciente" value="<?= e($busca) ?>" autofocus>
            <button type="submit" class="botao">Pesquisar</button>
            <a href="pacientes.php#formulario" class="botao botao-secundario">Cadastrar novo paciente</a>
        </form>

        <?php if ($busca !== ''): ?>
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
                                <td><a href="atendimentos.php?paciente_id=<?= (int) $r['id'] ?>" class="botao botao-pequeno">Selecionar</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$resultados): ?>
                            <tr><td colspan="4" class="vazio">Paciente não encontrado. Cadastre-o primeiro.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

<section class="painel">
    <h2>Atendimentos em andamento e de hoje</h2>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Nº</th>
                    <th>Abertura</th>
                    <th>Paciente</th>
                    <th>Motivo</th>
                    <th>Situação</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($atendimentos as $a): ?>
                    <tr>
                        <td><?= (int) $a['id'] ?></td>
                        <td><?= e(data_hora_br($a['data_abertura'])) ?></td>
                        <td><?= e($a['nome']) ?><br><small><?= e(formatar_cpf($a['cpf'])) ?></small></td>
                        <td><?= e($a['motivo']) ?></td>
                        <td><?= e(nome_status_atendimento($a['status'])) ?></td>
                        <td>
                            <?php if ($a['status'] === 'aguardando_triagem'): ?>
                                <form method="POST" action="atendimentos.php" class="form-inline">
                                    <?= campo_csrf() ?>
                                    <input type="hidden" name="acao" value="cancelar">
                                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="botao botao-pequeno botao-perigo">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$atendimentos): ?>
                    <tr><td colspan="6" class="vazio">Nenhum atendimento hoje.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/php/rodape.php'; ?>
