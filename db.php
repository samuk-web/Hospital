<?php
$host = 'localhost';
$banco = 'vidasaude';
$usuario = 'root';
$senha = '';

$opcoes = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        $opcoes
    );

} catch (PDOException $erro) {

    error_log($erro->getMessage());

    http_response_code(500);
    exit("Erro ao conectar ao banco de dados. Verifique as configurações do MySQL.");
}
