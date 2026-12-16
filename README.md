# Raspu Team 🏆

Sito web ufficiale del **Raspu Team**, la squadra di fantacalcio gestita da Carlo Maria Piccolo e impegnata nella *Lega Terronica*. 

Nato per unire la passione per il calcio alla gestione goliardica e dirigenziale di una squadra di fantacalcio, questo spazio raccoglie l'identità del club, la bacheca dei trofei, la rosa ufficiale e i comunicati ufficiali diramati dalla presidenza.

---

## 🛠️ Come è fatto

Il progetto è una web application leggera e veloce, sviluppata artigianalmente senza l'uso di framework complessi:
* **Struttura e Logica:** PHP e HTML/CSS personalizzato per un'esperienza responsive, pulita e in linea con l'identità visiva della squadra.
* **Dinamicità:** Gestione dei dati tramite file JSON leggeri per comunicati e aggiornamenti rapidi, affiancati da script JavaScript per la gestione temporale del calendario e dei match.

---

## 🚀 Funzionalità Principali

* **Comunicazioni Ufficiali:** Una sezione dedicata ai comunicati della presidenza, con gestione protetta per la pubblicazione, la modifica e l'aggiornamento dei bollettini societari.
* **Match & Calendario:** Un widget dinamico integrato in homepage che monitora lo stato della stagione, tenendo traccia dell'avversario di turno e degli esiti dei match.
* **Bacheca e rosa** — Trofei, rosa della stagione, crediti e storico di aste e scambi.

---
*Dalla fondazione alla, un giorno, conquista della lega.*

## Sviluppo in locale su Windows

Fai doppio clic su `AVVIO_LOCALE.cmd` nella cartella del repository. Lo script avvia il server PHP e apre la home in Chrome appena risponde.

Per avviare il server da PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File .\avvia-locale.ps1
```

Lo script usa PHP di Laragon, oppure PHP disponibile nel PATH, con l'estensione `pdo_sqlite`. Non serve avviare MySQL né spostare la cartella sotto `laragon/www`.

Apri [Admin locale](http://127.0.0.1:8767/admin.php) e accedi con `admin-locale` e la password mostrata al primo avvio. Per scegliere una password, esegui `.\AVVIO_LOCALE.cmd -ScegliPassword`. Per generarne una nuova, usa `-ResetPassword`. Il database di prova resta in `%LOCALAPPDATA%\Raspu-Team`. Premi Ctrl+C per fermare il server.

`connessione.php` è ignorato da Git. AlterVista usa la propria copia sul server. Il primo salvataggio locale di rosa, campionato o comunicati crea una copia del relativo archivio in `.dati-locali/`. Git ignora queste copie e le foto di prova in `img/comunicati/`.

Un pull aggiorna i dati ufficiali. Se esiste già una copia di prova, il sito locale continua a usare quella. Per rivedere la versione ufficiale, ferma il server e rinomina solo la copia interessata, per esempio da `.dati-locali/rosa.json` a `.dati-locali/rosa-prova.json`. Vedi anche [Sincronizzazione con AlterVista](.github/ALTERVISTA.md).

## Rosa e mercato

Accedi come amministratore e apri il **+** in **La squadra** o nella rosa della stagione.

* **Modifica rosa** consente di correggere nome, squadra di Serie A, prezzo e saldo. Il prezzo non modifica il saldo. Puoi annullare una correzione in fondo alla pagina. Le correzioni manuali restano fuori dallo storico pubblico.
* **Nuova asta di riparazione** parte dall’ultimo saldo. Inserisci il nome della sessione e gli eventuali crediti aggiuntivi. Seleziona gli svincoli e indica chi è uscito dalla Serie A. Per gli altri giocatori recuperi metà del prezzo arrotondata per difetto, con un minimo di 1 credito. Aggiungi gli acquisti nella stessa pagina.
* **Nuovo scambio** associa a ogni giocatore ceduto un nuovo giocatore dello stesso ruolo. Inserisci il prezzo originale del giocatore ricevuto. Solo l’eventuale conguaglio cambia il saldo. La data viene assegnata alla conferma.

Controlla l’anteprima e conferma per salvare. Nella rosa della stagione puoi modificare o annullare ogni asta o scambio. Se un’operazione successiva diventa impossibile, correggila prima di riprovare. La rosa deve sempre contenere 3 portieri, 8 difensori, 8 centrocampisti e 6 attaccanti.

Per eseguire le prove automatiche senza toccare la rosa salvata, usa `php tools/test-mercato.php` dal terminale di Laragon nella cartella del progetto.
