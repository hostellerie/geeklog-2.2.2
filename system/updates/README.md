# Core Update Manager — experimental CLI

The installed distribution includes `system/updates/core-update-lab.php`. It is a CLI-only laboratory client, not a production updater. It requires an isolated, backed-up site, the explicit laboratory marker and trusted locally supplied catalog, detached signature and public key, plus separate database credentials as documented in the source checkout's `system/build/CORE-UPDATE-PREVIEW.md`.

The official GitHub distribution profile is not activated. Do not install test signing keys in official releases. GitHub-hosted catalog retrieval and redirect policy are separate work items.
