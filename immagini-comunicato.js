function mostraImmagineComunicato(img, nome) {
  const percorso = "img/comunicati/" + nome;
  if (["localhost", "127.0.0.1", "[::1]"].includes(location.hostname)) {
    img.addEventListener("error", () => {
      img.src = "https://rasputeam.altervista.org/" + percorso;
    }, { once: true });
  }
  img.src = percorso;
}

function apreEditorImmagini() {
  const editor = document.querySelector(".immagini-editor");
  if (!editor || typeof DataTransfer !== "function") return;

  const picker = editor.querySelector('input[type="file"]');
  const lista = editor.querySelector(".immagini-editor-lista");
  const errore = editor.querySelector(".immagini-errore");
  const immagini = JSON.parse(editor.dataset.immagini).map(nome => ({ nome }));
  const gestisci = document.createElement("input");
  gestisci.type = "hidden";
  gestisci.name = "gestisci_immagini";
  gestisci.value = "1";
  editor.append(gestisci);

  function azione(testo, esegui, disabilitato = false) {
    const pulsante = document.createElement("button");
    pulsante.type = "button";
    pulsante.textContent = testo;
    pulsante.disabled = disabilitato;
    pulsante.addEventListener("click", esegui);
    return pulsante;
  }

  function sposta(da, a) {
    const [immagine] = immagini.splice(da, 1);
    immagini.splice(a, 0, immagine);
    aggiorna();
    lista.children[a].querySelector("button:not(:disabled)")?.focus();
  }

  function aggiorna() {
    lista.replaceChildren();
    const file = new DataTransfer();
    immagini.forEach((immagine, indice) => {
      const voce = document.createElement("li");
      const foto = document.createElement("img");
      foto.alt = "";
      if (immagine.file) {
        file.items.add(immagine.file);
        foto.src = immagine.url;
      } else {
        mostraImmagineComunicato(foto, immagine.nome);
      }

      const nome = document.createElement("span");
      nome.textContent = indice === 0 ? "Copertina" : "Foto " + (indice + 1);
      const ordine = document.createElement("input");
      ordine.type = "hidden";
      ordine.name = "ordine_immagini[]";
      ordine.value = immagine.nome ?? "nuova";

      const pulsanti = document.createElement("div");
      pulsanti.className = "immagini-editor-azioni";
      if (indice > 0) pulsanti.append(azione("Usa come copertina", () => sposta(indice, 0)));
      pulsanti.append(
        azione("Su", () => sposta(indice, indice - 1), indice === 0),
        azione("Giù", () => sposta(indice, indice + 1), indice === immagini.length - 1),
        azione("Rimuovi", () => {
          if (immagine.url) URL.revokeObjectURL(immagine.url);
          immagini.splice(indice, 1);
          aggiorna();
          picker.focus();
        })
      );
      voce.append(foto, nome, ordine, pulsanti);
      lista.append(voce);
    });
    picker.files = file.files;
  }

  picker.addEventListener("change", () => {
    const nuovi = Array.from(picker.files);
    const totale = immagini.reduce((somma, immagine) => somma + (immagine.file?.size ?? 0), 0)
      + nuovi.reduce((somma, file) => somma + file.size, 0);
    if (immagini.length + nuovi.length > 8 || totale > 7 * 1024 * 1024
        || nuovi.some(file => file.size > 5 * 1024 * 1024)) {
      errore.textContent = "Puoi aggiungere fino a 8 immagini, massimo 5 MB per file e 7 MB per caricamento.";
      errore.hidden = false;
    } else {
      errore.hidden = true;
      for (const file of nuovi) immagini.push({ file, url: URL.createObjectURL(file) });
    }
    aggiorna();
  });

  aggiorna();
}

apreEditorImmagini();
