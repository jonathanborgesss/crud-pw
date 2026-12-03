<?php
require_once("conexao.php");
require_once("includes/layout.php");

$mensagem = "";
$tipo = "error";
$alunos = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idRaw = trim($_POST["id"] ?? "");
    $id = filter_var($idRaw, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if ($id !== false) {
        $stmt = $conn->prepare("SELECT id_alunos, nome, idade, email, cidade FROM alunos WHERE id_alunos = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $alunos = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (count($alunos) === 0) {
            $mensagem = "Nenhum aluno encontrado com o ID " . $id . ".";
        }
    } else {
        $mensagem = "Por favor, informe um ID válido.";
    }
} else {
    $mensagem = "Informe um ID no formulário de consulta.";
}

$conn->close();

renderizarInicioPagina("Consultar por ID");
?>
                <div class="page-heading">
                    <h1>Resultado da consulta por ID</h1>
                </div>
                <?php if ($mensagem !== ""): ?>
                    <p class="feedback <?php echo escaparHtml($tipo); ?>" role="status"><?php echo escaparHtml($mensagem); ?></p>
                <?php endif; ?>
                <?php if (count($alunos) > 0): ?>
                    <section class="surface table-panel">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Nome</th>
                                        <th scope="col">Idade</th>
                                        <th scope="col">E-mail</th>
                                        <th scope="col">Cidade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alunos as $row): ?>
                                        <tr>
                                            <td><?php echo (int) $row["id_alunos"]; ?></td>
                                            <td><?php echo escaparHtml((string) $row["nome"]); ?></td>
                                            <td><?php echo (int) $row["idade"]; ?></td>
                                            <td><?php echo escaparHtml((string) $row["email"]); ?></td>
                                            <td><?php echo escaparHtml((string) $row["cidade"]); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>
                <div class="module-actions">
                    <a class="btn btn-primary" href="consultar_id.html">Nova consulta</a>
                    <a class="btn btn-outline-secondary" href="alunos.html">Voltar para Alunos</a>
                </div>
<?php
renderizarFimPagina();
