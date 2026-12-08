# Core Update Manager — experimental CLI

The installed distribution includes `system/updates/core-update-lab.php`. It is a CLI-only laboratory client, not a production updater. It requires an isolated, backed-up site, the explicit laboratory marker and trusted locally supplied catalog, detached signature and public key, plus separate database credentials as documented in the source checkout's `system/build/CORE-UPDATE-PREVIEW.md`.

The official GitHub distribution profile is not activated. Do not install test signing keys in official releases. The GitHub test mode uses fixed catalog endpoints on the development repository and permits only a verified catalog, exact repository release paths and one constrained HTTPS asset redirect. This is not yet an approved distribution service.

From a marked disposable installation, with the same separate DB environment variables as the local lab and a separately provisioned TEST public key:

```
php system/updates/core-update-lab.php check-github ROOT preview TEST_PUBLIC_KEY
php system/updates/core-update-lab.php install-github ROOT preview TEST_PUBLIC_KEY ID CATALOG_SHA256
```

Use an independent stable lab to check isolation. Never reuse a laboratory replay-state directory across unrelated test catalogs. The check result supplies the digest to review before install. No official or automatic update can be enabled via these commands. Real GitHub asset delivery and signed catalog publication still require end-to-end testing.
