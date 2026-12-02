"use strict";

const chaveProfessores = "edupainel.professores.v1";
const camposProfessor = ["nome", "disciplina", "email"];

function carregarProfessores() {
    const dados = JSON.parse(localStorage.getItem(chaveProfessores) ?? "[]");
    if (!Array.isArray(dados) || dados.some((professor) =>
        !professor || typeof professor.id !== "string" ||
        camposProfessor.some((campo) => typeof professor[campo] !== "string"))) {
        throw new Error("Formato de dados inválido.");
    }
    return dados;
}

function gravarProfessores(professores) {
    localStorage.setItem(chaveProfessores, JSON.stringify(professores));
}

function mostrarMensagem(texto, tipo) {
    const mensagem = document.querySelector("#mensagem");
    mensagem.className = "feedback " + tipo;
    mensagem.textContent = texto;
    mensagem.hidden = false;
}

function normalizar(texto) {
    return texto.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLocaleLowerCase("pt-BR");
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

    function renderizar() {
        try {
            const termo = normalizar(consulta);
            const professores = carregarProfessores()
                .filter((professor) => camposProfessor.some((campo) =>
                    normalizar(professor[campo]).includes(termo)))
                .sort((primeiro, segundo) => primeiro.nome.localeCompare(segundo.nome, "pt-BR"));
            corpo.replaceChildren(...professores.map((professor) =>
                criarLinhaProfessor(professor, excluirProfessor)));
            tabela.hidden = professores.length === 0;
            vazio.hidden = !tabela.hidden;
            if (tabela.hidden) {
                vazio.textContent = termo
                    ? "Nenhum professor corresponde à busca."
                    : "Nenhum professor cadastrado. Use Novo professor para começar.";
            }
        } catch {
            tabela.hidden = true;
            vazio.hidden = false;
            vazio.textContent = "Não foi possível carregar os cadastros neste navegador.";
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
            renderizar();
        }
    });

    async function excluirProfessor(cadastro) {
        const autorizado = await confirmarAcao({
            titulo: "Excluir professor?",
            descricao: "O cadastro será removido.",
            botao: "Excluir professor",
            perigosa: true,
            dados: [["Professor", cadastro.nome], ["E-mail", cadastro.email]]
        });
        if (!autorizado) {
            return;
        }

        try {
            const professores = carregarProfessores();
            const atualizados = professores.filter((professor) => professor.id !== cadastro.id);
            if (atualizados.length === professores.length) {
                mostrarMensagem("Esse cadastro já foi removido.", "error");
            } else {
                gravarProfessores(atualizados);
                mostrarMensagem("Professor excluído com sucesso.", "success");
            }
            renderizar();
            busca.focus();
        } catch {
            mostrarMensagem("Não foi possível excluir o professor. Tente novamente.", "error");
        }
    }

    const url = new URL(window.location.href);
    const resultado = url.searchParams.get("resultado");
    if (resultado === "cadastrado" || resultado === "atualizado") {
        mostrarMensagem("Professor " + resultado + " com sucesso.", "success");
        url.searchParams.delete("resultado");
        history.replaceState(null, "", url.href);
    }

    window.addEventListener("storage", (evento) => {
        if (evento.key === chaveProfessores || evento.key === null) {
            renderizar();
        }
    });
    renderizar();
}

function iniciarFormulario(formulario) {
    const id = new URLSearchParams(window.location.search).get("id");
    const edicao = id !== null;
    const entradas = camposProfessor.map((campo) => formulario.elements.namedItem(campo));

    try {
        if (edicao) {
            const professor = carregarProfessores().find((registro) => registro.id === id);
            if (!professor) {
                mostrarMensagem("Professor não encontrado. Volte à lista para selecionar um cadastro.", "error");
                return;
            }
            document.title = "Editar professor | EduPainel";
            document.querySelector("#titulo-formulario").textContent = "Editar professor";
            document.querySelector("#salvar-professor").textContent = "Revisar alterações";
            for (const entrada of entradas) {
                entrada.value = professor[entrada.name];
            }
        }
        formulario.hidden = false;
        protegerRascunho(formulario);
    } catch {
        mostrarMensagem("Não foi possível abrir o cadastro neste navegador.", "error");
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
            const professores = carregarProfessores();
            const professorId = id ?? Array.from(crypto.getRandomValues(new Uint32Array(4)), (parte) =>
                parte.toString(16).padStart(8, "0")).join("");
            const dados = { id: professorId };
            for (const entrada of entradas) {
                dados[entrada.name] = entrada.value;
            }

            if (edicao) {
                const indice = professores.findIndex((professor) => professor.id === id);
                if (indice === -1) {
                    mostrarMensagem("Esse cadastro foi removido. Volte à lista de professores.", "error");
                    return;
                }
                professores[indice] = dados;
            } else {
                professores.push(dados);
            }

            gravarProfessores(professores);
            const resultado = edicao ? "atualizado" : "cadastrado";
            window.location.assign("professores.html?resultado=" + resultado);
        } catch {
            mostrarMensagem("Não foi possível salvar o cadastro neste navegador.", "error");
        }
    });
}

const formularioProfessor = document.querySelector("#formulario-professor");
if (formularioProfessor) {
    iniciarFormulario(formularioProfessor);
} else {
    iniciarListagem();
}
