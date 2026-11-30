# Sincronizzazione con Altervista

Il workflow **Sincronizza Altervista** pubblica da `main` i file del sito elencati in `altervista.py`, il README e le immagini tracciate sotto `img/`. I file remoti vengono aggiornati singolarmente e il deploy non elimina file dal server. Aggiungi eventuali nuove pagine all'elenco prima di pubblicarle.

Un push pubblica i JSON modificati nel push. Un deploy avviato a mano considera i JSON modificati nell'ultimo commit. Se un JSON è cambiato anche su Altervista, integra le modifiche online prima di ripubblicarlo. I dati di prova salvati in locale vanno lasciati fuori dai commit destinati al sito.

Per allineare tutti i file del sito alla versione di GitHub, avvia manualmente **deploy-full**. Questa operazione usa `main` anche per i due JSON e sostituisce le eventuali differenze già presenti su Altervista. Prima di avviarla, verifica di voler pubblicare i comunicati e i risultati presenti su GitHub. Se un JSON cambia durante il deploy, la relativa sostituzione viene bloccata.

L'import legge soltanto `comunicati.json` e `partite.json` e crea un commit su `main` quando cambia il contenuto. Un pull porta gli aggiornamenti in locale. Il deploy lascia sul server `connessione.php` e `.htaccess` e non pubblica gli strumenti locali, i file GitHub o i generatori di password.

## Prima attivazione

1. Su GitHub, in **Settings → Secrets and variables → Actions**, crea i secret `ALTERVISTA_USER` e `ALTERVISTA_PASSWORD` con le credenziali FTP.
2. In **Variables**, imposta `ALTERVISTA_HOST` al nome host FTP usato in FileZilla e `ALTERVISTA_PATH` alla directory remota che contiene `index.php`. Usa `/` se l'accesso FTP atterra nella root del sito.
3. Dopo che il workflow è su `main`, avvialo a mano con l'operazione **check**. Verifica l'accesso FTPS e la lettura dei JSON senza scrivere su Altervista o creare commit.
4. Esegui **import** e controlla i dati importati. Verifica che il codice su `main` sia quello da pubblicare, poi prova **deploy**.
5. Imposta la variabile `ALTERVISTA_SYNC_ENABLED` a `true` per abilitare il deploy sui push a `main` e il tentativo di importazione due volte all'ora. Gli orari pianificati di GitHub Actions possono slittare.

L'import richiede che il token del workflow possa fare push su `main`. Se le regole del ramo bloccano i push diretti, usa una pull request per l'importazione. Se un altro push arriva durante l'importazione, il push del bot può fallire senza sovrascrivere il ramo. Il tentativo successivo rilegge Altervista.
