# Core Update Manager — preview channel (2.2.3b2 → 2.2.3rc1)

The code version is distinct from database schema 2.2.3. Fresh Beta 2
installations declare VERSION 2.2.3b2. Never relabel a legacy site declaring
2.2.3 without independently verifying its exact source files.

The preview channel is opt-in and isolated from stable catalog replay state.
A signed catalog must list the exact source, target, schema, PHP range,
database driver, package size and SHA-256. Intermediate test releases may
use 2.2.3b3, 2.2.3b4 and so on, or distinct code-only patch IDs for the same
version. RC1 packages must be built for the precise source tree (including
applied patches); no downgrade or schema change is permitted.

## Disposable test installation only

1. Back up the whole test site and database. Stop its web server and background
   jobs. Use an isolated Linux copy with a separate disposable database,
   canonical root containing public_html, system, plugins and language.
2. Create the marker .geeklog-update-lab in that root with the exact contents
   geeklog-update-laboratory-v1 (no newline). Do not create it on a live site.
3. Build the ZIP from exact base/target trees using core-update-package.py
   (see --help). Supply every changed supported runtime path; refuse the
   incremental update if any required runtime deletion, protected path or
   schema change cannot be represented. Use the full manual upgrade instead.
4. Generate a compact JSON v1 catalog with channel preview, increasing
   sequence, UTC publication/expiry, exact source and target, and HTTPS ZIP
   URL on a separately trusted host. Sign the exact catalog bytes using an
   RSA key of at least 2048 bits (SHA-256, detached binary signature).
   Keep the private key off the site. Never trust a key received alongside
   an untrusted catalog. CI uses transient fixture keys, not a release key.
5. Set GL_LAB_DSN, GL_LAB_DB_USER, GL_LAB_DB_PASSWORD and GL_LAB_VARS_TABLE
   for the isolated database (the actual vars table). Prefer read-only DB
   credentials. Run from the installed Beta 2 distribution (no source checkout required for the CLI; the package builder remains a development tool):

       php system/updates/core-update-lab.php check ROOT CATALOG SIGNATURE PUBLIC_KEY HOST

   Review eligible updates and the exact catalog_sha256, then run:

       php system/updates/core-update-lab.php install ROOT CATALOG SIGNATURE PUBLIC_KEY HOST ID CATALOG_SHA256

   Check validates the signature and persists replay state but does not install
   files. Install stages via HTTPS, verifies size/digest and manifest,
   validates the old file hashes, lints PHP, journals file replacements and
   finalizes version/history only after checks. Recovery evidence and the
   downloaded ZIP are preserved. A nonzero exit is not a successful update:
   keep the server stopped and inspect the existing recovery journal/backup.
6. Start the test server only after finalized status; perform actual Geeklog
   login, administration, plugins, database and public-page smoke tests.
   The fixture proves the updater mechanics, not the full site runtime.

No production key, catalog host or real RC1 release is approved or supplied
here. The web admin status screen remains read-only. Do not use this lab
runner for production and do not advertise its fixture as an RC1 release.
