<?php
$usuario = "root";
$server = "localhost";
$senha = "";
$banco = "Alunos";

$conn = new mysqli($server, $usuario,  $senha, $banco);

if ($conn->connect_error){
    die ("falha na conexão com o banco de dados:". $conn->connect_error);
}

$conn->set_charset("utf8");
?>