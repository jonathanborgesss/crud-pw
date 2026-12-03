"use strict";

const painelAlunos = document.querySelector("#lista-alunos");
const tabelaAlunos = painelAlunos.querySelector(".table-responsive");
const corpoAlunos = painelAlunos.querySelector("tbody");
const statusAlunos = painelAlunos.querySelector("[role=status]");
const estadoAlunos = painelAlunos.querySelector(".empty-state");
const formularioBusca = document.querySelector("#busca-alunos");
const filtroCidade = document.querySelector("#filtro-cidade");
const filtroIdade = document.querySelector("#filtro-idade");
let buscaEmAndamento;
let alunosEncontrados = [];
let buscaAplicada = "";

function preencherOpcoesAlunos(alunos) {
    for (const [select, campo, titulo] of [
        [filtroCidade, "cidade", "Todas as cidades"], [filtroIdade, "idade", "Todas as idades"]
    ]) {
        const selecionado = select.value;
        const valores = [...new Set(alunos.map((aluno) => String(aluno[campo])))];
        valores.sort((a, b) => a.localeCompare(b, "pt-BR", { numeric: true }));
        select.replaceChildren(new Option(titulo, ""), ...valores.map((valor) => new Option(valor, valor)));
        if (valores.includes(selecionado)) select.value = selecionado;
        select.disabled = valores.length === 0;
    }
}

function exibirAlunos() {
    const alunos = alunosEncontrados.filter((aluno) => (!filtroCidade.value || aluno.cidade === filtroCidade.value)
        && (!filtroIdade.value || String(aluno.idade) === filtroIdade.value));
    corpoAlunos.replaceChildren(...alunos.map(linhaAluno));
    statusAlunos.textContent = new Intl.NumberFormat("pt-BR").format(alunos.length) +
        (alunos.length === 1 ? " aluno encontrado" : " alunos encontrados");
    tabelaAlunos.hidden = alunos.length === 0;
    estadoAlunos.hidden = alunos.length !== 0;
    estadoAlunos.textContent = buscaAplicada || filtroCidade.value || filtroIdade.value
        ? "Nenhum aluno corresponde à busca ou aos filtros." : "Ainda não há alunos cadastrados.";
}

for (const filtro of [filtroCidade, filtroIdade]) filtro.addEventListener("change", exibirAlunos);
document.querySelector("#limpar-alunos").addEventListener("click", () => {
    formularioBusca.reset();
    filtroCidade.value = "";
    filtroIdade.value = "";
    listarAlunos();
});

function linhaAluno(aluno) {
    const linha = document.createElement("tr");
    for (const valor of [aluno.nome, aluno.id, aluno.cidade, aluno.idade, aluno.email]) {
        linha.insertCell().textContent = valor;
    }

    const acoes = document.createElement("div");
    acoes.className = "row-actions";
    const editar = document.createElement("a");
    editar.className = "btn btn-outline-secondary";
    editar.href = "alterar.php?id=" + encodeURIComponent(aluno.id);
    editar.textContent = "Editar";
    editar.setAttribute("aria-label", "Editar " + aluno.nome);

    const excluir = document.createElement("button");
    excluir.className = "btn btn-outline-danger";
    excluir.type = "button";
    excluir.textContent = "Excluir";
    excluir.setAttribute("aria-label", "Excluir " + aluno.nome);

    const formulario = document.createElement("form");
    formulario.method = "post";
    formulario.action = "excluir.php";
    const id = document.createElement("input");
    id.type = "hidden";
    id.name = "id";
    id.value = aluno.id;
    formulario.append(id, excluir);
    excluir.addEventListener("click", async () => {
        if (await confirmarAcao({
            titulo: "Excluir aluno?",
            descricao: "O cadastro será removido do banco de dados.",
            botao: "Excluir aluno",
            perigosa: true,
            dados: [["Aluno", aluno.nome], ["ID", aluno.id]]
        })) {
            formulario.submit();
        }
    });

    acoes.append(editar, formulario);
    linha.insertCell().append(acoes);
    return linha;
}

async function listarAlunos(busca = "") {
    buscaEmAndamento?.abort();
    const consulta = new AbortController();
    buscaEmAndamento = consulta;
    tabelaAlunos.hidden = true;
    estadoAlunos.hidden = true;
    statusAlunos.textContent = "Carregando alunos…";

    try {
        const parametros = new URLSearchParams({ recurso: "alunos", busca });
        const resposta = await fetch("painel_api.php?" + parametros, { signal: consulta.signal });
        if (!resposta.ok) throw new Error("Consulta indisponível");
        const { alunos } = await resposta.json();
        alunosEncontrados = alunos;
        buscaAplicada = busca;
        if (!busca || (filtroCidade.disabled && filtroIdade.disabled)) preencherOpcoesAlunos(alunos);
        exibirAlunos();
    } catch (erro) {
        if (erro.name !== "AbortError") {
            statusAlunos.textContent = "Não foi possível carregar os alunos. Tente consultar novamente.";
        }
    }
}

formularioBusca.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const busca = formularioBusca.elements.busca.value.trim();
    if (await confirmarAcao({
        titulo: "Consultar alunos?",
        descricao: busca ? "Confira o termo da pesquisa." : "A busca por texto será limpa.",
        botao: "Consultar",
        dados: busca ? [["Nome, e-mail ou ID", busca]] : []
    })) {
        listarAlunos(busca);
    }
});

const paginaAlunos = new URL(window.location.href);
if (paginaAlunos.searchParams.get("resultado") === "atualizado") {
    document.querySelector("#aluno-atualizado").hidden = false;
    paginaAlunos.searchParams.delete("resultado");
    history.replaceState(null, "", paginaAlunos);
}

listarAlunos();
window.addEventListener("pageshow", (evento) => {
    if (evento.persisted) listarAlunos(buscaAplicada);
});
