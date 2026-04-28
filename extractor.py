import json
import re
import urllib.error
import urllib.request

#qwen2.5:latest
OLLAMA_URL = "http://127.0.0.1:11434/api/generate"
OLLAMA_MODEL_NORMAL = "llama3.2:latest"
OLLAMA_MODEL_RAPIDE = "llama3.2:latest"
OLLAMA_TIMEOUT_NORMAL = 180
OLLAMA_TIMEOUT_RAPIDE = 60


def _empty_result() -> dict:
    return {
        "nom": "Inconnu",
        "email": "",
        "competences": [],
        "experiences": [],
        "formations": [],
        "projets": [],
        "langues": [],
    }


def _extract_email(texte: str) -> str:
    match = re.search(r"[\w.\-+]+@[\w.\-]+\.[a-zA-Z]{2,}", texte)
    return match.group(0) if match else ""


def _extract_json_object(text: str) -> str:
    start = text.find("{")
    end = text.rfind("}")
    if start == -1 or end == -1 or end <= start:
        raise ValueError("Aucun objet JSON detecte dans la reponse Ollama.")
    return text[start : end + 1]


def _build_prompt(texte: str) -> str:
    schema = """
Tu es un extracteur de CV strict. Retourne UNIQUEMENT un JSON valide (sans markdown).

Schema attendu:
{
  "nom": "string",
  "email": "string",
  "competences": ["string"],
  "experiences": [
    {
      "poste": "string",
      "entreprise": "string",
      "dates": ["string"]
    }
  ],
  "formations": [
    {
      "diplome": "string",
      "etablissement": "string",
      "dates": ["string"]
    }
  ],
  "projets": [
    {
      "nom": "string",
      "description": "string",
      "technologies": ["string"]
    }
  ],
  "langues": [
    {
      "langue": "string",
      "niveau": "string"
    }
  ]
}

Contraintes:
- Ne rien inventer.
- Si une valeur manque: utiliser "" ou [] selon le type.
- Dedupliquer les competences et technologies (insensible a la casse).
- Nettoyer les retours a la ligne parasites dans les champs texte.
""".strip()

    return f"{schema}\n\nCV:\n{texte}"


def _build_prompt_rapide(texte: str) -> str:
    lines = [line.strip() for line in texte.splitlines() if line.strip()]
    kept_lines = []
    section_markers = (
        "experience", "expérience", "experiences", "expériences",
        "education", "formation", "skills", "competences", "compétences",
        "projects", "projets", "languages", "langues", "profile", "profil",
    )

    for line in lines:
        low = line.lower()
        if len(kept_lines) < 140:
            kept_lines.append(line)
            continue
        if any(marker in low for marker in section_markers):
            kept_lines.append(line)

    compact_text = "\n".join(kept_lines[:220])
    return _build_prompt(compact_text)


def _call_ollama(prompt: str, timeout_seconds: int, model_name: str) -> dict:
    payload = {
        "model": model_name,
        "prompt": prompt,
        "stream": False,
        "format": "json",
        "options": {
            "temperature": 0,
        },
    }
    request = urllib.request.Request(
        OLLAMA_URL,
        data=json.dumps(payload).encode("utf-8"),
        headers={"Content-Type": "application/json"},
        method="POST",
    )

    try:
        with urllib.request.urlopen(request, timeout=timeout_seconds) as response:
            raw = response.read().decode("utf-8")
    except urllib.error.URLError as err:
        raise RuntimeError(
            f"Impossible de contacter Ollama. Verifiez que le service tourne et que le modele {model_name} est disponible."
        ) from err

    outer = json.loads(raw)
    model_response = outer.get("response", "")
    json_payload = _extract_json_object(model_response)
    return json.loads(json_payload)


def _normalize_string(value) -> str:
    if value is None:
        return ""
    return str(value).replace("\n", " ").strip()


def _dedupe_strings(values) -> list[str]:
    seen = set()
    out = []
    for item in values or []:
        s = _normalize_string(item)
        if not s:
            continue
        key = s.casefold()
        if key in seen:
            continue
        seen.add(key)
        out.append(s)
    return out


def _normalize_experiences(items) -> list[dict]:
    experiences = []
    for item in items or []:
        if not isinstance(item, dict):
            continue
        experiences.append(
            {
                "poste": _normalize_string(item.get("poste")),
                "entreprise": _normalize_string(item.get("entreprise")),
                "dates": _dedupe_strings(item.get("dates", [])),
            }
        )
    return experiences


def _normalize_formations(items) -> list[dict]:
    formations = []
    for item in items or []:
        if not isinstance(item, dict):
            continue
        formations.append(
            {
                "diplome": _normalize_string(item.get("diplome")),
                "etablissement": _normalize_string(item.get("etablissement")),
                "dates": _dedupe_strings(item.get("dates", [])),
            }
        )
    return formations


def _normalize_projets(items) -> list[dict]:
    projets = []
    for item in items or []:
        if not isinstance(item, dict):
            continue
        projets.append(
            {
                "nom": _normalize_string(item.get("nom")),
                "description": _normalize_string(item.get("description")),
                "technologies": _dedupe_strings(item.get("technologies", [])),
            }
        )
    return projets


def _normalize_langues(items) -> list[dict]:
    langues = []
    for item in items or []:
        if not isinstance(item, dict):
            continue
        langues.append(
            {
                "langue": _normalize_string(item.get("langue")),
                "niveau": _normalize_string(item.get("niveau")),
            }
        )
    return langues


def _normalize_result(data: dict, texte: str) -> dict:
    result = _empty_result()

    if not isinstance(data, dict):
        data = {}

    result["nom"] = _normalize_string(data.get("nom")) or "Inconnu"
    result["email"] = _normalize_string(data.get("email")) or _extract_email(texte)
    result["competences"] = _dedupe_strings(data.get("competences", []))
    result["experiences"] = _normalize_experiences(data.get("experiences", []))
    result["formations"] = _normalize_formations(data.get("formations", []))
    result["projets"] = _normalize_projets(data.get("projets", []))
    result["langues"] = _normalize_langues(data.get("langues", []))

    return result


def _heuristic_result(texte: str) -> dict:
    lines = [line.strip() for line in texte.splitlines() if line.strip()]
    result = _empty_result()
    result["nom"] = lines[0] if lines else "Inconnu"
    result["email"] = _extract_email(texte)
    return result


def extraire_cv(texte: str, rapide: bool = False) -> dict:
    prompt = _build_prompt_rapide(texte) if rapide else _build_prompt(texte)
    timeout_seconds = OLLAMA_TIMEOUT_RAPIDE if rapide else OLLAMA_TIMEOUT_NORMAL
    model_name = OLLAMA_MODEL_RAPIDE if rapide else OLLAMA_MODEL_NORMAL

    try:
        raw_data = _call_ollama(prompt, timeout_seconds, model_name)
        return _normalize_result(raw_data, texte)
    except Exception:
        if rapide:
            return _heuristic_result(texte)
        raise