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
CONTENT_FILES = ("comunicati.json", ARCHIVIO_CAMPIONATO)
SITE_FILES = frozenset("""
admin.php comunicato.php comunicazioni.php dati_pagina.php elimina_comunicato.php
admin_campionato.php calendario.php calendario.js classifica.php pagina_campionato.php
campionato_dati.php campionato_excel.php campionato.css
immagini_comunicato.php immagini-comunicato.js immagini-comunicato.css
formato_comunicato.php gestione_partita.php header.php index.php logout.php
modifica_comunicato.php nuovo_comunicato.php palmares.php
rosa.php rosa_2026-27.php salva_comunicato.php script.js sicurezza.php style.css README.md
""".split())
IMAGE_EXTENSIONS = {".png", ".jpg", ".jpeg", ".webp", ".gif", ".ico", ".avif"}
EXCLUDED_IMAGE_DIRS = ("img/comunicati/", "img/Calciomercato e scambi/")


def deploy_files():
    tracked = subprocess.check_output(["git", "ls-files", "-z"]).decode("utf-8")
    dependencies = {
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


def deploy(ftp, initial_archive):
    directories = set()
    archives = (Path(ARCHIVIO_CAMPIONATO),) if initial_archive is not None else ()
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
            with (io.BytesIO(initial_archive) if remote == ARCHIVIO_CAMPIONATO else path.open("rb")) as source:
                ftp.storbinary(f"STOR {temporary}", source)
            if remote == ARCHIVIO_CAMPIONATO:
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
        if name != ARCHIVIO_CAMPIONATO or not str(error).startswith("550"):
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
            initial_archive = None
            if read_content(ftp, ARCHIVIO_CAMPIONATO)[0] is None:
                initial_archive = Path(ARCHIVIO_CAMPIONATO).read_bytes()
                parse_content(ARCHIVIO_CAMPIONATO, initial_archive)
            deploy(ftp, initial_archive)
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
            if contents[ARCHIVIO_CAMPIONATO][0] is None:
                print("Connessione FTPS riuscita. L’archivio del campionato verrà caricato al primo deploy.")
            else:
                print("Connessione FTPS e lettura dei JSON riuscite.")


if __name__ == "__main__":
    main()
