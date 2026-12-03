<?php

function escaparHtml(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function renderizarInicioPagina(string $tituloPagina, string $localizacao = 'Alunos'): void
{
    $tituloEscapado = escaparHtml($tituloPagina);
    $localizacaoEscapada = escaparHtml($localizacao);
    echo <<<HTML
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$tituloEscapado} | EduPainel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/edupainel.css">
    <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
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
                <span class="topbar-location">{$localizacaoEscapada}</span>
            </header>
            <main id="conteudo" class="content">
                <a class="back-link" href="alunos.html"><span aria-hidden="true">←</span> Alunos</a>
HTML;
}

function renderizarFimPagina(): void
{
    echo <<<HTML
            </main>
        </div>
    </div>
</body>
</html>
HTML;
}
