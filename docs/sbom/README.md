# Software bill of materials

What is inside the `fairtprm:v3.1.0` image, in the two common formats, with a label on every component that says whether the application reaches it.

| File | Content |
|---|---|
| [fairtprm-v3.1.0.cdx.json](fairtprm-v3.1.0.cdx.json) | The inventory in CycloneDX 1.6 (JSON) |
| [fairtprm-v3.1.0.spdx.json](fairtprm-v3.1.0.spdx.json) | The inventory in SPDX 2.3 (JSON) |
| [reachability.json](reachability.json) | Reachability class and evidence for every component |
| [components.json](components.json) | Archive component (main, universe) of every operating system package |
| [ADVISORIES.md](ADVISORIES.md) | The security assessment of this image: decision, open advisories, known exploitation, support, changes |
| [advisories.json](advisories.json) | The same assessment as data: every match, every count and every check result |
| `vex.json` | OpenVEX statements for this image, when the assessment has statements it can support |
| [SECURITY-POLICY.md](SECURITY-POLICY.md) | The release rules, thresholds and definitions |
| [HISTORY.md](HISTORY.md) | Earlier assessments, one line each; the records are in `history/` |
| [manifest.json](manifest.json) | Provenance, feed timestamps and the SHA-256 of every file in this directory |

Image: `sha256:39ba378406654eb801800fc518db03548fdf8e4fefa5dcf77fd780ed540e4200` (built 2026-12-27T14:34:18Z).

## What is counted

| Kind | Components | Source |
|---|---|---|
| Operating system packages (Ubuntu) | 341 | package database in the image |
| PHP libraries (Composer) | 9 | `vendor/composer/installed.json` |
| Front-end libraries and fonts bundled in the webroot | 59 | hand-kept list, checked against the files in the image |

## Reachability

Each component carries one class. In CycloneDX it is the property `fairtprm:reachability`; in SPDX it is a package annotation.

| Class | Meaning | OS | PHP | Front end |
|---|---|---|---|---|
| `direct` | started or called by the application | 52 | 3 |  |
| `loaded` | loaded into a running service or linked by a program the application starts | 132 |  |  |
| `dependency` | required by a used package, not seen loaded (data, configuration or helper) | 128 | 6 |  |
| `present` | part of the base system; not called by the application code (the system itself may use it) | 29 |  |  |
| `called` | loaded by pages and called by application code |  |  | 38 |
| `loaded-not-called` | loaded by pages, no call found in application code |  |  | 20 |
| `not-loaded` | in the webroot, not referenced by any page |  |  | 1 |

How it is decided:

- **OS packages.** `direct`: the package owns a service the entrypoint starts or a program the application runs (the list is in the build tool, each with the code that runs it). `loaded`: the package owns a shared library that a running service has mapped or that one of those programs links. `dependency`: required by a used package. `present`: none of these.
- **PHP libraries.** `direct`: application code names the library's namespace. `dependency`: required by such a library.
- **Front-end libraries.** `called`: a page loads the file and application code calls the library (or the theme script starts it for markup that a page really has). `loaded-not-called`: the browser downloads it, nothing calls it. `not-loaded`: no page references it.

Limits: this is reachability of a component, not of a single vulnerable function inside it. It is static evidence plus one observation of a running container, so a component marked `present` or `loaded-not-called` is unlikely to be exercised, not proven impossible to exercise.

## Front-end components

