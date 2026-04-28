import argparse
import json
import os
import smtplib
import ssl
from email.message import EmailMessage
from pathlib import Path


def load_dotenv_file(path: str | Path = ".env") -> None:
    env_path = Path(path)
    if not env_path.is_absolute():
        env_path = Path(__file__).resolve().parent / env_path

    if not env_path.exists():
        return

    for raw_line in env_path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        os.environ.setdefault(key.strip(), value.strip().strip('"').strip("'"))


load_dotenv_file()


def get_env(name: str, required: bool = True, default: str | None = None) -> str:
    value = os.getenv(name, default)
    if required and not value:
        raise ValueError(f"Missing environment variable: {name}")
    return value or ""


def send_mail(to_email: str, candidate_name: str, interview_dt: str, location: str, role: str) -> None:
    host = get_env("SMTP_HOST")
    port = int(get_env("SMTP_PORT", default="587"))
    user = get_env("SMTP_USER", default=get_env("SMTP_USERNAME"))
    password = get_env("SMTP_PASS", default=get_env("SMTP_PASSWORD"))
    sender = get_env("SMTP_FROM", default=get_env("EMAIL_SENDER", default=user))
    secure = os.getenv("SMTP_SECURE", "").lower()
    use_tls = os.getenv("USE_TLS", "true").strip().lower() in {"1", "true", "yes", "on"}

    msg = EmailMessage()
    msg["Subject"] = f"Invitation d'entretien - {role}"
    msg["From"] = sender
    msg["To"] = to_email
    msg.set_content(
        f"""Bonjour {candidate_name},

Nous vous invitons a un entretien pour le poste suivant: {role}.

Date et heure: {interview_dt}
Lieu: {location}

Merci de confirmer votre disponibilite par retour d'email.

Cordialement,
Equipe Recrutement
"""
    )

    context = ssl.create_default_context()

    if secure == "ssl" or not use_tls:
        with smtplib.SMTP_SSL(host, port, context=context, timeout=30) as server:
            server.login(user, password)
            server.send_message(msg)
    else:
        with smtplib.SMTP(host, port, timeout=30) as server:
            server.ehlo()
            server.starttls(context=context)
            server.ehlo()
            server.login(user, password)
            server.send_message(msg)


def main() -> int:
    parser = argparse.ArgumentParser(description="Send interview invitation email")
    parser.add_argument("--to", required=True, help="Candidate email")
    parser.add_argument("--name", required=True, help="Candidate full name")
    parser.add_argument("--date", required=True, help="Interview datetime")
    parser.add_argument("--location", required=True, help="Interview location")
    parser.add_argument("--role", required=True, help="Requested role")
    args = parser.parse_args()

    try:
        send_mail(args.to, args.name, args.date, args.location, args.role)
        print(json.dumps({"ok": True, "message": "Invitation email sent"}))
        return 0
    except Exception as exc:  # pylint: disable=broad-except
        print(json.dumps({"ok": False, "error": str(exc)}))
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
