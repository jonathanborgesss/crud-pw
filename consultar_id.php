<?php
require_once("conexao.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = trim($_POST['id']);

    if (!empty($id)) {
        $stmt = $conn->prepare("SELECT id_alunos, nome, idade, email, cidade FROM alunos WHERE id_alunos = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<h3>ID: " . $row['id_alunos'] . "</h3>";
                echo "Nome: " . $row['nome'] . "<br>";
                echo "Idade: " . $row['idade'] . "<br>";
                echo "Email: " . $row['email'] . "<br>";
                echo "Cidade: " . $row['cidade'] . "<br><hr>";
            }
        } else {
            echo "<h3>Nenhum aluno encontrado com este ID.</h3>";
        }
        $stmt->close();
    } else {
        echo "<h3>Por favor, preencha o campo ID.</h3>";
    }
}
$conn->close();
?>