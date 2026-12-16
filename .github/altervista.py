import argparse
import ftplib
import io
import json
import os
import ssl
import subprocess
from pathlib import Path
from uuid import uuid4


ARCHIVIO_CAMPIONATO = "campionato.json"
ARCHIVIO_ROSA = "rosa.json"
INITIAL_ARCHIVES = (ARCHIVIO_CAMPIONATO, ARCHIVIO_ROSA)
CONTENT_FILES = ("comunicati.json", *INITIAL_ARCHIVES)
SITE_FILES = frozenset("""
archivi.php mercato.php mercato_form.php admin_mercato.php mercato.js mercato.css
rosa.css rosa-menu.js rosa-menu.php
admin.php comunicato.php comunicazioni.php dati_pagina.php elimina_comunicato.php
admin_campionato.php calendario.php calendario.js classifica.php pagina_campionato.php
campionato_dati.php campionato_excel.php campionato.css
immagini_comunicato.php immagini-comunicato.js immagini-comunicato.css
formato_comunicato.php gestione_partita.php header.php index.php logout.php
modifica_comunicato.php nuovo_comunicato.php palmares.php
rosa.php rosa_2026-27.php salva_comunicato.php script.js sicurezza.php style.css README.md
""".split())
IMAGE_EXTENSIONS = {".png", ".jpg", ".jpeg", ".webp", ".gif", ".ico", ".avif"}
EXCLUDED_IMAGE_DIRS = ("img/comunicati/", "img/Calciomercato e scambi/", "img/Archivio immagini/")


def deploy_files():
    tracked = subprocess.check_output(["git", "ls-files", "-z"]).decode("utf-8")
    dependencies = {
        "archivi.php", "mercato.php", "mercato_form.php", "mercato.js", "mercato.css",
        "rosa.css", "rosa-menu.js", "rosa-menu.php",
        "sicurezza.php", "dati_pagina.php", "immagini_comunicato.php", "script.js",
        "immagini-comunicato.js", "immagini-comunicato.css", "campionato_dati.php",
        "campionato_excel.php", "pagina_campionato.php", "campionato.css", "calendario.js",
    }
    for name in sorted(tracked.split("\0"), key=lambda name: (name not in dependencies, name)):
        path = Path(name)
        if name in SITE_FILES or (
            name.startswith("img/") and not name.startswith(EXCLUDED_IMAGE_DIRS)
            and path.suffix.lower() in IMAGE_EXTENSIONS
        ):
            yield path


def deploy(ftp, initial_archives):
    directories = set()
    archives = [Path(name) for name in initial_archives]
    for path in (*archives, *deploy_files()):
        remote = path.as_posix()
        for directory in reversed(list(path.parents)[:-1]):
            folder = directory.as_posix()
            if folder not in directories:
                try:
                    ftp.mkd(folder)
                except ftplib.error_perm:
                    ftp.cwd(folder)
                    ftp.cwd(ftp.site_root)
                directories.add(folder)
        temporary = path.with_name(f".upload-{uuid4().hex}{path.suffix}").as_posix()
        try:
            with (io.BytesIO(initial_archives[remote]) if remote in initial_archives else path.open("rb")) as source:
                ftp.storbinary(f"STOR {temporary}", source)
            if remote in initial_archives:
                _, online = read_content(ftp, remote)
                if online is not None:
                    ftp.delete(temporary)
                    print(f"Preservato: {remote} è già presente su Altervista.")
                    continue
            ftp.rename(temporary, remote)
        except (OSError, EOFError, ftplib.Error, ValueError):
            try:
                ftp.delete(temporary)
            except ftplib.all_errors:
                pass
            raise
        print(f"Pubblicato: {remote}")


def parse_content(name, data):
    entries = json.loads(data)
    if name == ARCHIVIO_ROSA:
        if isinstance(entries, dict):
            initial = entries.get("iniziale")
            if (isinstance(entries.get("stagione"), str)
                    and isinstance(initial, dict)
                    and isinstance(initial.get("saldo"), int)
                    and isinstance(initial.get("giocatori"), list)
                    and len(initial["giocatori"]) == 25
                    and isinstance(entries.get("operazioni"), list)):
                return entries
        raise ValueError(f"Formato inatteso: {name}")
    if name == ARCHIVIO_CAMPIONATO:
        if isinstance(entries, dict):
            seasons = entries.get("stagioni")
            current = entries.get("stagione_corrente")
            if isinstance(seasons, dict) and isinstance(current, str) and current in seasons:
                return entries
        raise ValueError(f"Formato inatteso: {name}")
    if not isinstance(entries, list) or not all(
        isinstance(entry, dict) and "id" in entry for entry in entries
    ):
        raise ValueError(f"Formato inatteso: {name}")
    return entries


def read_content(ftp, name):
    received = io.BytesIO()
    try:
        ftp.retrbinary(f"RETR {name}", received.write)
    except ftplib.error_perm as error:
        if name not in INITIAL_ARCHIVES or not str(error).startswith("550"):
            raise
        if any(Path(item).name == name for item in ftp.nlst()):
            raise
        return None, None
    data = received.getvalue()
    return data, parse_content(name, data)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("operation", choices=("check", "deploy", "deploy-full", "import"))
    operation = parser.parse_args().operation
    for variable in ("ALTERVISTA_HOST", "ALTERVISTA_PATH", "ALTERVISTA_USER", "ALTERVISTA_PASSWORD"):
        if not os.environ.get(variable):
            parser.error(f"Configurazione mancante: {variable}")

    with ftplib.FTP_TLS(context=ssl.create_default_context(), timeout=45) as ftp:
        ftp.connect(os.environ["ALTERVISTA_HOST"], 21)
        ftp.login(os.environ["ALTERVISTA_USER"], os.environ["ALTERVISTA_PASSWORD"])
        ftp.prot_p()
        ftp.cwd(os.environ["ALTERVISTA_PATH"])
        ftp.site_root = ftp.pwd()
        if operation in ("deploy", "deploy-full"):
            initial_archives = {}
            for name in INITIAL_ARCHIVES:
                if read_content(ftp, name)[0] is None:
                    initial_archives[name] = Path(name).read_bytes()
                    parse_content(name, initial_archives[name])
            deploy(ftp, initial_archives)
            return

        contents = {name: read_content(ftp, name) for name in CONTENT_FILES}

        if operation == "import":
            for name, (data, remote_entries) in contents.items():
                if data is None:
                    continue
                path = Path(name)
                if json.loads(path.read_bytes()) != remote_entries:
                    path.write_bytes(data)
                    print(f"Importato: {name}")
        else:
            print("Connessione FTPS e lettura dei JSON presenti riuscite.")
            for name in INITIAL_ARCHIVES:
                if contents[name][0] is None:
                    print(f"{name} verrà caricato al primo deploy.")


if __name__ == "__main__":
    main()
