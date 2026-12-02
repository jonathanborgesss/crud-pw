<?php

require_once("conexao.php");

if ($_SERVER["REQUEST_METHOD"]=="POST")
    {
        $nome = trim($_POST['nome']);
        $idade = trim($_POST['idade']);
        $email = trim($_POST['email']);
        $cidade = trim($_POST['cidade']);

    if (!empty("$nome") && !empty("$idade") && !empty("$email") && !empty("$cidade"))
        {
            $stmt = $conn->prepare("INSERT INTO alunos (nome, idade, email, cidade) VALUES (?,?,?,?)");
            $stmt->bind_param("siss",$nome,$idade,$email,$cidade);

            if ($stmt->execute()) 
            {
               echo ("<h3>Aluno cadastrado com sucesso </h3>");
            }
            else
            {
                if ($conn->errno == 1062)
                    {
                        echo ("<h3>ALUNO JÁ CADASTRADO </h3>");
                    }
                else
                    {
                        echo ("<h3>Erro ao cadastrar o aluno </h3>");
                    }
            }
            $stmt->close();
        }
           
        else
            {
                  echo ("<h3>Por favor, preencher todos os campos</h3>");
            }

    }
    $conn->close();
?>