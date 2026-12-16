(() => {
    const form = document.getElementById("mercato-form");
    const dati = document.getElementById("dati-mercato");
    if (!form || !dati) return;

    const { stato, operazione: op } = JSON.parse(dati.textContent);
    const { tipo } = op;
    const modello = form.querySelector("#modello-mercato");
    const righe = form.querySelector("#righe-mercato");
    const rosa = new Map(stato.giocatori.map(g => [g.id, g]));
    const campo = id => form.querySelector("#" + id);
    const numero = id => Number(campo(id).value);
    const mostra = (id, valore) => {
        campo(id).textContent = valore + " cr";
        campo(id).classList.toggle("negativo", valore < 0);
    };

    function nuovaRiga(giocatore = {}, ceduto = "") {
        const riga = modello.content.firstElementChild.cloneNode(true);
        riga.dataset.id = giocatore.id ?? "";
        riga.querySelector(".nome").value = giocatore.nome ?? "";
        riga.querySelector(".club").value = giocatore.club ?? "";
        riga.querySelector(".costo").value = giocatore.costo ?? "";
        if (tipo === "asta") riga.querySelector(".ruolo").value = giocatore.ruolo ?? "";
        if (tipo === "scambio") riga.querySelector(".ceduto select").value = ceduto;
        return riga;
    }

    function leggiGiocatore(riga) {
        return {
            id: riga.dataset.id,
            nome: riga.querySelector(".nome").value.trim(),
            club: riga.querySelector(".club").value.trim(),
            costo: Number(riga.querySelector(".costo").value),
            ruolo: tipo === "modifica" ? rosa.get(riga.dataset.id).ruolo : riga.querySelector(".ruolo").value
        };
    }

    function vuota(riga) {
        return [...riga.querySelectorAll("input, select")].every(c => !c.value && !c.validity.badInput);
    }

    // Una sola riga libera in fondo, anche dopo aver svuotato una coppia intermedia.
    function compattaScambio() {
        for (const riga of [...righe.children]) {
            if (riga !== righe.lastElementChild && vuota(riga)) riga.remove();
        }
        if (!righe.children.length || !vuota(righe.lastElementChild)) righe.append(nuovaRiga());
        const scelte = [...righe.querySelectorAll(".ceduto select")];
        const usati = new Set(scelte.map(s => s.value));
        for (const select of scelte) {
            for (const option of select.options) {
                const occupato = !!option.value && !option.selected && usati.has(option.value);
                option.hidden = option.disabled = occupato;
            }
            select.closest(".coppia").querySelector(".ruolo").value = rosa.get(select.value)?.ruolo ?? "";
        }
    }

    function aggiornaScambio() {
        compattaScambio();
        const ceduti = numero("ceduti");
        const ricevuti = numero("ricevuti");
        campo("ricevuti").setCustomValidity(ceduti && ricevuti ? "Indica il conguaglio in una sola direzione." : "");
        mostra("conguaglio", ricevuti - ceduti);
        mostra("residui", stato.saldo + ricevuti - ceduti);
        const uscite = [...righe.querySelectorAll(".ceduto select")]
            .filter(s => s.value).map(s => ({ id: s.value, stella: false }));
        return { nome: campo("avversaria").value, ceduti, ricevuti, uscite, bonus: 0 };
    }

    function aggiornaAsta(entrate) {
        const bonus = numero("bonus");
        const uscite = [];
        const reparti = { P: 3, D: 8, C: 8, A: 6 };
        const conteggio = { ...reparti };
        let rimborsi = 0;
        for (const riga of form.querySelectorAll(".svincolo")) {
            const g = stato.giocatori[riga.dataset.indice];
            const selezione = riga.querySelector(".selezione").checked;
            const stella = riga.querySelector(".stella");
            stella.disabled = !selezione;
            if (!selezione) stella.checked = false;
            const valore = stella.checked ? g.costo : Math.max(1, Math.floor(g.costo / 2));
            riga.querySelector("output").value = selezione ? "+" + valore + " cr" : "—";
            if (selezione) {
                uscite.push({ id: g.id, stella: stella.checked });
                conteggio[g.ruolo]--;
                rimborsi += valore;
            }
        }
        const budget = stato.saldo + bonus + rimborsi;
        const spesa = entrate.reduce((totale, g) => totale + g.costo, 0);
        mostra("rimborsi", rimborsi);
        mostra("aggiuntivi", bonus);
        mostra("entrate", bonus + rimborsi);
        mostra("budget", budget);
        mostra("somma-svincoli", rimborsi);
        mostra("somma-entrate", bonus + rimborsi);
        mostra("disponibile", budget);
        mostra("spesa", -spesa);
        mostra("residui", budget - spesa);
        for (const g of entrate) if (g.ruolo) conteggio[g.ruolo]++;
        campo("composizione").replaceChildren(...Object.keys(reparti).map(ruolo => {
            const voce = document.createElement("span");
            voce.textContent = ruolo + " · " + conteggio[ruolo] + "/" + reparti[ruolo];
            voce.classList.toggle("negativo", conteggio[ruolo] !== reparti[ruolo]);
            return voce;
        }));
        return { nome: campo("sessione").value.trim(), bonus, uscite, ceduti: 0, ricevuti: 0 };
    }

    function aggiorna() {
        if (tipo === "modifica") {
            const giocatori = [...form.querySelectorAll(".riga-mercato")].map(leggiGiocatore);
            return { tipo, giocatori, saldo: numero("saldo") };
        }
        const scambio = tipo === "scambio" ? aggiornaScambio() : null;
        const entrate = [];
        for (const riga of righe.children) {
            const utilizzata = !vuota(riga);
            for (const campo of riga.querySelectorAll("input, select")) campo.required = utilizzata;
            riga.querySelector(".rimuovi").disabled = !!scambio && !utilizzata;
            if (utilizzata) entrate.push(leggiGiocatore(riga));
        }
        return { tipo, entrate, ...(scambio ?? aggiornaAsta(entrate)) };
    }

    if (tipo === "modifica") {
        campo("saldo").value = op.saldo ?? stato.saldo;
        const giocatori = new Map((op.giocatori ?? stato.giocatori).map(g => [g.id, g]));
        for (const posto of form.querySelectorAll(".correzione")) {
            const riga = nuovaRiga(giocatori.get(stato.giocatori[posto.dataset.indice].id));
            for (const input of riga.querySelectorAll("input")) input.required = true;
            posto.append(riga);
        }
    } else {
        if (tipo === "asta") {
            campo("sessione").value = op.nome ?? "";
            campo("bonus").value = op.bonus ?? 0;
            for (const riga of form.querySelectorAll(".svincolo")) {
                const g = stato.giocatori[riga.dataset.indice];
                const uscita = op.uscite?.find(u => u.id === g.id);
                riga.querySelector(".selezione").checked = !!uscita;
                riga.querySelector(".stella").checked = !!uscita?.stella;
            }
            campo("aggiungi").addEventListener("click", () => {
                const riga = nuovaRiga();
                righe.append(riga);
                riga.querySelector(".nome").focus();
                aggiorna();
            });
        } else {
            campo("avversaria").value = op.nome ?? "";
            campo("ceduti").value = op.ceduti || "";
            campo("ricevuti").value = op.ricevuti || "";
        }
        op.entrate?.forEach((g, i) => righe.append(nuovaRiga(g, op.uscite?.[i]?.id)));
        if (!righe.children.length) righe.append(nuovaRiga());
        righe.addEventListener("click", e => {
            if (!e.target.closest(".rimuovi")) return;
            e.target.closest(".riga-mercato").remove();
            aggiorna();
        });
        form.addEventListener("input", aggiorna);
        aggiorna();
    }

    form.addEventListener("submit", e => {
        const operazione = aggiorna();
        if (!form.reportValidity()) {
            e.preventDefault();
            return;
        }
        form.elements.operazione.value = JSON.stringify(operazione);
    });
    form.querySelector('button[type="submit"]').disabled = false;
})();
