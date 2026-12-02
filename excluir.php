<?php
require_once("conexao.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = trim($_POST['id']);

    if (!empty($id)) {
        $stmt = $conn->prepare("DELETE FROM alunos WHERE id_alunos = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo "<h3>Aluno excluído com sucesso!</h3>";
            } else {
                echo "<h3>Nenhum aluno encontrado com este ID.</h3>";
            }
        } else {
            echo "<h3>Erro ao excluir o aluno.</h3>";
        }
        $stmt->close();
    } else {
        echo "<h3>Por favor, informe o ID do aluno a ser excluído.</h3>";
    }
}
$conn->close();
?>