"""Run Dashboard upgrades as the project owner via the local user manager."""
import argparse
import subprocess
import sys
import tempfile
from pathlib import Path

import Manual_Update_Program as program


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--both", action="store_true")
    parser.add_argument("--check-only", action="store_true")
    parser.add_argument("--zip")
    args, options = parser.parse_known_args()
    allowed = ("--keep=", "--backup-exclude=", "--backup-exclude-format=")
    if any(not option.startswith(allowed) for option in options):
        parser.error("Unexpected WebUI option")
    args.repo = "https://github.com/marion001/VBot_Offline"
    args.branch = program.default_update_branch()
    args.timeout = 120
    root = Path(__file__).resolve().parent
    if args.both:
        command = [sys.executable, "Manual_Update_Program.py", "--both",
                   "--web-backup-before-update", "--branch", args.branch, "--timeout", str(args.timeout)]
        command.extend("--web-" + option[2:] for option in options)
        if args.zip:
            command.extend(["--zip", args.zip])
        if args.check_only:
            command.append("--check-only")
        subprocess.run(command, cwd=root, check=True)
        return
    with tempfile.TemporaryDirectory(dir=root.parent) as tmp:
        archive = program.acquire_zip(args, Path(tmp))
        commands = [[sys.executable, "Manual_Update_WebUI.py", "--zip", str(archive),
                     "--backup-before-update", *options]]
        for command in commands:
            subprocess.run(command + ["--check-only"], cwd=root, check=True)
        if not args.check_only:
            for command in commands:
                subprocess.run(command, cwd=root, check=True)


if __name__ == "__main__":
    main()
