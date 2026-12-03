<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

define('EDUPAINEL_SEM_AUTO_CONEXAO', true);
require_once('conexao.php');

function responderJson(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lerCorpoJson(): array
{
    $bruto = file_get_contents('php://input');
    if ($bruto === false || trim($bruto) === '') {
        return $_POST;
    }
    $decodificado = json_decode($bruto, true);
    if (!is_array($decodificado)) {
        responderJson(400, ['erro' => 'Requisição JSON inválida.']);
    }
    return $decodificado;
}

function validarDadosProfessor(array $entrada): array
{
    $nome = trim((string) ($entrada['nome'] ?? ''));
    $disciplina = trim((string) ($entrada['disciplina'] ?? ''));
    $email = trim((string) ($entrada['email'] ?? ''));

    if ($nome === '' || $disciplina === '' || $email === '') {
        responderJson(400, ['erro' => 'Preencha nome, disciplina e e-mail.']);
    }
    if (mb_strlen($nome) > 120 || mb_strlen($disciplina) > 100 || mb_strlen($email) > 254) {
        responderJson(400, ['erro' => 'Um ou mais campos excedem o tamanho máximo permitido.']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        responderJson(400, ['erro' => 'Informe um e-mail válido.']);
    }

    return [$nome, $disciplina, $email];
}

function validarId($valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        responderJson(400, ['erro' => 'ID de professor inválido.']);
    }
    return (int) $id;
}

function formatarProfessor(array $linha): array
{
    return [
        'id' => (string) $linha['id_professores'],
        'nome' => (string) $linha['nome'],
        'disciplina' => (string) $linha['disciplina'],
        'email' => (string) $linha['email'],
    ];
}

try {
    $conn = conectarBanco();
} catch (mysqli_sql_exception $e) {
    responderJson(500, ['erro' => 'Falha na conexão com o banco de dados MySQL.']);
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($metodo === 'GET') {
        if (isset($_GET['id']) && trim((string) $_GET['id']) !== '') {
            $id = validarId($_GET['id']);
            $stmt = $conn->prepare('SELECT id_professores, nome, disciplina, email FROM professores WHERE id_professores = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $linha = $resultado->fetch_assoc();
            $stmt->close();

            if (!$linha) {
                responderJson(404, ['erro' => 'Professor não encontrado.']);
            }
            responderJson(200, ['professor' => formatarProfessor($linha)]);
        }

        $busca = trim((string) ($_GET['busca'] ?? ''));
        if ($busca !== '') {
            $termo = '%' . $busca . '%';
            $stmt = $conn->prepare(
                'SELECT id_professores, nome, disciplina, email
                 FROM professores
                 WHERE nome LIKE ? OR disciplina LIKE ? OR email LIKE ? OR id_professores = ?
                 ORDER BY nome ASC'
            );
            $idBusca = filter_var($busca, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $stmt->bind_param('sssi', $termo, $termo, $termo, $idBusca);
        } else {
            $stmt = $conn->prepare(
                'SELECT id_professores, nome, disciplina, email
                 FROM professores
                 ORDER BY nome ASC'
            );
        }

        $stmt->execute();
        $resultado = $stmt->get_result();
        $professores = [];
        while ($linha = $resultado->fetch_assoc()) {
            $professores[] = formatarProfessor($linha);
        }
        $stmt->close();

        responderJson(200, ['professores' => $professores]);
    }

    if ($metodo === 'POST' || $metodo === 'PUT' || $metodo === 'DELETE') {
        $dados = lerCorpoJson();
        $acao = (string) ($dados['acao'] ?? match ($metodo) {
            'PUT' => 'atualizar',
            'DELETE' => 'excluir',
            default => 'cadastrar',
        });

        if ($acao === 'cadastrar') {
            [$nome, $disciplina, $email] = validarDadosProfessor($dados);
            try {
                $stmt = $conn->prepare('INSERT INTO professores (nome, disciplina, email) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $nome, $disciplina, $email);
                $stmt->execute();
                $novoId = (int) $conn->insert_id;
                $stmt->close();
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    responderJson(409, ['erro' => 'Já existe um professor cadastrado com este e-mail.']);
                }
                throw $e;
            }

            responderJson(201, [
                'professor' => [
                    'id' => (string) $novoId,
                    'nome' => $nome,
                    'disciplina' => $disciplina,
                    'email' => $email,
                ],
            ]);
        }

        if ($acao === 'atualizar') {
            $id = validarId($dados['id'] ?? ($_GET['id'] ?? null));
            [$nome, $disciplina, $email] = validarDadosProfessor($dados);

            $verifica = $conn->prepare('SELECT id_professores FROM professores WHERE id_professores = ?');
            $verifica->bind_param('i', $id);
            $verifica->execute();
            $existe = $verifica->get_result()->num_rows > 0;
            $verifica->close();

            if (!$existe) {
                responderJson(404, ['erro' => 'Esse cadastro foi removido. Volte à lista de professores.']);
            }

            try {
                $stmt = $conn->prepare('UPDATE professores SET nome = ?, disciplina = ?, email = ? WHERE id_professores = ?');
                $stmt->bind_param('sssi', $nome, $disciplina, $email, $id);
                $stmt->execute();
                $stmt->close();
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    responderJson(409, ['erro' => 'Já existe outro professor cadastrado com este e-mail.']);
                }
                throw $e;
            }

            responderJson(200, [
                'professor' => [
                    'id' => (string) $id,
                    'nome' => $nome,
                    'disciplina' => $disciplina,
                    'email' => $email,
                ],
            ]);
        }

        if ($acao === 'excluir') {
            $id = validarId($dados['id'] ?? ($_GET['id'] ?? null));
            $stmt = $conn->prepare('DELETE FROM professores WHERE id_professores = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $removidos = $stmt->affected_rows;
            $stmt->close();

            if ($removidos === 0) {
                responderJson(404, ['erro' => 'Esse cadastro já foi removido.']);
            }

            responderJson(200, ['ok' => true]);
        }

        responderJson(400, ['erro' => 'Ação não reconhecida.']);
    }

    responderJson(405, ['erro' => 'Método não permitido.']);
} catch (mysqli_sql_exception $e) {
    responderJson(500, ['erro' => 'Erro ao processar operação no banco de dados.']);
} finally {
    $conn->close();
}
