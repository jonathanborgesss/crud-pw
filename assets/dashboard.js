"use strict";

const formularioRecentes = document.querySelector("#filtros-recentes");
const recentes = document.querySelector("#recentes");
const tabelaRecentes = recentes.querySelector(".table-responsive");
const corpoRecentes = tabelaRecentes.querySelector("tbody");
const avisoRecentes = recentes.querySelector(".empty-state");
const statusRecentes = document.querySelector("#status-recentes");
let resumoEmAndamento;

async function carregarResumo(filtros = new URLSearchParams()) {
    resumoEmAndamento?.abort();
    const consulta = new AbortController();
    resumoEmAndamento = consulta;
    const indicadores = document.querySelectorAll("[data-total]");
    const situacao = document.querySelector("#situacao-dashboard");
    const formatarNumero = new Intl.NumberFormat("pt-BR");

    statusRecentes.textContent = "Consultando cadastros…";
    avisoRecentes.hidden = true;
    tabelaRecentes.hidden = true;

    try {
        const resposta = await fetch("painel_api.php?" + filtros, { cache: "no-store", signal: consulta.signal });
        if (!resposta.ok) throw new Error("Consulta indisponível");
        const dados = await resposta.json();
        for (const indicador of indicadores) {
            const total = dados[indicador.dataset.total];
            indicador.textContent = Number.isInteger(total) ? formatarNumero.format(total) : "—";
        }
        situacao.textContent = "";
        recentes.hidden = !Array.isArray(dados.recentes);
        if (recentes.hidden) return;

        corpoRecentes.replaceChildren();
        for (const registro of dados.recentes) {
            const linha = corpoRecentes.insertRow();
            const data = registro.criado_em.slice(0, 10).split("-").reverse().join("/");
            for (const valor of [registro.nome, registro.tipo, data]) {
                linha.insertCell().textContent = valor;
            }
        }

        const quantidade = dados.recentes.length;
        const filtrado = [...filtros.values()].some((valor) => valor.trim() !== "");
        statusRecentes.textContent = quantidade === 20 ? "Exibindo os 20 cadastros mais recentes." :
            quantidade === 1 ? "1 cadastro encontrado." : quantidade + " cadastros encontrados.";
        avisoRecentes.textContent = filtrado ? "Nenhum cadastro corresponde aos filtros." : "Ainda não há cadastros para exibir.";
        avisoRecentes.hidden = quantidade > 0;
        tabelaRecentes.hidden = quantidade === 0;
    } catch (erro) {
        if (erro.name === "AbortError") return;
        situacao.textContent = "Dados indisponíveis. Você ainda pode abrir os módulos pelos atalhos.";
        statusRecentes.textContent = "Não foi possível consultar os cadastros. Tente novamente.";
    }
}

function aplicarFiltrosRecentes() {
    carregarResumo(new URLSearchParams(new FormData(formularioRecentes)));
}

formularioRecentes.addEventListener("submit", (evento) => {
    evento.preventDefault();
    aplicarFiltrosRecentes();
});
formularioRecentes.addEventListener("reset", () => carregarResumo());
aplicarFiltrosRecentes();

window.addEventListener("pageshow", (evento) => {
    if (evento.persisted) aplicarFiltrosRecentes();
});