| Component | Version | License | Reachability | Where |
|---|---|---|---|---|
| bootstrap-css | 4.1.3 | MIT | `called` | `app/css/bootstrap.css` |
| bootstrap-css | 3.3.6 | MIT | `called` | `app/css/bootstrap.min.css` |
| chart.js | 4.4.1 | MIT | `called` | `app/js/chart.min.js` |
| dancing-script (font) | unversioned | OFL-1.1 | `called` | `app/fonts/dancing-script` |
| device.js | unversioned | MIT | `called` | `app/js/core.min.js (bundle)` |
| fflate | 0.8.3 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| flag-icons | unversioned | MIT | `called` | `app/flags` |
| font-awesome | 4.7.0 | OFL-1.1 AND MIT | `called` | `app/fonts/FontAwesome.otf, app/fonts/fontawesome-webfont.eot, app/fonts/fontawesome-webfont.svg, app/fonts/fontawesome-webfont.ttf, app/fonts/fontawesome-webfont.woff, app/fonts/fontawesome-webfont.woff2` |
| formstone stepper | 3.0.8 | MIT | `called` | `app/js/core.min.js (bundle)` |
| hyphen | 1.14.1 | ISC | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| jodit | 4.22.3 | MIT | `called` | `app/vendor/jodit/jodit.min.js, app/vendor/jodit/jodit.min.css, app/vendor/jodit/LICENSE.txt` |
| jquery | 3.7.1 | MIT | `called` | `app/js/core.min.js (bundle)` |
| jquery-migrate | 3.0.0 | MIT | `called` | `app/js/core.min.js (bundle)` |
| lightgallery (icon font) | 1.6.2 | GPL-3.0-only | `called` | `app/fonts/lg.eot, app/fonts/lg.svg, app/fonts/lg.ttf, app/fonts/lg.woff` |
| line icons (SVG set) | unversioned | NOASSERTION | `called` | `app/icons` |
| linearicons (free) | 1.0.0 | CC-BY-SA-4.0 | `called` | `app/fonts/Linearicons.eot, app/fonts/Linearicons.svg, app/fonts/Linearicons.ttf, app/fonts/Linearicons.woff` |
| material-design-icons (webfont) | 1.4.57 | OFL-1.1 | `called` | `app/fonts/materialdesignicons-webfont.eot, app/fonts/materialdesignicons-webfont.svg, app/fonts/materialdesignicons-webfont.ttf, app/fonts/materialdesignicons-webfont.woff, app/fonts/materialdesignicons-webfont.woff2` |
| modsecurity | 2.9.17 | Apache-2.0 | `called` | `/usr/lib/apache2/modules/mod_security2.so` |
| open-docx-editor | 0.9.4 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js, app/vendor/open-docx-editor/open-docx-editor.css, app/vendor/open-docx-editor/LICENSE.txt, app/vendor/open-docx-editor/THIRD-PARTY-NOTICES.md` |
| orderedmap | 2.1.1 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| page-transition | 1.1.3 | MIT | `called` | `app/js/core.min.js (bundle)` |
| pako | 1.0.11 | MIT AND Zlib | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-commands | 1.7.2 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-history | 1.5.2 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-keymap | 1.2.3 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-model | 1.25.13 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-state | 1.4.4 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-tables | 1.8.5 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-transform | 1.12.7 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| prosemirror-view | 1.44.0 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| rd-input-label | unversioned | MIT | `called` | `app/js/core.min.js (bundle)` |
| rd-navbar | 2.2.5 | NOASSERTION | `called` | `app/js/core.min.js (bundle)` |
| roboto (font) | unversioned | OFL-1.1 | `called` | `app/fonts/roboto` |
| rope-sequence | 1.3.4 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| template theme (style.css, fonts.css, script.js) | unversioned | NOASSERTION | `called` | `app/css/style.css, app/css/fonts.css, app/js/script.js` |
| utif | 3.1.0 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| w3c-keyname | 2.2.8 | MIT | `called` | `app/vendor/open-docx-editor/open-docx-editor.js` |
| wowjs | 1.1.3 | MIT | `called` | `app/js/core.min.js (bundle)` |
| UItoTop | unversioned | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| alpha modules (aUtil, aCounter, aProgressCircle, aCountdown, SimpleFilter, ScrollHandler, MultiToggles) | 0.1.x-1.2.x | CC-BY-SA-4.0 | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| bootstrap | 4.6.2 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| isotope-layout | 2.2.2 | GPL-3.0-only | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery-countdown (Keith Wood) | 2.0.2 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery-form | 3.51.0 | MIT OR GPL-2.0-only | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery-resize (Ben Alman) | unversioned | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery-touchswipe | 1.6.18 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery.cookie | unversioned | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery.duotone | 1.2.3 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| jquery.easing | 1.4.0 | BSD-3-Clause | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| lightgallery | 1.6.2 | GPL-3.0-only | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| materialize parallax | unversioned | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| owl.carousel | 2.2.1 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| popper.js | 1.16.1 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| rd-calendar | 1.2.0 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| regula | 1.3.4 | BSD-3-Clause | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| select2 | 4.0.13 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| slick-carousel | 1.6.0 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| vide | 0.5.2 | MIT | `loaded-not-called` | `app/js/core.min.js (bundle)` |
| select2 | 4.0.13 | MIT | `not-loaded` | `app/js/vendor/select2-4.0.13.min.js` |

## PHP libraries

| Library | Version | Reachability | Evidence |
|---|---|---|---|
| dompdf/dompdf | v3.1.6 | `direct` | namespace Dompdf used in api/assessment-download-pdf.php, api/assessment-report-pdf.php, api/grc-assessment-report.php |
| dompdf/php-font-lib | 1.0.2 | `dependency` | required by dompdf/dompdf |
| dompdf/php-svg-lib | 1.0.2 | `dependency` | required by dompdf/dompdf |
| masterminds/html5 | 2.10.0 | `dependency` | required by dompdf/dompdf |
| onelogin/php-saml | 4.3.2 | `direct` | namespace OneLogin used in includes/classes/SAMLHandler/Login.php |
| phpmailer/phpmailer | v7.5.0 | `direct` | namespace PHPMailer\PHPMailer used in includes/classes/EmailService.php, includes/classes/EmailService/AdminSends.php, includes/classes/EmailService/Alerts.php |
| robrichards/xmlseclibs | 3.1.5 | `dependency` | required by onelogin/php-saml |
| sabberworm/php-css-parser | v9.3.0 | `dependency` | required by dompdf/php-svg-lib |
| thecodingmachine/safe | v3.4.0 | `dependency` | required by sabberworm/php-css-parser |

## Verifying your image

The files here describe one image, identified by its digest. Before you apply them to an installation, compare:

```
docker image inspect --format '{{.Id}} {{json .RepoDigests}}' dockerregistry.fairtprm.com/fairtprm:v3.1.0
```

The output must contain `sha256:39ba378406654eb801800fc518db03548fdf8e4fefa5dcf77fd780ed540e4200`. A different digest is a different build: these files do not describe it.
To check that a file was not altered after it was published, compare its SHA-256 (`sha256sum <file>`) with the value in `manifest.json`. The CycloneDX file is signed with the release key and attached to the image ([docs/signing](../signing/README.md)). No build attestation is published.

Nothing here needs anything from an installation: no scanner, service, API key or outbound connection. The files are made when the image is built.

## Keeping it current

The files are regenerated from the image whenever a dependency changes. The release checks refuse to pass when the image and these files disagree (OS package list, `composer.lock`, or any bundled front-end file), and when a component has a known advisory with a fix available.
