"use strict";

const dialogoAcao = document.createElement("dialog");
dialogoAcao.className = "confirm-dialog";
dialogoAcao.setAttribute("aria-labelledby", "confirmacao-titulo");
dialogoAcao.setAttribute("aria-describedby", "confirmacao-descricao");
dialogoAcao.innerHTML = `
    <h2 id="confirmacao-titulo"></h2>
    <p id="confirmacao-descricao"></p>
    <dl class="confirmation-details" hidden></dl>
    <form method="dialog" class="form-actions">
        <button class="btn btn-outline-secondary" value="cancelar" autofocus>Cancelar</button>
        <button class="btn" value="confirmar"></button>
    </form>
`;
document.body.append(dialogoAcao);

let concluirConfirmacao;

function encerrarConfirmacao(autorizado) {
    dialogoAcao.close();
    concluirConfirmacao(autorizado);
    concluirConfirmacao = undefined;
}

dialogoAcao.querySelector("form").addEventListener("submit", (evento) => {
    evento.preventDefault();
    encerrarConfirmacao(evento.submitter?.value === "confirmar");
});

dialogoAcao.addEventListener("cancel", (evento) => {
    evento.preventDefault();
    encerrarConfirmacao(false);
});

function confirmarAcao({ titulo, descricao, botao, perigosa = false, dados = [] }) {
    if (dialogoAcao.open) {
        return Promise.resolve(false);
    }
    dialogoAcao.querySelector("h2").textContent = titulo;
    dialogoAcao.querySelector("p").textContent = descricao;

    const resumo = dialogoAcao.querySelector("dl");
    resumo.replaceChildren();
    resumo.hidden = dados.length === 0;
    for (const [rotulo, valor] of dados) {
        const termo = document.createElement("dt");
        const detalhe = document.createElement("dd");
        termo.textContent = rotulo;
        detalhe.textContent = valor;
        resumo.append(termo, detalhe);
    }

    const confirmar = dialogoAcao.querySelector('[value="confirmar"]');
    confirmar.textContent = botao;
    confirmar.className = perigosa ? "btn btn-danger" : "btn btn-primary";
    dialogoAcao.showModal();
    return new Promise((resolver) => {
        concluirConfirmacao = resolver;
    });
}

function dadosParaConferencia(formulario) {
    return [...formulario.querySelectorAll("input:not([type=hidden])")]
        .filter((campo) => campo.labels.length && campo.value.trim())
        .map((campo) => [campo.labels[0].textContent.trim(), campo.value.trim()]);
}

function protegerRascunho(formulario) {
    const cancelar = formulario.querySelector(".form-actions a");
    const estadoInicial = JSON.stringify([...new FormData(formulario)]);
    cancelar.addEventListener("click", async (evento) => {
        if (JSON.stringify([...new FormData(formulario)]) === estadoInicial) {
            return;
        }
        evento.preventDefault();
        if (await confirmarAcao({
            titulo: "Descartar alterações?",
            descricao: "Os dados preenchidos neste formulário serão descartados.",
            botao: "Descartar dados",
            perigosa: true
        })) {
            window.location.assign(cancelar.href);
        }
    });
}

for (const formulario of document.querySelectorAll("form[data-confirmar]")) {
    let autorizado = false;
    formulario.addEventListener("submit", async (evento) => {
        if (autorizado) {
            return;
        }
        evento.preventDefault();
        const botao = evento.submitter ?? formulario.querySelector('button[type="submit"]');
        const autorizadoPeloUsuario = await confirmarAcao({
            titulo: formulario.dataset.confirmar,
            descricao: formulario.dataset.descricao,
            botao: formulario.dataset.botao ?? botao.textContent.trim(),
            perigosa: formulario.dataset.perigosa === "true",
            dados: dadosParaConferencia(formulario)
        });
        if (autorizadoPeloUsuario) {
            autorizado = true;
            try {
                formulario.requestSubmit(botao);
            } finally {
                autorizado = false;
            }
        }
    });
    if (formulario.closest(".entry-panel")) {
        protegerRascunho(formulario);
    }
}
