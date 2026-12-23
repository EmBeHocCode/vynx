"""Build an offline review copy from committed source, never from the live webroot."""
import io
import re
import subprocess
import sys
from pathlib import Path, PurePosixPath
from zipfile import ZIP_DEFLATED, ZipFile


ROOT = Path(__file__).resolve().parents[1]
PREFIX = "Source/vynx/"
DOCS = {"docs/README_NOP_BAI.md", "docs/AUTH_GOOGLE_REFERRAL_20261215.md"}
SKIP = {
    "scripts/commerce-production-readonly.php", "scripts/configure-vynx-windows-task.ps1",
    "scripts/github-deployment-record.test.mjs", "tests/request-security.php",
    "tests/support-chat-http.php", "scripts/azure/windows-lab.template.json",
}
BLOCKED = re.compile(
    rb"(?:(?i:[a-z]:[/\\](?:Users|Sites|ProgramData)[/\\]|/home/(?:ubuntu|ec2-user)/)"
    rb"|\b100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.\d{1,3}\.\d{1,3}\b"
    rb"|-----BEGIN (?:RSA |EC |OPENSSH |ENCRYPTED )?PRIVATE KEY|gh[pousr]_[A-Za-z0-9]{20,}"
    rb"|\bAKIA[A-Z0-9]{16}\b|sk-[A-Za-z0-9]{20,}|AIza[A-Za-z0-9_-]{32,})"
)


def include(name):
    if name in DOCS or name in {"upload/avatars/.gitignore", "upload/avatars/.htaccess"}:
        return True
    if name in SKIP or name.startswith(("docs/", "notes/", ".github/")):
        return False
    if name.startswith(("vendor/", "upload/avatars/", "sql-export/")) or name == "config.php":
        raise ValueError("Expected export-ignore rule missing: " + name)
    if name.lower().endswith(".sql") and name != "database/schema.sql" and not name.startswith(
            ("backend/migrations/", "backend/seeds/", "migrations/", "tests/")):
        raise ValueError("Unreviewed SQL file: " + name)
    return True


def export(target):
    def git(*args):
        return subprocess.check_output(["git", *args], cwd=ROOT)

    revision = git("rev-parse", "HEAD").decode().strip()
    archive = io.BytesIO(git("archive", "--format=zip", revision))
    output = io.BytesIO()
    with ZipFile(archive) as src, ZipFile(output, "w", ZIP_DEFLATED) as dst:
        names = {p for p in src.namelist() if not p.endswith("/") and include(p)}
        for required in ["config.example.php", "database/schema.sql", "tests/instructor-demo.php", "upload/avatars/.htaccess",
                         "backend/services/basjoo_trial.php", "README.md", *DOCS]:
            if required not in names:
                raise ValueError("Incomplete export: " + required)
        for name in sorted(names):
            path = PurePosixPath(name)
            if path.is_absolute() or ".." in path.parts or "\\" in name or ":" in name:
                raise ValueError("Unexpected archive path")
            if path.suffix.lower() in {".log", ".pem", ".key", ".bak", ".zip", ".sqlite"} or path.name.startswith(".env"):
                raise ValueError("Unexpected runtime file: " + name)
            data = src.read(name)
            if name == "backend/services/basjoo_trial.php":
                # Offline archive only: no internal destination, even if given a runtime config.
                data, count = re.subn(
                    rb"(?ms)(^function vynx_basjoo_trial_http\([^\n]+\n\{\r?\n).*?^\}",
                    rb"\1    throw new RuntimeException('Offline instructor copy');\n}", data)
                if count != 1:
                    raise ValueError("Review changed HTTP transport before exporting")
            if name == "README.md":
                # Older operations notes remain references, not files shipped in this package.
                def reference(match):
                    label, link = match.groups()
                    ref = link.split("#")[0]
                    if link.startswith(("#", "https://", "http://")) or ref in names:
                        return match.group()
                    if any(entry.startswith(ref.rstrip("/") + "/") for entry in names):
                        return match.group()
                    if link.startswith(("docs/", "notes/")) or link in SKIP:
                        return label + " (tài liệu lưu tại repo)"
                    raise ValueError("Missing README link: " + link)

                text = re.sub(r"\[([^\]\n]+)\]\(([^)\n]+)\)", reference, data.decode("utf8"))
                data = ("> Bản dành cho giảng viên, đã ngắt kết nối HTTP tới bot nội bộ. Commit: `"
                        + revision + "`.\n\n" + text).encode("utf8")
            if path.suffix.lower() in {".php", ".js", ".mjs", ".cjs", ".json", ".md", ".py", ".ps1",
                                       ".txt", ".xml", ".sql", ".ini", ".html", ".yaml", ".yml"} and BLOCKED.search(data):
                raise ValueError("Review private reference before exporting: " + name)
            dst.writestr(PREFIX + name, data)
        dst.writestr("Readme.md", src.read("docs/README_NOP_BAI.md"))
    with target.open("xb") as file:
        file.write(output.getbuffer())
    print(f"Source: {revision}; {len(names)} files plus Readme.md; output: {target.name}")


if __name__ == "__main__":
    if len(sys.argv) != 2 or Path(sys.argv[1]).suffix.lower() != ".zip":
        sys.exit("Usage: python scripts/export-instructor.py NEW_OUTPUT.zip")
    try:
        export(Path(sys.argv[1]))
    except FileExistsError:
        sys.exit("Output already exists. Choose a new ZIP filename.")
