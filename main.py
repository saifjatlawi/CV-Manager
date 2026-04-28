import sys
import json
import subprocess
import argparse
from pathlib import Path
import pdfminer.high_level as pdf_extract

from extractor import extraire_cv


# ─── Config ────────────────────────────────────────────────────────────────
PHP_BINARY     = "php"                   # ou chemin absolu : "/usr/bin/php"
XML_BUILDER    = "xml_builder.php"
OUTPUT_DIR     = Path("output")
OUTPUT_FILE    = OUTPUT_DIR / "candidats.xml"


def extraire_texte(pdf_path: str) -> str:
    """Extrait le texte brut d'un fichier PDF."""
    return pdf_extract.extract_text(pdf_path)


def appeler_php(data: dict, xml_output: Path) -> str:
    """
    Appelle xml_builder.php via subprocess.
    Envoie les données en JSON sur stdin, reçoit le XML sur stdout.
    """
    json_data = json.dumps(data, ensure_ascii=False)

    result = subprocess.run(
        [PHP_BINARY, XML_BUILDER, "-", str(xml_output)],
        input=json_data,
        capture_output=True,
        text=True,
        encoding="utf-8"
    )

    if result.returncode != 0:
        print(f"[ERREUR PHP] {result.stderr}", file=sys.stderr)
        sys.exit(1)

    return result.stdout


def pipeline(pdf_path: str, rapide: bool = False) -> dict:
    """
    Pipeline complet :
      1. Extraction texte PDF       (Python / pdfminer)
      2. Analyse NLP                (Python / spaCy)
      3. Génération XML             (PHP / DOMDocument)
    """
    pdf_path   = Path(pdf_path)
    xml_output = OUTPUT_FILE

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    # ── Étape 1 : extraction PDF ──────────────────────────────────────────
    print(f"[1/3] Extraction texte : {pdf_path}")
    texte = extraire_texte(str(pdf_path))

    if not texte.strip():
        print("[ERREUR] PDF vide ou non lisible.", file=sys.stderr)
        sys.exit(1)

    # ── Étape 2 : NLP / extraction des entités ───────────────────────────
    print("[2/3] Analyse NLP en cours...")
    data = extraire_cv(texte, rapide=rapide)

    print(f"      Nom        : {data['nom']}")
    print(f"      Email      : {data['email']}")
    print(f"      Compétences: {len(data['competences'])} trouvées")
    print(f"      Expériences: {len(data['experiences'])} trouvées")
    print(f"      Formations : {len(data['formations'])} trouvées")
    print(f"      Projets    : {len(data['projets'])} trouvés")
    print(f"      Langues    : {len(data['langues'])} trouvées")

    # ── Étape 3 : génération XML via PHP ──────────────────────────────────
    print(f"[3/3] Génération XML → {xml_output}")
    xml_content = appeler_php(data, xml_output)

    print(f"\n[OK] Fichier XML enregistré : {xml_output}")
    print("-" * 60)
    print(xml_content)

    return data


# ─── CLI ───────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    parser = argparse.ArgumentParser(
        description="Pipeline CV : PDF → NLP (Python) → XML (PHP)"
    )
    parser.add_argument(
        "pdf",
        nargs="+",
        help="Chemin(s) vers le(s) fichier(s) PDF à traiter"
    )
    parser.add_argument(
        "--rapide",
        action="store_true",
        help="Mode rapide: utilise llama3.2:latest au lieu de qwen2.5:latest"
    )
    args = parser.parse_args()

    for pdf_file in args.pdf:
        print(f"\n{'='*60}")
        print(f"Traitement : {pdf_file}")
        print(f"{'='*60}")
        pipeline(pdf_file, rapide=args.rapide)