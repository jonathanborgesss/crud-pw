<?php
require_once("conexao.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome']);

    if (!empty($nome)) {
        $termo = "%" . $nome . "%";
        $stmt = $conn->prepare("SELECT id_alunos, nome, idade, email, cidade FROM alunos WHERE nome LIKE ?");
        $stmt->bind_param("s", $termo);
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
            echo "<h3>Nenhum aluno encontrado com este nome.</h3>";
        }
        $stmt->close();
    } else {
        echo "<h3>Por favor, preencha o campo nome.</h3>";
    }
}
$conn->close();
?>