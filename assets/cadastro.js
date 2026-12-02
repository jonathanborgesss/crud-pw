"use strict";

for (const formulario of document.querySelectorAll(".record-panel form")) {
    const campos = formulario.querySelectorAll("input[required]");
    let focoAgendado = false;

    for (const campo of campos) {
        const erro = document.createElement("p");
        erro.className = "record-field-error";
        erro.id = campo.id + "-erro";
        erro.hidden = true;
        campo.after(erro);

        function atualizarErro() {
            const { validity } = campo;
            erro.hidden = validity.valid;
            if (validity.valid) {
                campo.removeAttribute("aria-invalid");
                campo.removeAttribute("aria-describedby");
                return;
            }

            const rotulo = campo.labels[0].textContent.trim();
            erro.textContent = campo.validationMessage;
            if (validity.badInput) {
                erro.textContent = "Informe um número válido.";
            } else if (validity.valueMissing) {
                erro.textContent = "Preencha o campo " + rotulo + ".";
            } else if (validity.typeMismatch && campo.type === "email") {
                erro.textContent = "Informe um e-mail válido, como nome@escola.com.";
            } else if (validity.rangeUnderflow || validity.stepMismatch) {
                erro.textContent = "Informe um número inteiro a partir de " + campo.min + ".";
            }
            campo.setAttribute("aria-invalid", "true");
            campo.setAttribute("aria-describedby", erro.id);
        }

        campo.addEventListener("invalid", (evento) => {
            evento.preventDefault();
            atualizarErro();
            if (!focoAgendado) {
                focoAgendado = true;
                requestAnimationFrame(() => {
                    formulario.querySelector("input:invalid")?.focus();
                    focoAgendado = false;
                });
            }
        });

        campo.addEventListener("input", () => {
            if (!erro.hidden) {
                atualizarErro();
            }
        });
    }
}
