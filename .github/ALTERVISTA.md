# Sincronizzazione con Altervista

Il workflow **Sincronizza Altervista** pubblica da `main` i file del sito elencati in `altervista.py` e le immagini tracciate sotto `img/`. I file remoti vengono aggiornati singolarmente e il deploy non elimina file dal server. Aggiungi eventuali nuove pagine all'elenco prima di pubblicarle.

Altervista è la fonte di verità per `comunicati.json` e `partite.json`. Il workflow importa entrambi via FTPS e crea un commit su `main` solo quando i contenuti cambiano. Un normale pull porta quegli aggiornamenti in locale. Il deploy lascia sul server i JSON, `connessione.php` e `.htaccess`.

## Prima attivazione

1. Su GitHub, in **Settings → Secrets and variables → Actions**, crea i secret `ALTERVISTA_USER` e `ALTERVISTA_PASSWORD` con le credenziali FTP.
2. In **Variables**, imposta `ALTERVISTA_HOST` al nome host FTP usato in FileZilla e `ALTERVISTA_PATH` alla directory remota che contiene `index.php`. Usa `/` se l'accesso FTP atterra nella root del sito.
3. Dopo che il workflow è su `main`, avvialo a mano con l'operazione **check**. Verifica l'accesso FTPS e la lettura dei JSON senza scrivere su Altervista o creare commit.
4. Esegui **import** e controlla i dati importati. Verifica che il codice su `main` sia quello da pubblicare, poi prova **deploy**.
5. Imposta la variabile `ALTERVISTA_SYNC_ENABLED` a `true` per abilitare il deploy sui push a `main` e il tentativo di importazione due volte all'ora. Gli orari pianificati di GitHub Actions possono slittare.

L'import richiede che il token del workflow possa fare push su `main`. Se le regole del ramo bloccano i push diretti, usa una pull request per l'importazione. Se un altro push arriva durante l'importazione, il push del bot può fallire senza sovrascrivere il ramo. Il tentativo successivo rilegge Altervista.
