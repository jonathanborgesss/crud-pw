<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('EDUPAINEL_SEM_AUTO_CONEXAO', true);
require_once __DIR__ . '/conexao.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

$recurso = $_GET['recurso'] ?? 'resumo';
if ($recurso !== 'resumo' && $recurso !== 'alunos') {
    http_response_code(404);
    echo json_encode(['erro' => 'Consulta indisponível.']);
    exit;
}

try {
    $conn = conectarBanco();

    if ($recurso === 'alunos') {
        $entrada = $_GET['busca'] ?? '';
        $busca = is_string($entrada) ? trim($entrada) : '';
        $campos = 'SELECT id_alunos AS id, nome, idade, email, cidade FROM alunos';
        if ($busca === '') {
            $alunos = $conn->query($campos . ' ORDER BY nome, id_alunos')->fetch_all(MYSQLI_ASSOC);
        } else {
            $termo = '%' . strtr($busca, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $stmt = $conn->prepare($campos . " WHERE nome LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR id_alunos = ? ORDER BY nome, id_alunos");
            $id = filter_var($busca, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $stmt->bind_param('ssi', $termo, $termo, $id);
            $stmt->execute();
            $alunos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
        $dados = ['alunos' => $alunos];
    } else {
        $totais = $conn->query(
            'SELECT (SELECT COUNT(*) FROM alunos) AS alunos, (SELECT COUNT(*) FROM professores) AS professores'
        )->fetch_assoc();
        $dados = [
            'alunos' => (int) $totais['alunos'],
            'professores' => (int) $totais['professores'],
            'recentes' => null,
        ];

        try {
            $nomeEntrada = $_GET['nome'] ?? '';
            $nome = is_string($nomeEntrada) ? trim($nomeEntrada) : '';
            $termo = '%' . strtr($nome, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $tipo = $_GET['tipo'] ?? '';
            $tipo = in_array($tipo, ['Aluno', 'Professor'], true) ? $tipo : '';
            $dias = match ($_GET['dias'] ?? '') {
                '7' => 7,
                '30' => 30,
                default => 0,
            };
            $stmt = $conn->prepare(
                "SELECT nome, tipo, criado_em FROM (
                    SELECT id_alunos AS id, nome, 'Aluno' AS tipo, criado_em FROM alunos
                    UNION ALL
                    SELECT id_professores AS id, nome, 'Professor' AS tipo, criado_em FROM professores
                ) AS cadastros
                WHERE criado_em IS NOT NULL AND nome LIKE ? ESCAPE '!'
                    AND (? = '' OR tipo = ?)
                    AND (? = 0 OR criado_em >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL ? DAY))
                ORDER BY criado_em DESC, tipo, id DESC LIMIT 20"
            );
            $stmt->bind_param('sssii', $termo, $tipo, $tipo, $dias, $dias);
            $stmt->execute();
            $dados['recentes'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } catch (mysqli_sql_exception $erro) {
            // Bancos criados antes do campo criado_em ainda podem exibir os totais.
            if ((int) $erro->getCode() !== 1054) {
                throw $erro;
            }
        }
    }

    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (mysqli_sql_exception $erro) {
    http_response_code(503);
    echo json_encode(['erro' => 'Não foi possível consultar o banco de dados.'], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
