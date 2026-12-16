# Sincronizzazione con Altervista

Il workflow **Sincronizza Altervista** pubblica da `main` i file del sito elencati in `altervista.py`, il README e le immagini tracciate sotto `img/`. I file remoti vengono aggiornati singolarmente e il deploy non elimina file dal server. Aggiungi eventuali nuove pagine all'elenco prima di pubblicarle.

La cartella `img/Calciomercato e scambi/` è un archivio su GitHub. I deploy la escludono e le modifiche alla sola cartella non avviano la pubblicazione. Per usare una foto in un comunicato, caricala dal pannello Admin.

Prima di sostituire un’immagine del sito, conserva la versione precedente in `img/Archivio immagini/` con la data di sostituzione e il nome, ad esempio `2026-12-16 - Titolari.png`. Includi il backup nel commit. Il workflow ignora i push che modificano solo l’archivio ed esclude la cartella anche dai deploy manuali e completi.

Pubblica comunicati, risultati e operazioni di mercato dall'Admin su Altervista. I deploy preservano `comunicati.json`, `campionato.json` e `rosa.json` online. Un push che modifica solo questi archivi non avvia il deploy.

Il primo deploy carica `campionato.json` e `rosa.json` solo se assenti, controllando separatamente ciascun file. Da quel momento, aggiorna i risultati da **Campionato → Gestione campionato** e la rosa da **La squadra** su Altervista. Calendario, Classifica e riquadro partite della home leggono tutti dallo stesso archivio del campionato. L'archivio della rosa include la situazione di partenza e lo storico delle operazioni, compresa la sessione di settembre.

Sia **deploy** sia **deploy-full** pubblicano tutti i file del sito previsti dallo script. **deploy-full** rimane disponibile come opzione manuale e applica le stesse protezioni agli archivi online.

L'import legge `comunicati.json`, `campionato.json` e `rosa.json` da Altervista e crea un commit su `main` quando cambia il contenuto. Un pull porta gli aggiornamenti in locale. Il deploy lascia sul server `connessione.php` e `.htaccess` e non pubblica gli strumenti locali, i file GitHub o i generatori di password.

Le foto caricate dall'Admin restano su Altervista nella cartella `img/comunicati/`. Il JSON importato contiene i riferimenti alle foto. Per includere gli allegati in un backup del sito, salva anche quella cartella.

## Prove in locale

Con `AVVIO_LOCALE.cmd` ogni sezione legge il proprio archivio Git fino al primo salvataggio. Le modifiche successive restano in `.dati-locali/`, esclusa da Git e dal deploy. Anche le foto di prova in `img/comunicati/` sono escluse. Per i test automatizzati si può indicare una cartella temporanea con la variabile d'ambiente `RASPU_LOCAL_DIR`.

Un pull aggiorna gli archivi ufficiali lasciando intatte le prove. Per tornare ai dati ufficiali di una sezione, a server fermo rinomina il relativo file nella sola cartella `.dati-locali/`, per esempio da `rosa.json` a `rosa-prova.json`. Per riprendere la prova, ripristina il nome originale.

## Prima attivazione

1. Su GitHub, in **Settings → Secrets and variables → Actions**, crea i secret `ALTERVISTA_USER` e `ALTERVISTA_PASSWORD` con le credenziali FTP.
2. In **Variables**, imposta `ALTERVISTA_HOST` al nome host FTP usato in FileZilla e `ALTERVISTA_PATH` alla directory remota che contiene `index.php`. Usa `/` se l'accesso FTP atterra nella root del sito.
3. Dopo che il workflow è su `main`, avvialo a mano con l'operazione **check**. Verifica l'accesso FTPS e la lettura dei JSON senza scrivere su Altervista o creare commit.
4. Esegui **import** e controlla i dati importati. Verifica che il codice su `main` sia quello da pubblicare, poi prova **deploy**.
5. Imposta la variabile `ALTERVISTA_SYNC_ENABLED` a `true` per abilitare il deploy sui push a `main` e il tentativo di importazione due volte all'ora. Gli orari pianificati di GitHub Actions possono slittare.

L'import richiede che il token del workflow possa fare push su `main`. Se le regole del ramo bloccano i push diretti, usa una pull request per l'importazione. Se un altro push arriva durante l'importazione, il push del bot può fallire senza sovrascrivere il ramo. Il tentativo successivo rilegge Altervista.
