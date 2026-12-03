<?php
require_once("conexao.php");
require_once("includes/layout.php");

$mensagem = "Informe o ID do aluno para realizar a exclusão.";
$tipo = "error";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idRaw = trim($_POST["id"] ?? "");
    $id = filter_var($idRaw, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if ($id !== false) {
        try {
            $stmt = $conn->prepare("DELETE FROM alunos WHERE id_alunos = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $mensagem = "Aluno excluído com sucesso!";
                $tipo = "success";
            } else {
                $mensagem = "Nenhum aluno encontrado com o ID " . $id . ".";
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $mensagem = "Erro ao excluir o aluno.";
        }
    } else {
        $mensagem = "Por favor, informe um ID de aluno válido.";
    }
}

$conn->close();

renderizarInicioPagina("Excluir aluno");
?>
                <div class="page-heading">
                    <h1>Excluir aluno</h1>
                </div>
                <p class="feedback <?php echo escaparHtml($tipo); ?>" role="status"><?php echo escaparHtml($mensagem); ?></p>
                <div class="module-actions">
                    <a class="btn btn-outline-secondary" href="excluir.html">Excluir outro aluno</a>
                    <a class="btn btn-primary" href="alunos.html">Voltar para Alunos</a>
                </div>
<?php
renderizarFimPagina();
