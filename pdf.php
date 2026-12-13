<?php
require_once __DIR__ . '/php/auth.php';
require_once __DIR__ . '/php/pdf_simples.php';
exigir_perfil(['medico', 'enfermeiro']);

$atendimentoId = (int) ($_GET['atendimento'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT * FROM vw_historico_atendimentos WHERE atendimento_id = ? AND status = 'finalizado'"
);
$stmt->execute([$atendimentoId]);
$h = $stmt->fetch();

if (!$h) {
    definir_mensagem('erro', 'Documento indisponível: atendimento não encontrado ou não finalizado.');
    redirecionar('historico.php');
}

$stmt = $pdo->prepare(
    "SELECT p.cns, p.data_nascimento, p.genero, p.nome_mae, p.endereco, p.telefone,
            c.nome AS cidade, e.sigla
       FROM pacientes p
       INNER JOIN cidades c ON c.id = p.cidade_id
       INNER JOIN estados e ON e.id = c.estado_id
      WHERE p.id = ?"
);
$stmt->execute([$h['paciente_id']]);
$p = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT f.numero_conselho FROM consultas co
       INNER JOIN funcionarios f ON f.id = co.medico_id
      WHERE co.atendimento_id = ?"
);
$stmt->execute([$atendimentoId]);
$conselhoMedico = $stmt->fetchColumn();

function num($valor, $casas)
{
    return number_format((float) $valor, $casas, ',', '.');
}

$pdf = new PdfSimples();

$pdf->cabecalho('VidaSaúde', 'Registro de Atendimento nº ' . $h['atendimento_id']);

$pdf->secao('Paciente');
$pdf->campo('Nome:', $h['paciente_nome']);
$pdf->campo('CPF:', formatar_cpf($h['paciente_cpf']));
$pdf->campo('CNS:', $p['cns']);
$pdf->campo('Nascimento:', data_br($p['data_nascimento']) . ' (' . idade($p['data_nascimento']) . ' anos) - ' . $p['genero']);
$pdf->campo('Nome da mãe:', $p['nome_mae']);
$pdf->campo('Endereço:', $p['endereco'] . ' - ' . $p['cidade'] . '/' . $p['sigla']);
$pdf->campo('Telefone:', formatar_telefone($p['telefone']));

$pdf->secao('Atendimento');
$pdf->campo('Abertura:', data_hora_br($h['data_abertura']));
$pdf->campo('Motivo da procura:', $h['motivo']);

$pdf->secao('Triagem clínica');
$pdf->campo('Classificação de risco:', $h['risco']);
$pdf->campo('Temperatura:', num($h['temperatura'], 1) . ' °C');
$pdf->campo('Pressão arterial:', $h['pressao_arterial'] . ' mmHg');
$pdf->campo('Frequência cardíaca:', $h['frequencia_cardiaca'] . ' bpm');
$pdf->campo('Frequência respiratória:', $h['frequencia_respiratoria'] . ' rpm');
$pdf->campo('Glicemia:', $h['glicemia'] . ' mg/dL');
$pdf->campo('Peso / altura:', num($h['peso'], 2) . ' kg / ' . num($h['altura'], 2) . ' m');
$pdf->campo('IMC:', num($h['imc'], 2));
$pdf->campo('Alergias:', $h['alergias']);
$pdf->campo('Comorbidades:', $h['comorbidades']);
$pdf->campo('Observações:', $h['observacoes']);
$pdf->campo('Enfermeiro(a):', $h['enfermeiro_nome'] . ' - ' . data_hora_br($h['data_triagem']));

$pdf->secao('Consulta médica');
$pdf->campo('Queixa principal:', $h['queixa_principal']);
$pdf->campo('Anamnese:', $h['anamnese']);
$pdf->campo('CID:', $h['cid']);
$pdf->campo('Diagnóstico:', $h['diagnostico']);
$pdf->campo('Relato do diagnóstico:', $h['relato_diagnostico']);
$pdf->campo('Medicamentos:', $h['medicamentos']);
$pdf->campo('Data do atendimento:', data_br($h['data_atendimento']));
$pdf->campo('Horário final:', substr($h['horario_final'], 0, 5));

$pdf->assinatura(
    $h['medico_nome'],
    'Médico(a) responsável' . ($conselhoMedico ? ' - ' . $conselhoMedico : '')
);

$conteudo = $pdf->gerar('VidaSaúde - documento gerado em ' . date('d/m/Y H:i') . '.');

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="atendimento_' . $h['atendimento_id'] . '.pdf"');
header('Content-Length: ' . strlen($conteudo));
echo $conteudo;
