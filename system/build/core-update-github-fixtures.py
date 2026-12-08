#!/usr/bin/env python3
"""Build signed synthetic GitHub fixture catalogs from an extracted Beta 2 archive.
Never operates on the official repository; keys are generated in a temporary directory.
"""
import argparse
import datetime as dt
import importlib.util
import json
import pathlib
import re
import subprocess
import tempfile

ROOT = pathlib.Path(__file__).resolve().parents[1]
REPO = "hostellerie/geeklog-2.2.2"
MARKER = "system/updates/github-distribution-fixture.txt"

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--archive-root", type=pathlib.Path, required=True)
    parser.add_argument("--output", type=pathlib.Path, required=True)
    parser.add_argument("--tag", required=True)
    parser.add_argument("--sequence", type=int, required=True)
    args = parser.parse_args()
    if not re.fullmatch(r"lab-update-[0-9]+-[0-9]+", args.tag) or args.sequence <= 0:
        raise ValueError("Invalid isolated lab tag or sequence")
    base = args.archive_root.resolve(strict=True)
    if not (base / "system/updates/core-update-lab.php").is_file() or (base / MARKER).exists():
        raise ValueError("Expected a clean packaged Beta 2")
    out = args.output.resolve()
    out.mkdir(parents=True, exist_ok=False)
    spec = importlib.util.spec_from_file_location("builder", ROOT / "system/build/core-update-package.py")
    builder = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(builder)
    with tempfile.TemporaryDirectory() as tmp:
        temp = pathlib.Path(tmp)
        b3, rc1 = temp / "b3", temp / "rc1"
        for tree, version in ((b3, "2.2.3b3"), (rc1, "2.2.3rc1")):
            dest = tree / MARKER
            dest.parent.mkdir(parents=True)
            dest.write_text("SIMULATED GITHUB LAB ONLY: " + version + "\n", encoding="utf-8")
        records = []
        for old, new, before, after in (("2.2.3b2", "2.2.3b3", base, b3),
                                        ("2.2.3b3", "2.2.3rc1", b3, rc1)):
            identifier = "lab-" + old + "-to-" + new
            filename = identifier + ".zip"
            metadata = builder.build(before, after, out / filename, identifier,
                                     "release", old, new, "2.2.3", [MARKER])
            records.append(dict(id=identifier, kind="release", from_schema=["2.2.3"],
                                version=new, schema="2.2.3", php_min="5.6.4",
                                databases=["mysql", "pgsql"], requires=[], conflicts=[],
                                supersedes=[], issues=[1291], security=False,
                                notes="Synthetic GitHub test only; not an official release.",
                                package=dict(url=f"https://github.com/{REPO}/releases/download/{args.tag}/{filename}",
                                             bytes=metadata["bytes"], sha256=metadata["sha256"])))
            records[-1]["from"] = [old]
        now = dt.datetime.now(dt.timezone.utc).replace(microsecond=0)
        def stamp(value):
            return value.strftime("%Y-%m-%dT%H:%M:%SZ")
        for channel, updates in (("preview", records), ("stable", [])):
            catalog = dict(format=1, sequence=args.sequence, published_at=stamp(now),
                           expires_at=stamp(now + dt.timedelta(days=7)), channel=channel, updates=updates)
            path = out / (channel + ".json")
            path.write_bytes(builder.encode(catalog))
            key = temp / (channel + ".pem")
            public = out / (channel + "-TEST-public.pem")
            subprocess.run(["openssl", "genpkey", "-algorithm", "RSA", "-pkeyopt",
                            "rsa_keygen_bits:2048", "-out", str(key)], check=True,
                           stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
            subprocess.run(["openssl", "pkey", "-in", str(key), "-pubout", "-out", str(public)], check=True)
            subprocess.run(["openssl", "dgst", "-sha256", "-sign", str(key),
                            "-out", str(path) + ".sig", str(path)], check=True)
            subprocess.run(["openssl", "dgst", "-sha256", "-verify", str(public),
                            "-signature", str(path) + ".sig", str(path)], check=True)
    print("Generated isolated lab fixtures only:", args.tag)

if __name__ == "__main__":
    main()
