# TinyMCE redistribution — release checklist

Geeklog uses TinyMCE 8.11.1 under GPL-2.0-or-later with `license_key: 'gpl'`. No commercial plugins or cloud services are required by this integration.

## Pinned provenance

| Component | Source |
| --- | --- |
| TinyMCE runtime subset | https://github.com/tinymce/tinymce-dist/tree/adce78c25c191077a35bb6cd8f7dc0f75308eb05 |
| TinyMCE upstream source (tag 8.11.1) | https://github.com/tinymce/tinymce/tree/5bc197e230d8d626ef1f1ae559bf82a10e758e67 |
| Language packs and translation tooling | https://github.com/mklkj/tinymce-i18n/tree/5081dc30a30a8597441ee692a690043d4d40f09f |

Historical audit of TinyMCE 8.11.0 on 2026-11-25 against Geeklog commit 4c46188627c09954a3c898552406ee9dcf71266c: all 61 files in vendor/ have identical Git blob IDs to the pinned upstream files. Runtime files match tinymce-dist; language JS files match langs8/; translation license and notice match the translation repository root. No vendor modifications were identified. This verifies provenance, not source completeness or legal compliance.

## Notices and licensing

- Keep vendor/license.md, vendor/notices.txt, vendor/langs/LICENSE.md and vendor/langs/NOTICE.md.
- The GPL v2 text is already included at public_html/docs/license in Geeklog; ensure release packaging retains it.
- TinyMCE upstream source license: GPL-2.0-or-later.
- The distribution notice lists DOMPurify 3.5.0 (MPL-2.0 OR Apache-2.0), PrismJS 1.30.0 (MIT) and prism-themes 1.9.0 (MIT). This is an upstream notice inventory, not proof that every library is included in the selected runtime subset. Verify actual bundled dependencies, their applicable license route, full notices and corresponding sources. In particular do not assume Apache-2.0 is compatible with GPL-2.0-only.
- Translation tooling and patches use MIT; language packs retain the applicable TinyMCE terms. The committed readable translation JS files and pinned translation tooling are relevant to the source distribution; confirm completeness.

## Corresponding source access — release policy (2026-12-10)

Do not bundle a separate TinyMCE source archive by default. For online distribution under the GPL, provide equivalent access to complete corresponding source alongside the binary download, using the pinned upstream source links above and exact references for bundled dependencies. Preserve all applicable licenses and notices. The maintainer must verify availability, completeness (including required build scripts, configuration, dependency and translation sources) and applicable licensing before publication. External hosting does not transfer the distributor's responsibility. If equivalent access cannot be ensured, arrange alternative hosting or a corresponding-source archive before distributing. A source tag alone does not establish compliance.

At release time, include these links on the download page and in release notes, verify them and record the result. No separate source archive is a routine prerequisite; complete corresponding-source access remains required.

References:
- https://www.tiny.cloud/docs/tinymce/latest/license-key/
- https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
- https://www.gnu.org/licenses/old-licenses/gpl-2.0-faq.html

Do not mark redistribution compliance complete until the release maintainer has verified corresponding-source access and licensing. This checklist is technical guidance, not a legal opinion.

Security update 2026-12-10: pinned 8.11.1 runtime subset checked against upstream Git blobs; translations unchanged. Corresponding-source access and licensing checks remain open; separate source archive is not required by default.
