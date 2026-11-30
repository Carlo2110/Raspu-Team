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
* **Bacheca & Rosa:** L'archivio dei trofei conquistati (tra cui la Coppa Italia) e la presentazione ufficiale della rosa e dell'undici titolare della stagione.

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

`connessione.php` è ignorato da Git. Altervista usa la propria copia sul server. Le azioni sui comunicati e sulle partite scrivono nei JSON del checkout locale. Controlla quei file prima di fare commit, oppure usa un checkout di prova per le operazioni di scrittura.
