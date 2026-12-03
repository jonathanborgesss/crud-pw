<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$server   = getenv('DB_HOST') ?: 'localhost';
$porta    = (int) (getenv('DB_PORT') ?: 3306);
$usuario  = getenv('DB_USER') ?: 'root';
$senhaEnv = getenv('DB_PASS');
$senha    = $senhaEnv !== false ? $senhaEnv : 'root'; // Informe aqui a senha do seu MySQL local, se houver
$banco    = getenv('DB_NAME') ?: 'Alunos';

function conectarBanco(): mysqli
{
    global $server, $usuario, $senha, $banco, $porta;
    $conexao = new mysqli($server, $usuario, $senha, $banco, $porta);
    $conexao->set_charset('utf8mb4');
    return $conexao;
}

if (!defined('EDUPAINEL_SEM_AUTO_CONEXAO')) {
    try {
        $conn = conectarBanco();
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        die('Falha na conexão com o banco de dados: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}
