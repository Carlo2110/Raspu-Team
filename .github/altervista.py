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
rosa.php rosa_2026-27.php salva_comunicato.php script.js sicurezza.php style.css README.md
""".split())
IMAGE_EXTENSIONS = {".png", ".jpg", ".jpeg", ".webp", ".gif", ".ico", ".avif"}


def deploy_files():
    tracked = subprocess.check_output(["git", "ls-files", "-z"]).decode("utf-8")
    for name in sorted(tracked.split("\0"), key=lambda name: name != "sicurezza.php"):
        path = Path(name)
        if name in SITE_FILES or (
            name.startswith("img/") and path.suffix.lower() in IMAGE_EXTENSIONS
        ):
            yield path


def deploy(ftp, content_updates):
    directories = set()
    for path in (*deploy_files(), *(Path(name) for name in content_updates)):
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
            if remote in content_updates:
                previous, desired = content_updates[remote]
                _, online = read_content(ftp, remote)
                if online != previous and online != desired:
                    raise ValueError(f"{remote} è cambiato su Altervista. Integra gli aggiornamenti online prima di riprovare.")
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
    key = "id" if name == "comunicati.json" else "giornata"
    if not isinstance(entries, list) or not all(
        isinstance(entry, dict) and key in entry for entry in entries
    ):
        raise ValueError(f"Formato inatteso: {name}")
    return entries


def read_content(ftp, name):
    received = io.BytesIO()
    ftp.retrbinary(f"RETR {name}", received.write)
    data = received.getvalue()
    return data, parse_content(name, data)


def changed_content(contents, full=False):
    base = os.environ.get("DEPLOY_BASE") or "HEAD^"
    names = CONTENT_FILES if full else subprocess.check_output(
        ["git", "diff", "--name-only", base, "HEAD", "--", *CONTENT_FILES], text=True
    ).splitlines()
    updates = {}
    for name in names:
        desired = parse_content(name, Path(name).read_bytes())
        _, online = contents[name]
        if online == desired:
            continue
        previous = online if full else parse_content(
            name, subprocess.check_output(["git", "show", f"{base}:{name}"])
        )
        if online != previous:
            raise ValueError(f"{name} è cambiato su Altervista. Integra gli aggiornamenti online prima di riprovare.")
        updates[name] = (previous, desired)
    return updates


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
        contents = {name: read_content(ftp, name) for name in CONTENT_FILES}

        if operation in ("deploy", "deploy-full"):
            deploy(ftp, changed_content(contents, full=operation == "deploy-full"))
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
