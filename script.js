/**
 * ARCHIVIO COMUNICATI
 */
let comunicati = [];

function caricaDatiPagina() {
  const sorgente = document.getElementById("dati-pagina");
  if (!sorgente) return;

  try {
    const dati = JSON.parse(sorgente.textContent);
    comunicati = dati.comunicati ?? [];
    caricaUltimoComunicatoHome();
    caricaListaComunicati();
    caricaSingoloComunicato();
  } catch (error) {
    console.error("Impossibile caricare i dati JSON:", error);
  }
}

function nomiImmaginiComunicato(articolo) {
  const nomi = articolo.immagini;
  return typeof mostraImmagineComunicato === "function" && Array.isArray(nomi)
    ? nomi.filter(nome => typeof nome === "string" && /^[a-f0-9]{32}\.(jpg|png|webp)$/.test(nome))
    : [];
}

function caricaUltimoComunicatoHome() {
  const elemTitolo = document.getElementById("home-comunicato-titolo");
  const elemEstratto = document.getElementById("home-comunicato-estratto");
  const elemLink = document.getElementById("home-comunicato-link");
  const elemData = document.getElementById("home-comunicato-data");

  const pubblicati = comunicati.filter(c => c.id !== "0");

  if (elemTitolo && pubblicati.length > 0) {
    const ultimo = pubblicati[0];
    elemTitolo.textContent = ultimo.titolo;
    elemEstratto.textContent = ultimo.estratto;
    elemLink.href = `comunicato.php?id=${encodeURIComponent(ultimo.id)}`;
    elemData.textContent = ultimo.data;
    const copertina = document.getElementById("home-comunicato-copertina");
    const [primaFoto] = nomiImmaginiComunicato(ultimo);
    if (copertina && primaFoto) {
      copertina.href = elemLink.href;
      copertina.setAttribute("aria-label", ultimo.titolo);
      mostraImmagineComunicato(copertina.querySelector("img"), primaFoto);
      copertina.hidden = false;
    }
  }
}

function caricaListaComunicati() {
  const container = document.getElementById("lista-comunicati");
  if (!container) return;

  container.replaceChildren();
  const pubblicati = comunicati.filter(c => c.id !== "0");

  const modello = document.createElement("template");
  modello.innerHTML = `
    <article class="card-sidebar" style="padding: 15px;">
      <small style="color: var(--amaranto); font-weight: bold;"></small>
      <h3 style="margin: 5px 0 10px 0;"></h3>
      <p style="font-weight: normal; margin-bottom: 10px;"></p>
      <a class="read-more">Leggi il comunicato completo →</a>
    </article>
  `;
  pubblicati.forEach(c => {
    const scheda = modello.content.cloneNode(true);
    scheda.querySelector("small").textContent = `COMUNICATO N. ${c.id} • ${c.data}`;
    scheda.querySelector("h3").textContent = c.titolo;
    scheda.querySelector("p").textContent = c.estratto;
    const url = `comunicato.php?id=${encodeURIComponent(c.id)}`;
    scheda.querySelector("a").href = url;
    const [primaFoto] = nomiImmaginiComunicato(c);
    if (primaFoto) {
      const card = scheda.querySelector("article");
      const testo = document.createElement("div");
      testo.append(...card.childNodes);
      const linkFoto = document.createElement("a");
      linkFoto.href = url;
      linkFoto.setAttribute("aria-label", c.titolo);
      const foto = document.createElement("img");
      foto.className = "copertina-comunicato";
      foto.alt = "";
      foto.loading = "lazy";
      mostraImmagineComunicato(foto, primaFoto);
      linkFoto.append(foto);
      card.classList.add("scheda-comunicato-con-foto");
      card.append(linkFoto, testo);
    }
    container.append(scheda);
  });
}

function copiaCorpoComunicato(html, destinazione) {
  const modello = document.createElement("template");
  modello.innerHTML = html;
  const tagConsentiti = new Set(["p", "strong", "br", "i", "b"]);

  function copiaNodi(origine, arrivo) {
    for (const nodo of origine.childNodes) {
      if (nodo.nodeType === Node.TEXT_NODE) {
        arrivo.append(nodo.textContent);
      } else if (nodo.namespaceURI === "http://www.w3.org/1999/xhtml" && tagConsentiti.has(nodo.localName)) {
        const elemento = document.createElement(nodo.localName);
        copiaNodi(nodo, elemento);
        arrivo.append(elemento);
      }
    }
  }

  destinazione.replaceChildren();
  copiaNodi(modello.content, destinazione);
}

function caricaSingoloComunicato() {
  const elemTitolo = document.getElementById("comunicato-titolo");
  const elemData = document.getElementById("comunicato-data");
  const elemTesto = document.getElementById("comunicato-testo");

  if (!elemTitolo) return;

  const params = new URLSearchParams(window.location.search);
  const id = params.get('id') || "1";
  
  const pubblicati = comunicati.filter(c => c.id !== "0");
  const articolo = comunicati.find(c => c.id === id) || pubblicati[0] || comunicati[0];

  if (!articolo) return;
  elemTitolo.textContent = articolo.titolo;
  elemData.textContent = `Pubblicato il ${articolo.data}`;
  copiaCorpoComunicato(articolo.testo, elemTesto);
  mostraFotoDettaglio(articolo);
}

function mostraFotoDettaglio(articolo) {
  const [primaFoto, ...altre] = nomiImmaginiComunicato(articolo);
  const copertina = document.getElementById("comunicato-copertina");
  if (!primaFoto || !copertina) return;

  mostraImmagineComunicato(copertina, primaFoto);
  copertina.hidden = false;
  if (altre.length === 0) return;

  const galleria = document.getElementById("comunicato-galleria");
  const foto = galleria.querySelector(".galleria-comunicato-foto");
  const [indietro, avanti] = galleria.querySelectorAll("button");
  altre.forEach((nome, indice) => {
    const img = document.createElement("img");
    img.alt = `Foto ${indice + 2} del comunicato`;
    img.loading = "lazy";
    img.addEventListener("load", aggiornaFrecce);
    mostraImmagineComunicato(img, nome);
    foto.append(img);
  });
  galleria.hidden = false;

  function aggiornaFrecce() {
    indietro.disabled = foto.scrollLeft < 1;
    avanti.disabled = foto.scrollLeft + foto.clientWidth >= foto.scrollWidth - 1;
  }
  for (const freccia of [indietro, avanti]) {
    freccia.addEventListener("click", () => {
      const sinistra = foto.getBoundingClientRect().left;
      const posizioni = Array.from(foto.children, img =>
        img.getBoundingClientRect().left - sinistra
      );
      const distanza = freccia === avanti
        ? posizioni.find(posizione => posizione > 1)
        : posizioni.reverse().find(posizione => posizione < -1);
      if (distanza !== undefined) foto.scrollBy({ left: distanza });
    });
  }
  foto.addEventListener("scroll", aggiornaFrecce, { passive: true });
  window.addEventListener("resize", aggiornaFrecce);
  aggiornaFrecce();
}

/**
 * 3. AVVIO AUTOMATICO ALLA CARICA DELLA PAGINA
 */
document.addEventListener("DOMContentLoaded", caricaDatiPagina);
