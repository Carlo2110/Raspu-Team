(() => {
    const calendario = document.getElementById("calendario-giornata");
    const stato = document.getElementById("calendario-stato");
    if (!calendario || !stato || !window.fetch || !window.AbortController || !history.pushState) return;

    document.documentElement.classList.add("calendario-senza-ricarica");
    let richiestaInCorso = null;

    async function cambiaGiornata(indirizzo, aggiungiCronologia) {
        if (richiestaInCorso?.indirizzo === indirizzo.href
            && richiestaInCorso.aggiungiCronologia === aggiungiCronologia) return;
        richiestaInCorso?.controller.abort();
        const controller = new AbortController();
        const richiesta = { indirizzo: indirizzo.href, aggiungiCronologia, controller };
        richiestaInCorso = richiesta;
        calendario.setAttribute("aria-busy", "true");

        try {
            const risposta = await fetch(indirizzo, { cache: "no-store", signal: controller.signal });
            if (!risposta.ok || risposta.redirected) throw new Error("Giornata non disponibile");
            const pagina = new DOMParser().parseFromString(await risposta.text(), "text/html");
            if (controller.signal.aborted) return;

            const giornata = pagina.getElementById(calendario.id);
            const selezione = giornata?.querySelector("#giornata-campionato");
            if (!selezione) throw new Error("Giornata non disponibile");

            const attivo = document.activeElement;
            const controllo = calendario.contains(attivo) ? attivo.dataset.calendarioControllo : null;
            const { scrollX, scrollY } = window;
            calendario.replaceChildren(...giornata.children);
            if (controllo) {
                const corrispondente = calendario.querySelector(`[data-calendario-controllo="${controllo}"]`)
                    ?? calendario.querySelector("#giornata-campionato");
                corrispondente.focus({ preventScroll: true });
            }
            window.scrollTo({ left: scrollX, top: scrollY, behavior: "instant" });
            if (aggiungiCronologia && indirizzo.href !== location.href) {
                history.pushState(null, "", indirizzo);
            }
            stato.textContent = `${selezione.value}ª giornata`;
        } catch {
            if (!controller.signal.aborted) {
                if (aggiungiCronologia) location.assign(indirizzo);
                else location.reload();
            }
        } finally {
            if (richiestaInCorso === richiesta) {
                richiestaInCorso = null;
                calendario.removeAttribute("aria-busy");
            }
        }
    }

    calendario.addEventListener("click", (evento) => {
        const freccia = evento.target.closest("a[data-calendario-controllo]");
        if (!freccia || evento.defaultPrevented || evento.button !== 0
            || evento.altKey || evento.ctrlKey || evento.metaKey || evento.shiftKey) return;

        evento.preventDefault();
        cambiaGiornata(new URL(freccia.href), true);
    });

    calendario.addEventListener("submit", (evento) => {
        if (evento.defaultPrevented) return;
        const modulo = evento.target;
        const indirizzo = new URL(modulo.action);
        indirizzo.search = new URLSearchParams(new FormData(modulo)).toString();
        evento.preventDefault();
        cambiaGiornata(indirizzo, true);
    });

    window.addEventListener("popstate", () => cambiaGiornata(new URL(location.href), false));
})();
