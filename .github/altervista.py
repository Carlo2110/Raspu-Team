import argparse
import ftplib
import io
import json
import os
import ssl
import subprocess
from pathlib import Path
from uuid import uuid4


CONTENT_FILES = ("comunicati.json", "partite.json")
SITE_FILES = frozenset("""
admin.php comunicato.php comunicazioni.php elimina_comunicato.php
formato_comunicato.php gestione_partita.php header.php index.php logout.php
modifica_comunicato.php modulo_comunicato.php nuovo_comunicato.php palmares.php
rosa.php rosa_2026-27.php salva_comunicato.php script.js style.css
""".split())
IMAGE_EXTENSIONS = {".png", ".jpg", ".jpeg", ".webp", ".gif", ".ico", ".avif"}


def deploy_files():
    tracked = subprocess.check_output(["git", "ls-files", "-z"]).decode("utf-8")
    for name in tracked.split("\0"):
        path = Path(name)
        if name in SITE_FILES or (
            name.startswith("img/") and path.suffix.lower() in IMAGE_EXTENSIONS
        ):
            yield path


def deploy(ftp):
    directories = set()
    for path in deploy_files():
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
            with path.open("rb") as source:
                ftp.storbinary(f"STOR {temporary}", source)
            ftp.rename(temporary, remote)
        except ftplib.all_errors:
            try:
                ftp.delete(temporary)
            except ftplib.all_errors:
                pass
            raise
        print(f"Pubblicato: {remote}")


def validated_content(ftp):
    files = {}
    for name in CONTENT_FILES:
        received = io.BytesIO()
        ftp.retrbinary(f"RETR {name}", received.write)
        data = received.getvalue()
        entries = json.loads(data)
        key = "id" if name == "comunicati.json" else "giornata"
        if not isinstance(entries, list) or not all(
            isinstance(entry, dict) and key in entry for entry in entries
        ):
            raise ValueError(f"Formato inatteso: {name}")
        files[name] = (data, entries)
    return files


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("operation", choices=("check", "deploy", "import"))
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
        contents = validated_content(ftp)

        if operation == "deploy":
            deploy(ftp)
        elif operation == "import":
            for name, (data, remote_entries) in contents.items():
                path = Path(name)
                if json.loads(path.read_bytes()) != remote_entries:
                    path.write_bytes(data)
                    print(f"Importato: {name}")
        else:
            print("Connessione FTPS e lettura dei due JSON riuscite.")


if __name__ == "__main__":
    main()
