#!/usr/bin/python3
"""Calculate Word TOC page numbers with LibreOffice/UNO, without changing source."""
import json
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import zipfile
from pathlib import Path
from xml.etree import ElementTree as ET

try:
    import uno
    from com.sun.star.beans import PropertyValue
    from com.sun.star.connection import NoConnectException
except ImportError as exc:
    raise SystemExit("python3-uno indisponivel: " + str(exc))

W = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"


def prop(name, value):
    item = PropertyValue()
    item.Name = name
    item.Value = value
    return item


def choose_port():
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as sock:
        sock.bind(("127.0.0.1", 0))
        return sock.getsockname()[1]


def calculate(source, dest, temporary):
    soffice = shutil.which("soffice") or shutil.which("libreoffice")
    if not soffice:
        raise RuntimeError("LibreOffice nao instalado")
    port = choose_port()
    address = f"socket,host=127.0.0.1,port={port};urp;StarOffice.ComponentContext"
    process = subprocess.Popen([
        soffice, "-env:UserInstallation=" + (temporary / "profile").as_uri(),
        "--headless", "--norestore", "--nodefault", "--nofirststartwizard",
        f"--accept=socket,host=127.0.0.1,port={port};urp;StarOffice.ComponentContext",
    ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        context = uno.getComponentContext()
        resolver = context.ServiceManager.createInstanceWithContext(
            "com.sun.star.bridge.UnoUrlResolver", context)
        deadline = time.monotonic() + 12
        while True:
            if process.poll() is not None:
                raise RuntimeError("LibreOffice encerrou antes da conexao")
            try:
                remote = resolver.resolve("uno:" + address)
                break
            except NoConnectException:
                if time.monotonic() >= deadline:
                    raise RuntimeError("Tempo limite para inicializar LibreOffice")
                time.sleep(0.15)
        desktop = remote.ServiceManager.createInstanceWithContext(
            "com.sun.star.frame.Desktop", remote)
        doc = desktop.loadComponentFromURL(source.as_uri(), "_blank", 0, (
            prop("Hidden", True), prop("ReadOnly", False),
            prop("UpdateDocMode", 0),
        ))
        if doc is None:
            raise RuntimeError("Nao foi possivel abrir o documento")
        try:
            indexes = doc.getDocumentIndexes()
            if indexes.getCount() < 1:
                raise RuntimeError("Documento sem sumario automatico")
            for i in range(indexes.getCount()):
                indexes.getByIndex(i).update()
            doc.refresh()
            doc.storeAsURL(dest.as_uri(), (
                prop("FilterName", "Office Open XML Text"),
                prop("Overwrite", True),
            ))
        finally:
            doc.close(True)
    finally:
        process.terminate()
        try:
            process.wait(timeout=2)
        except subprocess.TimeoutExpired:
            process.kill()
            process.wait()


def extract_pages(dest):
    with zipfile.ZipFile(dest) as archive:
        root = ET.fromstring(archive.read("word/document.xml"))
    result = []
    for paragraph in root.iter(W + "p"):
        properties = paragraph.find(W + "pPr")
        style = properties.find(W + "pStyle") if properties is not None else None
        if style is None or style.get(W + "val") not in ("TOC1", "TOC2"):
            continue
        content = "".join(node.text or "" for node in paragraph.iter(W + "t"))
        match = re.search(r"(\d+)\s*$", content)
        if match is None:
            raise RuntimeError("Titulo sem pagina: " + content[:90])
        result.append(int(match.group(1)))
    if not result:
        raise RuntimeError("O sumario nao retornou paginas")
    return result


def main():
    if len(sys.argv) != 2:
        raise RuntimeError("Uso: ana_toc_pages.py relatorio.docx")
    source = Path(sys.argv[1]).resolve(strict=True)
    with tempfile.TemporaryDirectory(prefix="g4f-ana-toc-") as folder:
        temporary = Path(folder)
        dest = temporary / "resolved.docx"
        calculate(source, dest, temporary)
        pages = extract_pages(dest)
    print(json.dumps(pages, separators=(",", ":")))


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        sys.stderr.write(str(exc) + "\n")
        sys.exit(1)
