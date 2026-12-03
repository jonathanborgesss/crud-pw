"use strict";

const endpointProfessores = "professores_api.php";
const camposProfessor = ["nome", "disciplina", "email"];

async function requisitarApi(url, opcoes = {}) {
    const resposta = await fetch(url, {
        headers: {
            "Accept": "application/json",
            ...(opcoes.body ? { "Content-Type": "application/json" } : {})
        },
        ...opcoes
    });

    let dados = {};
    try {
        dados = await resposta.json();
    } catch {
        dados = {};
    }

    if (!resposta.ok) {
        const erro = new Error(dados.erro || "Erro ao comunicar com o servidor.");
        erro.status = resposta.status;
        throw erro;
    }

    return dados;
}

async function carregarProfessores(termo = "") {
    const url = termo
        ? endpointProfessores + "?busca=" + encodeURIComponent(termo)
        : endpointProfessores;
    const dados = await requisitarApi(url);
    if (!Array.isArray(dados.professores)) {
        throw new Error("Formato de resposta inválido.");
    }
    return dados.professores;
}

async function carregarProfessorPorId(id) {
    const dados = await requisitarApi(endpointProfessores + "?id=" + encodeURIComponent(id));
    if (!dados.professor || typeof dados.professor.id !== "string") {
        throw new Error("Professor não encontrado.");
    }
    return dados.professor;
}

function mostrarMensagem(texto, tipo) {
    const mensagem = document.querySelector("#mensagem");
    mensagem.className = "feedback " + tipo;
    mensagem.textContent = texto;
    mensagem.hidden = false;
}

function criarLinhaProfessor(professor, aoExcluir) {
    const linha = document.createElement("tr");
    for (const campo of camposProfessor) {
        const celula = linha.insertCell();
        celula.textContent = professor[campo];
    }

    const acoes = document.createElement("div");
    acoes.className = "row-actions";

    const editar = document.createElement("a");
    editar.className = "btn btn-outline-secondary";
    editar.href = "professor-formulario.html?id=" + encodeURIComponent(professor.id);
    editar.textContent = "Editar";
    editar.setAttribute("aria-label", "Editar cadastro de " + professor.nome);

    const excluir = document.createElement("button");
    excluir.className = "btn btn-outline-danger";
    excluir.type = "button";
    excluir.textContent = "Excluir";
    excluir.setAttribute("aria-label", "Excluir cadastro de " + professor.nome);
    excluir.addEventListener("click", () => aoExcluir(professor));

    acoes.append(editar, excluir);
    linha.insertCell().append(acoes);
    return linha;
}

function iniciarListagem() {
    const tabela = document.querySelector("#tabela-professores");
    const corpo = document.querySelector("#professores");
    const vazio = document.querySelector("#lista-vazia");
    const busca = document.querySelector("#busca");
    const filtro = document.querySelector("#consulta-aplicada");
    let consulta = "";

    async function renderizar() {
        try {
            const professores = await carregarProfessores(consulta);
            corpo.replaceChildren(...professores.map((professor) =>
                criarLinhaProfessor(professor, excluirProfessor)));
            tabela.hidden = professores.length === 0;
            vazio.hidden = !tabela.hidden;
            if (tabela.hidden) {
                vazio.textContent = consulta
                    ? "Nenhum professor corresponde à busca."
                    : "Nenhum professor cadastrado. Use Novo professor para começar.";
            }
        } catch (erro) {
            tabela.hidden = true;
            vazio.hidden = false;
            vazio.textContent = erro.message || "Não foi possível carregar os cadastros do banco de dados.";
        }
    }

    document.querySelector("#consulta-professores").addEventListener("submit", async (evento) => {
        evento.preventDefault();
        const termo = busca.value.trim();
        if (await confirmarAcao({
            titulo: "Consultar professores?",
            descricao: termo ? "Confira o termo da pesquisa." : "Serão exibidos todos os cadastros.",
            botao: "Consultar",
            dados: termo ? [["Busca", termo]] : []
        })) {
            consulta = termo;
            filtro.textContent = consulta ? "Consulta por “" + consulta + "”" : "";
            filtro.hidden = !consulta;
            await renderizar();
        }
    });

    async function excluirProfessor(cadastro) {
        const autorizado = await confirmarAcao({
            titulo: "Excluir professor?",
            descricao: "O cadastro será removido do banco de dados.",
            botao: "Excluir professor",
            perigosa: true,
            dados: [["Professor", cadastro.nome], ["E-mail", cadastro.email]]
        });
        if (!autorizado) {
            return;
        }

        try {
            await requisitarApi(endpointProfessores, {
                method: "POST",
                body: JSON.stringify({ acao: "excluir", id: cadastro.id })
            });
            mostrarMensagem("Professor excluído com sucesso.", "success");
            await renderizar();
            busca.focus();
        } catch (erro) {
            mostrarMensagem(erro.message || "Não foi possível excluir o professor. Tente novamente.", "error");
            await renderizar();
        }
    }

    const url = new URL(window.location.href);
    const resultado = url.searchParams.get("resultado");
    if (resultado === "cadastrado" || resultado === "atualizado") {
        mostrarMensagem("Professor " + resultado + " com sucesso.", "success");
        url.searchParams.delete("resultado");
        history.replaceState(null, "", url.href);
    }

    renderizar();
}

async function iniciarFormulario(formulario) {
    const id = new URLSearchParams(window.location.search).get("id");
    const edicao = id !== null && id.trim() !== "";
    const entradas = camposProfessor.map((campo) => formulario.elements.namedItem(campo));

    try {
        if (edicao) {
            const professor = await carregarProfessorPorId(id);
            document.title = "Editar professor | EduPainel";
            document.querySelector("#titulo-formulario").textContent = "Editar professor";
            document.querySelector("#salvar-professor").textContent = "Revisar alterações";
            for (const entrada of entradas) {
                entrada.value = professor[entrada.name];
            }
        }
        formulario.hidden = false;
        protegerRascunho(formulario);
    } catch (erro) {
        mostrarMensagem(erro.message || "Não foi possível abrir o cadastro no banco de dados.", "error");
        return;
    }

    formulario.addEventListener("submit", async (evento) => {
        evento.preventDefault();
        for (const entrada of entradas) {
            entrada.value = entrada.value.trim();
        }
        if (!formulario.reportValidity()) {
            return;
        }

        const autorizado = await confirmarAcao({
            titulo: edicao ? "Salvar alterações do professor?" : "Cadastrar professor?",
            descricao: "Confira os dados antes de salvar.",
            botao: edicao ? "Salvar alterações" : "Salvar professor",
            dados: dadosParaConferencia(formulario)
        });
        if (!autorizado) {
            return;
        }

        try {
            const payload = {
                acao: edicao ? "atualizar" : "cadastrar"
            };
            if (edicao) {
                payload.id = id;
            }
            for (const entrada of entradas) {
                payload[entrada.name] = entrada.value;
            }

            await requisitarApi(endpointProfessores, {
                method: "POST",
                body: JSON.stringify(payload)
            });

            const resultado = edicao ? "atualizado" : "cadastrado";
            window.location.assign("professores.html?resultado=" + resultado);
        } catch (erro) {
            mostrarMensagem(erro.message || "Não foi possível salvar o cadastro no banco de dados.", "error");
        }
    });
}

const formularioProfessor = document.querySelector("#formulario-professor");
if (formularioProfessor) {
    iniciarFormulario(formularioProfessor);
} else {
    iniciarListagem();
}
