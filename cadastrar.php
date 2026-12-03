<?php
require_once("conexao.php");
require_once("includes/layout.php");

$mensagem = "Envie o formulário de cadastro para registrar um aluno.";
$tipo = "error";
$idGerado = null;
$valores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome   = trim($_POST["nome"] ?? "");
    $idade  = trim($_POST["idade"] ?? "");
    $email  = trim($_POST["email"] ?? "");
    $cidade = trim($_POST["cidade"] ?? "");

    $valores = ["nome" => $nome, "idade" => $idade, "email" => $email, "cidade" => $cidade];
    $idadeInt = filter_var($idade, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if ($nome !== "" && $idadeInt !== false && $email !== "" && $cidade !== "") {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensagem = "Por favor, informe um e-mail válido.";
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO alunos (nome, idade, email, cidade) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("siss", $nome, $idadeInt, $email, $cidade);
                $stmt->execute();
                $idGerado = $conn->insert_id;
                $stmt->close();

                $mensagem = "Aluno cadastrado com sucesso! ID gerado: " . $idGerado . ".";
                $tipo = "success";
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    $mensagem = "Já existe um aluno cadastrado com este e-mail.";
                } else {
                    $mensagem = "Erro ao cadastrar o aluno.";
                }
            }
        }
    } else {
        $mensagem = "Por favor, preencha todos os campos corretamente.";
    }
}

$conn->close();

renderizarInicioPagina("Cadastrar aluno");
if ($tipo === "error" && $valores !== []) {
    require __DIR__ . "/includes/novo-aluno-tentar-novamente.php";
    renderizarFimPagina();
    exit;
}
?>
                <div class="page-heading">
                    <h1>Cadastrar aluno</h1>
                </div>
                <p class="feedback <?php echo escaparHtml($tipo); ?>" role="status"><?php echo escaparHtml($mensagem); ?></p>
                <div class="module-actions">
                    <a class="btn btn-primary" href="cadastro.html">Cadastrar outro aluno</a>
                    <a class="btn btn-outline-secondary" href="alunos.html">Voltar para Alunos</a>
                </div>
<?php
renderizarFimPagina();
