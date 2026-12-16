# Progressi del Raspu Team

Questo è il file di riferimento per riprendere il lavoro con Codex da un altro PC. Quando Carlo chiede di aggiornare i progressi, aggiornare qui lo stato delle funzionalità, le decisioni prese e i prossimi passi. Il README descrive il progetto e `.github/ALTERVISTA.md` spiega la sincronizzazione.

## Stato al 16 dicembre 2026

- **Sviluppo locale e deploy.** `AVVIO_LOCALE.cmd` avvia il sito in locale su Windows, con accesso admin di prova e configurazione separata. Il sito online è su AlterVista. Il workflow pubblica da `main` e importa `campionato.json`, `comunicati.json` e `rosa.json` da AlterVista verso GitHub. I dati di prova locali e `connessione.php` restano fuori dai commit.
- **Campionato.** Calendario e Classifica leggono lo stesso archivio della home e supportano la selezione della stagione. La classifica si ricalcola dai risultati, con i punti in evidenza e l’indicazione dell’ultima giornata calcolata. La home mostra il prossimo incontro del Raspu Team e l’ultimo risultato. L’ultima verifica di sincronizzazione ha confermato la 15ª giornata, con Raspu Team 0–2 LSB.
- **Gestione campionato.** **Calcola giornata** permette di caricare l’Excel scaricato da Leghe Fantacalcio o inserire i fantapunti a mano. **Modifica giornata** permette di correggere una partita, sostituire i risultati con un Excel o azzerare il turno. Anteprima e conferma precedono il salvataggio. Gli incontri di un turno azzerato restano in calendario. Stagione e giornata si aggiornano alla scelta nella tendina. L’esportazione da Fantacalcio resta manuale.
- **Comunicati.** Creazione e modifica rispettano testo, a capo e caratteri speciali. Le foto sono facoltative. La prima è la copertina, visibile anche nell’archivio e per il comunicato più recente in home. Le altre compongono la galleria. Le foto caricate dal pannello stanno in `img/comunicati/` su AlterVista. L’import su GitHub salva i riferimenti nel JSON.
- **Anteprime di condivisione.** Le otto pagine pubbliche condivisibili espongono i tag Open Graph. I singoli comunicati usano la copertina, quando disponibile, o lo stemma. Calendario e Classifica generano i tag in base alla selezione. I tag sono stati verificati su AlterVista. La resa dentro WhatsApp resta da provare.
- **Archivio immagini.** `img/Calciomercato e scambi/` resta in GitHub come archivio di originali. Dal merge `3658125` è escluso dal deploy. La copia dell’immagine di Moreira e Scamacca su AlterVista è stata rimossa e l’URL risponde `404`.
- **Immagini sostituite.** Prima di cambiare una foto del sito, salva la precedente in `img/Archivio immagini/` con la data di sostituzione. Questa cartella resta su GitHub ed è esclusa da AlterVista. Sono state recuperate la foto dei titolari precedente al commit `b0f98be` e la prima versione di `stemma.jpg`, che era un PNG identico a `stemma.png`.

## Rosa e mercato · Stagione 2026/27

Carlo ha provato la gestione in locale e approvato la pubblicazione. Verificati in Chrome i moduli, gli annullamenti e la resa su desktop e smartphone. Per ripetere i test della logica di mercato eseguire `php tools/test-mercato.php`.

- **Rosa 2026/27.** `rosa.json` contiene la formazione prima di settembre e i movimenti in ordine di registrazione. La sessione di settembre è modificabile. Dai 28 crediti iniziali si arriva a 20 residui con 13 recuperati, 0 aggiuntivi e 21 spesi. Verificati tutti i 25 nomi, club e prezzi rispetto alla pagina originale.
- **Aspetto pubblico.** Un solo saldo sotto la rosa, poi il titolo “Movimenti di mercato” e lo storico dal più recente. Aste e scambi riprendono caratteri e grassetto della rosa, con note più leggere. L’anteprima Open Graph della stagione riporta il saldo e l’ultima operazione.
- **Menu admin.** Il + in La squadra e nella stagione offre Modifica rosa, Nuova asta di riparazione e Nuovo scambio. Le rettifiche di nome, club, prezzo o saldo sono indipendenti e si possono annullare da Modifica rosa. Una rettifica del saldo registra la differenza, così le correzioni del mercato precedente restano efficaci.
- **Aste.** Nome libero, crediti aggiuntivi anche a zero, svincoli e acquisti nella stessa pagina. Rimborso a metà per difetto, minimo 1, oppure intero con asterisco. Lo storico mostra i crediti aggiuntivi in apertura.
- **Scambi.** Righe automatiche, un giocatore dello stesso ruolo per ciascuna uscita, prezzo originale e conguaglio facoltativo. Data di pubblicazione automatica. Due colonne nello storico, frecce amaranto fra le squadre, rosse e verdi per ciascuna coppia. La riga dei crediti compare solo quando serve.
- **Conferma e correzioni.** Anteprima anche per gli annullamenti. Il ricalcolo verifica saldo, duplicati e reparti 3-8-8-6 dopo ogni operazione, bloccando le modifiche incompatibili. Conferma con controllo della versione e sostituzione atomica del JSON. Comunicati sempre manuali.
- **Sincronizzazione.** Il workflow inizializza `rosa.json` solo se manca sul server. Le prove su rosa, campionato e comunicati finiscono in `.dati-locali/`, ignorata da Git. Dopo un pull, le eventuali copie di prova continuano ad avere precedenza sul PC. Il README spiega come tornare ai dati ufficiali.

## Idee da riprendere

- **Rinvii.** Valutare uno stato per partita, visibile in calendario. Il risultato entra in classifica soltanto dopo la registrazione. Idea discussa e da progettare.
- **Coppa Italia e Supercoppa.** Definire i tabelloni e le qualificazioni quando si conoscerà il formato delle competizioni. La creazione di nuove stagioni dal pannello è da riprendere con l’anno nuovo.
