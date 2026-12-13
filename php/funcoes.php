<?php
date_default_timezone_set('America/Fortaleza');

function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function so_numeros($valor)
{
    return preg_replace('/\D/', '', (string) $valor);
}

function redirecionar($pagina)
{
    header('Location: ' . $pagina);
    exit;
}

function definir_mensagem($tipo, $texto)
{
    $_SESSION['mensagem'] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrar_mensagem()
{
    if (empty($_SESSION['mensagem'])) {
        return;
    }

    $m = $_SESSION['mensagem'];
    unset($_SESSION['mensagem']);

    echo '<p class="alerta alerta-' . e($m['tipo']) . '">' . e($m['texto']) . '</p>';
}

function mostrar_erros(array $erros)
{
    if (!$erros) {
        return;
    }

    echo '<div class="alerta alerta-erro"><ul>';
    foreach ($erros as $erro) {
        echo '<li>' . e($erro) . '</li>';
    }
    echo '</ul></div>';
}

function campo_csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function verificar_csrf()
{
    $enviado = $_POST['csrf'] ?? '';

    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        http_response_code(400);
        exit('Requisição inválida. Volte e tente novamente.');
    }
}

function cpf_valido($cpf)
{
    $cpf = so_numeros($cpf);

    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }

    return true;
}

function data_valida($data)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $data);
    return $d && $d->format('Y-m-d') === $data;
}

function numero_decimal($valor)
{
    $valor = str_replace(',', '.', trim((string) $valor));
    return is_numeric($valor) ? (float) $valor : null;
}

function formatar_cpf($cpf)
{
    $cpf = so_numeros($cpf);
    if (strlen($cpf) !== 11) {
        return $cpf;
    }
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function formatar_telefone($tel)
{
    $tel = so_numeros($tel);
    if (strlen($tel) === 11) {
        return '(' . substr($tel, 0, 2) . ') ' . substr($tel, 2, 5) . '-' . substr($tel, 7);
    }
    if (strlen($tel) === 10) {
        return '(' . substr($tel, 0, 2) . ') ' . substr($tel, 2, 4) . '-' . substr($tel, 6);
    }
    return $tel;
}

function data_br($data)
{
    if (!$data) {
        return '';
    }
    return date('d/m/Y', strtotime($data));
}

function data_hora_br($data)
{
    if (!$data) {
        return '';
    }
    return date('d/m/Y H:i', strtotime($data));
}

function idade($data_nascimento)
{
    $nascimento = new DateTime($data_nascimento);
    return $nascimento->diff(new DateTime('today'))->y;
}

function nome_perfil($perfil)
{
    $nomes = [
        'admin'         => 'Administrador',
        'recepcionista' => 'Recepcionista',
        'enfermeiro'    => 'Enfermeiro(a)',
        'medico'        => 'Médico(a)',
    ];
    return $nomes[$perfil] ?? $perfil;
}

function nome_status_atendimento($status)
{
    $nomes = [
        'aguardando_triagem'  => 'Aguardando triagem',
        'aguardando_consulta' => 'Aguardando consulta',
        'finalizado'          => 'Finalizado',
        'cancelado'           => 'Cancelado',
    ];
    return $nomes[$status] ?? $status;
}

function classe_risco($prioridade)
{
    if ((int) $prioridade === 1) {
        return 'risco risco-1';
    }
    if ((int) $prioridade === 2) {
        return 'risco risco-2';
    }
    return 'risco risco-3';
}
