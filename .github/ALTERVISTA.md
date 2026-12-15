# Sincronizzazione con Altervista

Il workflow **Sincronizza Altervista** pubblica da `main` i file del sito elencati in `altervista.py`, il README e le immagini tracciate sotto `img/`. I file remoti vengono aggiornati singolarmente e il deploy non elimina file dal server. Aggiungi eventuali nuove pagine all'elenco prima di pubblicarle.

La cartella `img/Calciomercato e scambi/` è un archivio su GitHub. I deploy la escludono e le modifiche alla sola cartella non avviano la pubblicazione. Per usare una foto in un comunicato, caricala dal pannello Admin.

Pubblica comunicati e risultati dall'Admin su Altervista. I deploy preservano `comunicati.json` e `campionato.json` online. Un push che modifica solo questi archivi non avvia il deploy. Lascia i dati di prova fuori dai commit.

Il primo deploy carica `campionato.json` se la cartella remota ne è priva. Da quel momento, aggiorna i risultati da **Campionato → Gestione campionato** su Altervista. Calendario, Classifica e riquadro partite della home leggono tutti da questo archivio.

Sia **deploy** sia **deploy-full** pubblicano tutti i file del sito previsti dallo script. **deploy-full** rimane disponibile come opzione manuale e applica le stesse protezioni agli archivi online.

L'import legge `comunicati.json` e `campionato.json` da Altervista e crea un commit su `main` quando cambia il contenuto. Un pull porta gli aggiornamenti in locale. Il deploy lascia sul server `connessione.php` e `.htaccess` e non pubblica gli strumenti locali, i file GitHub o i generatori di password.

Le foto caricate dall'Admin restano su Altervista nella cartella `img/comunicati/`. Il JSON importato contiene i riferimenti alle foto. Per includere gli allegati in un backup del sito, salva anche quella cartella.

## Prima attivazione

1. Su GitHub, in **Settings → Secrets and variables → Actions**, crea i secret `ALTERVISTA_USER` e `ALTERVISTA_PASSWORD` con le credenziali FTP.
2. In **Variables**, imposta `ALTERVISTA_HOST` al nome host FTP usato in FileZilla e `ALTERVISTA_PATH` alla directory remota che contiene `index.php`. Usa `/` se l'accesso FTP atterra nella root del sito.
3. Dopo che il workflow è su `main`, avvialo a mano con l'operazione **check**. Verifica l'accesso FTPS e la lettura dei JSON senza scrivere su Altervista o creare commit.
4. Esegui **import** e controlla i dati importati. Verifica che il codice su `main` sia quello da pubblicare, poi prova **deploy**.
5. Imposta la variabile `ALTERVISTA_SYNC_ENABLED` a `true` per abilitare il deploy sui push a `main` e il tentativo di importazione due volte all'ora. Gli orari pianificati di GitHub Actions possono slittare.

L'import richiede che il token del workflow possa fare push su `main`. Se le regole del ramo bloccano i push diretti, usa una pull request per l'importazione. Se un altro push arriva durante l'importazione, il push del bot può fallire senza sovrascrivere il ramo. Il tentativo successivo rilegge Altervista.
