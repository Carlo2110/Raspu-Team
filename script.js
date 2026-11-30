/**
 * 1. ARCHIVIO COMUNICATI E PARTITE (Caricati da file JSON esterni)
 */
let comunicati = [];
let calendarioRaspu = [];

async function caricaDatiDaJson() {
  try {
    // Carichiamo in parallelo o sequenza i dati
    const [resComunicati, resPartite] = await Promise.all([
      fetch('comunicati.json', { cache: 'no-store' }),
      fetch('partite.json', { cache: 'no-store' })
    ]);

    if (!resComunicati.ok || !resPartite.ok) throw new Error('Errore nel caricamento dei file JSON');
    
    comunicati = await resComunicati.json();
    calendarioRaspu = await resPartite.json();

    // Avviamo le funzioni dipendenti
    aggiornaWidgetMatch();
    caricaUltimoComunicatoHome();
    caricaListaComunicati();
    caricaSingoloComunicato();
  } catch (error) {
    console.error("Impossibile caricare i dati JSON:", error);
  }
}

/**
 * 2. LOGICA WIDGET MATCH (Basata sullo stato gestito manualmente)
 */
function aggiornaWidgetMatch() {
  if (calendarioRaspu.length === 0) return;

  // Cerchiamo la giornata attiva
  let indexCorrente = calendarioRaspu.findIndex(m => m.stato === "attiva");
  
  // Fallback di sicurezza se non trova "attiva", prende l'ultima o la prima
  if (indexCorrente === -1) indexCorrente = 0;

  const matchCorrente = calendarioRaspu[indexCorrente];
  
  // Cerchiamo l'ultimo match concluso o rimandato immediatamente precedente a questo
  let matchPrecedente = null;
  for (let i = indexCorrente - 1; i >= 0; i--) {
    if (calendarioRaspu[i].stato === "conclusa" || calendarioRaspu[i].stato === "rimandata") {
      matchPrecedente = calendarioRaspu[i];
      break;
    }
  }

  const elemTitolo = document.getElementById("giornata-titolo");
  const elemCasa = document.querySelector(".team-home");
  const elemFuori = document.querySelector(".team-away");
  const elemData = document.getElementById("match-data");

  if (elemTitolo) elemTitolo.textContent = matchCorrente.giornata;
  if (elemCasa) elemCasa.textContent = matchCorrente.casa.toUpperCase();
  if (elemFuori) elemFuori.textContent = matchCorrente.fuori.toUpperCase();

  if (elemData) {
    if (matchPrecedente) {
      if (matchPrecedente.stato === "rimandata") {
        // Se la partita precedente risulta rimandata
        elemData.textContent = `Ultimo turno: ${matchPrecedente.casa} - ${matchPrecedente.fuori} non calcolata`;
      } else if (matchPrecedente.risultato && matchPrecedente.risultato !== "-") {
        // Caso normale con l'ultimo risultato concluso
        elemData.textContent = `Ultimo turno: ${matchPrecedente.casa} ${matchPrecedente.risultato} ${matchPrecedente.fuori}`;
      } else {
        elemData.textContent = `Ultimo turno: ${matchPrecedente.casa} - ${matchPrecedente.fuori}`;
      }
    } else {
      const eInCasa = matchCorrente.casa.toUpperCase() === "RASPU TEAM";
      elemData.textContent = eInCasa ? "Partita in Casa" : "Partita in Trasferta";
    }
  }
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
    scheda.querySelector("a").href = `comunicato.php?id=${encodeURIComponent(c.id)}`;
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
}

/**
 * 3. AVVIO AUTOMATICO ALLA CARICA DELLA PAGINA
 */
document.addEventListener("DOMContentLoaded", () => {
  caricaDatiDaJson();
});
