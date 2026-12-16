# Progressi del Raspu Team

Questo è il file di riferimento per riprendere il lavoro con Codex da un altro PC. Quando Carlo chiede di aggiornare i progressi, aggiornare qui lo stato delle funzionalità, le decisioni prese e i prossimi passi. Il README descrive il progetto e `.github/ALTERVISTA.md` spiega la sincronizzazione.

## Stato al 16 dicembre 2026

- **Sviluppo locale e deploy.** `AVVIO_LOCALE.cmd` avvia il sito in locale su Windows, con accesso admin di prova e configurazione separata. Il sito online è su AlterVista. Il workflow pubblica da `main` e importa `campionato.json` e `comunicati.json` da AlterVista verso GitHub. I dati di prova locali e `connessione.php` restano fuori dai commit.
- **Campionato.** Calendario e Classifica leggono lo stesso archivio della home e supportano la selezione della stagione. La classifica si ricalcola dai risultati, con i punti in evidenza e l’indicazione dell’ultima giornata calcolata. La home mostra il prossimo incontro del Raspu Team e l’ultimo risultato. L’ultima verifica di sincronizzazione ha confermato la 15ª giornata, con Raspu Team 0–2 LSB.
- **Gestione campionato.** **Calcola giornata** permette di caricare l’Excel scaricato da Leghe Fantacalcio o inserire i fantapunti a mano. **Modifica giornata** permette di correggere una partita, sostituire i risultati con un Excel o azzerare il turno. Anteprima e conferma precedono il salvataggio. Gli incontri di un turno azzerato restano in calendario. Stagione e giornata si aggiornano alla scelta nella tendina. L’esportazione da Fantacalcio resta manuale.
- **Comunicati.** Creazione e modifica rispettano testo, a capo e caratteri speciali. Le foto sono facoltative. La prima è la copertina, visibile anche nell’archivio e per il comunicato più recente in home. Le altre compongono la galleria. Le foto caricate dal pannello stanno in `img/comunicati/` su AlterVista. L’import su GitHub salva i riferimenti nel JSON.
- **Anteprime di condivisione.** Le otto pagine pubbliche condivisibili espongono i tag Open Graph. I singoli comunicati usano la copertina, quando disponibile, o lo stemma. Calendario e Classifica generano i tag in base alla selezione. I tag sono stati verificati su AlterVista. La resa dentro WhatsApp resta da provare.
- **Archivio immagini.** `img/Calciomercato e scambi/` resta in GitHub come archivio di originali. Dal merge `3658125` è escluso dal deploy. La copia dell’immagine di Moreira e Scamacca su AlterVista è stata rimossa e l’URL risponde `404`.

## In progettazione · Rosa e mercato

Riprendere il confronto con Carlo prima di iniziare l’implementazione. La rosa attuale è nella pagina della stagione `rosa_2026-27.php`.

- Nella pagina **La squadra**, mostrare agli admin autenticati un `+` in basso a destra, come nei Comunicati. Il menu propone **Nuova asta di riparazione** e **Nuovo scambio** e riprende lo stile del sito.
- **Asta di riparazione.** Selezionare i giocatori da svincolare e registrare i crediti recuperati. Inserire i nuovi acquisti con ruolo e costo. Il saldo previsto somma i rimborsi e sottrae il costo degli acquisti.
- **Scambio.** Indicare la squadra avversaria, i giocatori ceduti e quelli ricevuti. Se ci sono crediti compensativi, indicare importo e direzione, in entrata o in uscita.
- **Anteprima e conferma.** Mostrare entrate, uscite, rosa risultante e saldo prima e dopo. La conferma aggiorna rosa e crediti insieme e registra il movimento nello storico della stagione. Valutare come correggere un movimento mantenendo coerenti rosa, saldo e operazioni successive.

Da decidere con Carlo come rimborsare gli svincoli e da dove partire con lo storico. Le opzioni sono usare la rosa e il saldo attuali oppure ricostruire anche i movimenti precedenti, se i dati sono disponibili.

## Idee da riprendere

- **Rinvii.** Valutare uno stato per partita, visibile in calendario. Il risultato entra in classifica soltanto dopo la registrazione. Idea discussa e da progettare.
- **Coppa Italia e Supercoppa.** Definire i tabelloni e le qualificazioni quando si conoscerà il formato delle competizioni. La creazione di nuove stagioni dal pannello è da riprendere con l’anno nuovo.
