<?php
require_once("conexao.php");

$mensagem = "";
$aluno = null;

// ETAPA 1: Buscar o aluno pelo ID para preencher o formulário
$buscaPost = $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["buscar_id"]);
$buscaDireta = $_SERVER["REQUEST_METHOD"] === "GET" && array_key_exists("id", $_GET);
if ($buscaPost || $buscaDireta) {
    $idRaw = $buscaDireta ? $_GET["id"] : ($_POST["id"] ?? "");
    $id = filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($id !== false) {
        $stmt = $conn->prepare("SELECT id_alunos, nome, idade, email, cidade FROM alunos WHERE id_alunos = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $aluno = $result->fetch_assoc();
        } else {
            $mensagem = "Nenhum aluno encontrado com o ID informado.";
        }
        $stmt->close();
    } else {
        $mensagem = "Por favor, digite um ID válido.";
    }
}

// ETAPA 2: Executar a alteração dos dados no banco de dados após a edição nos inputs
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['atualizar'])) {
    $idRaw = trim($_POST['id'] ?? '');
    $id = filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nome = trim($_POST['nome'] ?? '');
    $idadeRaw = trim($_POST['idade'] ?? '');
    $idade = filter_var($idadeRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $email = trim($_POST['email'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');

    if ($id !== false) {
        $aluno = ["id_alunos" => $id, "nome" => $nome, "idade" => $idadeRaw, "email" => $email, "cidade" => $cidade];
    }

    if ($id !== false && $nome !== '' && $idade !== false && $email !== '' && $cidade !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensagem = "Por favor, informe um e-mail válido.";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE alunos SET nome = ?, idade = ?, email = ?, cidade = ? WHERE id_alunos = ?");
                $stmt->bind_param("sissi", $nome, $idade, $email, $cidade, $id);
                $stmt->execute();
                $alterados = $stmt->affected_rows;
                $stmt->close();
                $existe = $alterados > 0;
                if (!$existe) {
                    $busca = $conn->prepare("SELECT id_alunos FROM alunos WHERE id_alunos = ?");
                    $busca->bind_param("i", $id);
                    $busca->execute();
                    $existe = $busca->get_result()->num_rows > 0;
                    $busca->close();
                }
                if ($existe) {
                    header("Location: alunos.html?resultado=atualizado", true, 303);
                    exit;
                }
                $mensagem = "O cadastro não foi encontrado.";
                $aluno = null;
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1062) {
                    $mensagem = "Já existe outro aluno cadastrado com esse e-mail.";
                } else {
                    $mensagem = "Erro ao alterar as informações do aluno.";
                }
            }
        }
    } else {
        $mensagem = "Por favor, preencha todos os campos corretamente.";
    }
}
$conn->close();
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alterar aluno | EduPainel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/edupainel.css">
    <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
    
    <script src="assets/confirmacao.js" defer></script>
    <script src="assets/cadastro.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    <div class="app-layout">
        <aside class="sidebar">
            <a class="brand" href="index.html">
                <img class="brand-logo" src="assets/logo.svg" alt="" width="42" height="42">
                <span><strong>EduPainel</strong><small>Controle escolar</small></span>
            </a>
            <nav class="side-nav" aria-label="Menu principal">
                <a href="index.html"><span class="icon icon-home" aria-hidden="true"></span> Início</a>
                <a href="alunos.html" aria-current="page"><span class="icon icon-students" aria-hidden="true"></span> Alunos</a>
                <a href="professores.html"><span class="icon icon-teacher" aria-hidden="true"></span> Professores</a>
            </nav>
        </aside>
        <div class="workspace">
            <header class="topbar">
                <span>Sistema de Controle Escolar</span>
                <span class="topbar-location">Alunos</span>
            </header>
            <main id="conteudo" class="content record-screen">

                <a class="back-link" href="alunos.html"><span aria-hidden="true">←</span> Alunos</a>

                <?php if ($mensagem !== ""): ?>
                    <p class="feedback error response-note" role="alert"><?php echo htmlspecialchars($mensagem, ENT_QUOTES, "UTF-8"); ?></p>
                <?php endif; ?>

                <section class="surface form-panel record-panel<?php echo $aluno !== null ? " entry-panel" : ""; ?>">
                    <header class="record-header">
                        <span class="record-icon" aria-hidden="true"><span class="icon icon-students"></span></span>
                        <h1>Alterar aluno</h1>
                        <?php if ($aluno === null): ?>
                            <p>Informe o ID do aluno para abrir o cadastro.</p>
                        <?php else: ?>
                            <p>Cadastro nº <?php echo (int) $aluno["id_alunos"]; ?></p>
                        <?php endif; ?>
                    </header>
                    <?php if ($aluno === null): ?>
                        <form action="alterar.php" method="post" data-confirmar="Buscar aluno?" data-descricao="Confira o ID para abrir o cadastro.">
                            <div class="entry-fields record-id">
                                <label class="form-label" for="id">ID do aluno</label>
                                <input class="form-control" type="number" name="id" id="id" min="1" required>
                            </div>
                            <div class="form-actions">
                            <a class="btn btn-outline-secondary" href="alunos.html">Cancelar</a>
                                <button class="btn btn-primary" name="buscar_id" value="1" type="submit">Buscar aluno</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <form class="entry-edit" action="alterar.php" method="post" data-confirmar="Salvar alterações do aluno?" data-botao="Salvar alterações" data-descricao="Confira os dados atualizados do cadastro.">
                            <input type="hidden" name="id" value="<?php echo (int) $aluno["id_alunos"]; ?>">
                            <div class="entry-fields">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="nome">Nome completo</label>
                                        <input class="form-control" type="text" name="nome" id="nome" autocomplete="name" value="<?php echo htmlspecialchars((string) $aluno["nome"], ENT_QUOTES, "UTF-8"); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-age">
                                        <label class="form-label" for="idade">Idade</label>
                                        <input class="form-control" type="number" name="idade" id="idade" autocomplete="off" min="1" value="<?php echo htmlspecialchars((string) $aluno["idade"], ENT_QUOTES, "UTF-8"); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-email">
                                        <label class="form-label" for="email">E-mail</label>
                                        <input class="form-control" type="email" name="email" id="email" autocomplete="email" value="<?php echo htmlspecialchars((string) $aluno["email"], ENT_QUOTES, "UTF-8"); ?>" required>
                                    </div>
                                    <div class="col-md-6 entry-city">
                                        <label class="form-label" for="cidade">Cidade</label>
                                        <input class="form-control" type="text" name="cidade" id="cidade" autocomplete="address-level2" value="<?php echo htmlspecialchars((string) $aluno["cidade"], ENT_QUOTES, "UTF-8"); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-actions">
                            <a class="btn btn-outline-secondary" href="alunos.html">Cancelar</a>
                                <button class="btn btn-primary" name="atualizar" value="1" type="submit">Revisar alterações</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
