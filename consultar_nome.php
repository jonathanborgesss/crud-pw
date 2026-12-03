<?php
require_once("conexao.php");
require_once("includes/layout.php");

$mensagem = "";
$tipo = "error";
$alunos = [];
$termoBusca = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $termoBusca = trim($_POST["nome"] ?? "");

    if ($termoBusca !== "") {
        $termo = "%" . $termoBusca . "%";
        $stmt = $conn->prepare("SELECT id_alunos, nome, idade, email, cidade FROM alunos WHERE nome LIKE ? ORDER BY nome ASC");
        $stmt->bind_param("s", $termo);
        $stmt->execute();
        $result = $stmt->get_result();
        $alunos = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (count($alunos) === 0) {
            $mensagem = "Nenhum aluno encontrado para \"" . $termoBusca . "\".";
        }
    } else {
        $mensagem = "Por favor, preencha o campo nome.";
    }
} else {
    $mensagem = "Informe um nome no formulário de consulta.";
}

$conn->close();

renderizarInicioPagina("Consultar por nome");
?>
                <div class="page-heading">
                    <h1>Resultado da consulta por nome</h1>
                    <?php if ($termoBusca !== ""): ?>
                        <p>Pesquisa por “<?php echo escaparHtml($termoBusca); ?>”</p>
                    <?php endif; ?>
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
                    <a class="btn btn-primary" href="consultar_nome.html">Nova consulta</a>
                    <a class="btn btn-outline-secondary" href="alunos.html">Voltar para Alunos</a>
                </div>
<?php
renderizarFimPagina();
