# =============================================================================
# Fair TPRM - v3.1.0 Docker image (Ubuntu 26.04 LTS)
#
# Build and publish (single-arch linux/amd64):
#
#     docker pull dockerregistry.fairtprm.com/fairtprm:v2.6.1
#     docker buildx build --provenance=false --sbom=false \
#         -t dockerregistry.fairtprm.com/fairtprm:v3.1.0 --load .
#     docker push dockerregistry.fairtprm.com/fairtprm:v3.1.0
#
# Manifest format: the published image must be one Docker schema-2 manifest,
# not an OCI image index. buildx attaches provenance and SBOM attestations by
# default and wraps the result in an index; the in-app upgrader of deployed
# containers asks the registry for a schema-2 manifest only and would get
# "404 MANIFEST_UNKNOWN". Always build with --provenance=false --sbom=false
# and push from the local image store.
#
# Layers: the final image must stay at 10 layers or fewer. It has the Ubuntu
# base layer, one package layer and one application layer.
#
# Stages:
#   modsec-build  compiles the pinned ModSecurity 2.9.x release (version and
#                 checksum below) against this release's libraries. The module
#                 is not installed from the distribution, so a fix reaches the
#                 image by bumping the two build arguments.
#   base          the published v2.6.1 image. It only lends files: the webroot
#                 that php_patches overlays, the Apache site, the PHP hardening
#                 ini, the ModSecurity and ClamAV configuration, and Composer
#                 (a build tool, removed again before the layer is written).
#   final         ubuntu:26.04 + one package layer + one application layer.
#
# Why bind mounts: the application layer reads base, modsec-build and the build
# context through "RUN --mount=type=bind" instead of COPY. A COPY would put
# every inherited file into a layer of its own, and the files the build then
# deletes (Composer, the old docroot updates.php, TinyMCE, the bundled
# PHPMailer 5.2.9, the website template) would stay downloadable in that
# layer. With mounts they never enter the image.
#
# Only persistent/php_patches and persistent/icons are read from the build
# context. Never use "COPY .": internal files must not reach
# the image (.dockerignore lists them as a second guard).
#
# Checks are written as "if ...; then exit 1; fi" or as a plain test: a command
# negated with "!" never stops a "set -e" shell.
# =============================================================================
FROM ubuntu:26.04 AS modsec-build
ARG MODSEC_VERSION=2.9.17
ARG MODSEC_SHA256=cddb4e76b70287a028ea5613ea7dc1a96ac1650f00273db90cb07e1d2e04f976
# libcurl4-openssl-dev, not the GnuTLS flavor: the final image already carries
# libcurl4t64 (curl, php8.5-curl), so the module needs no second copy of libcurl.
RUN set -e; \
    export DEBIAN_FRONTEND=noninteractive; \
    apt-get update; \
    apt-get -y --no-install-recommends install ca-certificates curl build-essential pkgconf \
        apache2-dev libxml2-dev libpcre2-dev libyajl-dev libcurl4-openssl-dev; \
    curl -fsSL -o /tmp/modsec.tar.gz \
        "https://github.com/owasp-modsecurity/ModSecurity/releases/download/v${MODSEC_VERSION}/modsecurity-v${MODSEC_VERSION}.tar.gz"; \
    echo "${MODSEC_SHA256}  /tmp/modsec.tar.gz" | sha256sum -c -; \
    mkdir /src && tar -xzf /tmp/modsec.tar.gz -C /src --strip-components=1; \
    cd /src; \
    ./configure --with-pcre2 --without-lua --disable-mlogc; \
    make -j"$(nproc)"; \
    mkdir /out; \
    so="$(find /src/apache2 -name mod_security2.so | head -n 1)"; \
    install -m 0644 "$so" /out/mod_security2.so; \
    install -m 0644 /src/unicode.mapping /out/unicode.mapping; \
    grep -aq "ModSecurity for Apache/${MODSEC_VERSION} " /out/mod_security2.so; \
    if ldd /out/mod_security2.so | grep -qi lua; then echo 'MODSEC FAIL: links Lua'; exit 1; fi; \
    printf '%s\n' "${MODSEC_VERSION}" > /out/version

FROM dockerregistry.fairtprm.com/fairtprm:v2.6.1 AS base

FROM ubuntu:26.04
LABEL maintainer="Tim Rice - Hack Range" version="3.1.0"

# Layer 1: operating system packages.
#
# mysql and clamav are created first with the uid/gid they have in every image
# so far (100:102 and 101:103). Existing /var/lib/mysql volumes are owned by
# those numbers and entrypoint.sh does not re-own the data directory; the
# package scripts would otherwise hand out different numbers on Ubuntu.
#
# PHP 8.5 comes from the Ubuntu archive, so no third-party repository is
# configured. The apt sources are cut to main and universe; universe supplies
# php8.5-intl, php8.5-xsl, php8.5-zip (with libzip5) and the Carlito/Caladea
# fonts. ModSecurity is not installed from the archive (see modsec-build), so
# its Lua library (liblua5.1-0, universe) is not pulled in; libyajl2 is the one
# library the module needs that nothing else installs. liblua5.4-0 stays: it is
# a hard dependency of apache2-bin (mod_lua, never enabled here).
#
# The stock "ubuntu" login user is removed, and so is /usr/bin/pebble: a Go
# service manager the base image ships outside dpkg, which apt never patches
# and this container never runs.
#
# freshclam runs once so the image starts with virus signatures; clamd refuses
# to start without a database and the entrypoint's freshclam needs the network.
RUN set -eux; \
    export DEBIAN_FRONTEND=noninteractive; \
    groupadd -r -g 102 mysql; \
    useradd -r -u 100 -g 102 -d /nonexistent -s /bin/false -c 'MySQL Server' mysql; \
    groupadd -r -g 103 clamav; \
    useradd -r -u 101 -g 103 -d /var/lib/clamav -s /bin/false clamav; \
    userdel -r ubuntu; \
    sed -i 's/^Components: .*/Components: main universe/' /etc/apt/sources.list.d/ubuntu.sources; \
    apt-get update; \
    apt-get -y dist-upgrade; \
    apt-get -y --no-install-recommends install \
        ca-certificates curl \
        apache2 libapache2-mod-php8.5 libyajl2 \
        php8.5-cli php8.5-curl php8.5-gd php8.5-intl php8.5-mbstring php8.5-mysql \
        php8.5-readline php8.5-sqlite3 php8.5-xml php8.5-xsl php8.5-zip \
        mariadb-server mariadb-client \
        clamav-daemon clamav-freshclam \
        cron sudo openssl socat procps poppler-utils \
        libreoffice-writer python3-uno \
        fonts-liberation fonts-crosextra-carlito fonts-crosextra-caladea; \
    if dpkg-query -W -f='${Package} ${Status}\n' 2>/dev/null | grep -E '^(libapache2-mod-security2|liblua5\.1-0|modsecurity-crs) .*ok installed'; then \
        echo 'PACKAGE FAIL: the distribution WAF package or its Lua library is installed'; exit 1; fi; \
    [ "$(id -u mysql):$(id -g mysql)" = 100:102 ]; \
    [ "$(id -u clamav):$(id -g clamav)" = 101:103 ]; \
    rm -rf /usr/bin/pebble /var/lib/pebble; \
    sed -i 's/^Checks[[:space:]].*/Checks 1/' /etc/clamav/freshclam.conf; \
    freshclam --quiet; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/*

# Layer 2: the application.
#
# First the files lent by the v2.6.1 base are put in place, with the settings
# that base lineage carried (Apache modules, the port, PHP and ClamAV
# settings). Then persistent/php_patches is laid over the webroot, file by
# file, and the result is verified against a manifest.
#
# MariaDB data directory: Ubuntu builds MariaDB with /var/lib/mariadb as the
# default. The volume, entrypoint.sh and every compose file use /var/lib/mysql,
# so a server left on the default writes the database into the container layer
# and a recreated container starts empty. 99-fairtprm-tuning.cnf (from
# php_patches) pins datadir, the build fails if
# the server would resolve anything else, and entrypoint.sh checks it again at
# every start.
RUN --mount=type=bind,from=base,source=/,target=/mnt/base \
    --mount=type=bind,from=modsec-build,source=/out,target=/mnt/modsec \
    --mount=type=bind,source=persistent/php_patches,target=/mnt/src/php_patches \
    --mount=type=bind,source=persistent/icons,target=/mnt/src/icons \
    set -e; \
    b=/mnt/base; \
    mkdir -p /tmp/build; \
    cp -a /mnt/src/php_patches /mnt/src/icons /tmp/build/; \
    cp -a /mnt/modsec /tmp/build/modsec; \
    \
    rm -rf /var/www/html; \
    cp -a $b/var/www/html /var/www/html; \
    install -o root -g root -m 0755 $b/usr/local/bin/composer /usr/local/bin/composer; \
    install -o root -g root -m 0644 $b/etc/apache2/sites-available/000-default.conf /etc/apache2/sites-available/000-default.conf; \
    # A page that does not exist answers 404, with the branded error page. This
    # runs before the WAF, whose lockdown would answer with a misleading 403.
    printf '%s\n' '' '	# An address without a page behind it is a plain 404' \
        '	RewriteEngine On' \
        '	RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-f' \
        '	RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-d' \
        '	RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI}.php !-f' \
        '	RewriteCond %{REQUEST_URI} !^/(scim/v2|api/v2)(/|$)' \
        '	RewriteRule "^/" - [R=404,L]' > /tmp/build/not-found.conf; \
    sed -i '/^\tDirectoryIndex /r /tmp/build/not-found.conf' /etc/apache2/sites-available/000-default.conf; \
    grep -q '\[R=404,L\]' /etc/apache2/sites-available/000-default.conf; \
    install -o root -g root -m 0644 $b/etc/apache2/conf-available/security-hardening.conf /etc/apache2/conf-available/security-hardening.conf; \
    install -o root -g root -m 0644 $b/etc/php/8.5/apache2/conf.d/99-hardening.ini /etc/php/8.5/apache2/conf.d/99-hardening.ini; \
    install -o root -g root -m 0644 $b/etc/clamav/clamd.conf /etc/clamav/clamd.conf; \
    install -d -o root -g root -m 0755 /etc/modsecurity; \
    for f in modsecurity.conf lockdown-whitelist.conf scanner-detection.conf; do \
        install -o root -g root -m 0644 $b/etc/modsecurity/$f /etc/modsecurity/$f; \
    done; \
    \
    # The WAF module from the build stage, with the Apache module files the
    # distribution package would have supplied.
    install -o root -g root -m 0644 /tmp/build/modsec/mod_security2.so /usr/lib/apache2/modules/mod_security2.so; \
    install -o root -g root -m 0644 /tmp/build/modsec/unicode.mapping /etc/modsecurity/unicode.mapping; \
    printf '%s\n' '# Depends: unique_id' 'LoadModule security2_module /usr/lib/apache2/modules/mod_security2.so' \
        > /etc/apache2/mods-available/security2.load; \
    printf '%s\n' '<IfModule security2_module>' \
        '	# ModSecurity persistent data (collections used by the rate limit rules)' \
        '	SecDataDir /var/cache/modsecurity' \
        '	# The product rule files; the application rewrites three of them' \
        '	IncludeOptional /etc/modsecurity/*.conf' \
        '</IfModule>' > /etc/apache2/mods-available/security2.conf; \
    install -d -o www-data -g root -m 0755 /var/cache/modsecurity; \
    if ldd /usr/lib/apache2/modules/mod_security2.so | grep -Ei 'not found|lua'; then echo 'MODSEC FAIL: missing library or Lua'; exit 1; fi; \
    mkdir -p /usr/local/share/fairtprm; \
    cp /tmp/build/modsec/version /usr/local/share/fairtprm/modsecurity-version; \
    \
    a2enmod -q rewrite headers deflate remoteip unique_id security2; \
    a2dismod -q -f status; \
    a2enconf -q security-hardening; \
    echo 'Listen 8080' > /etc/apache2/ports.conf; \
    sed -i 's/^KeepAlive On$/KeepAlive Off/' /etc/apache2/apache2.conf; \
    grep -q '^KeepAlive Off$' /etc/apache2/apache2.conf; \
    sed -i 's/^expose_php = On/expose_php = Off/' /etc/php/8.5/apache2/php.ini; \
    usermod -aG clamav www-data; \
    mkdir -p /persistent/modsecurity/audit_log /persistent/modsecurity/rules /var/log/php \
             /run/mysqld /run/clamav /var/log/clamav /var/lib/mysql; \
    chown -R www-data:www-data /persistent/modsecurity /var/log/php; \
    chown mysql:mysql /run/mysqld /var/lib/mysql; \
    chown clamav:clamav /run/clamav /var/log/clamav; \
    \
    # The overlay: php_patches over the inherited webroot.
    pp=/tmp/build/php_patches; \
    \
    cp -rp $pp/api/.            /var/www/html/api/; \
    cp -rp $pp/cron/.           /var/www/html/cron/; \
    cp -rp $pp/saml/.           /var/www/html/saml/; \
    cp -rp $pp/includes/admin/. /var/www/html/includes/admin/; \
    mkdir -p /var/www/html/app/grip-reference; \
    cp -rp $pp/app/grip-reference/. /var/www/html/app/grip-reference/; \
    mkdir -p /var/www/html/app/hero-reference; \
    cp -rp $pp/app/hero-reference/. /var/www/html/app/hero-reference/; \
    # The guide's pictures and their access rule come from the overlay alone.
    rm -rf /var/www/html/app/docs; \
    mkdir -p /var/www/html/app/docs; \
    cp -rp $pp/app/docs/. /var/www/html/app/docs/; \
    cp -p  $pp/errors/403.html $pp/errors/404.html /var/www/html/errors/; \
    rm -f  /var/www/html/includes/admin/ai-platform.php; \
    mkdir -p /var/www/html/app/js; \
    cp -p  $pp/app/js/phone-input.js $pp/app/js/vat-input.js $pp/app/js/template-builder.js $pp/app/js/mobile-nav.js $pp/app/js/contract-sign.js $pp/app/js/contract-sign-designer.js $pp/app/js/signatures-pending.js $pp/app/js/contract-import.js $pp/app/js/contract-terms.js $pp/app/js/contract-ai-run.js $pp/app/js/contract-clause-batch.js $pp/app/js/contract-obligations.js $pp/app/js/contract-tabs.js $pp/app/js/contract-view.js $pp/app/js/contract-edit.js $pp/app/js/contract-portal-edit.js $pp/app/js/vendor-picker.js $pp/app/js/people-picker.js $pp/app/js/vendor-search.js $pp/app/js/table-sort.js $pp/app/js/domain-input.js $pp/app/js/clm-dashboard.js $pp/app/js/theme-mode.js $pp/app/js/command-palette.js $pp/app/js/event-handlers.js $pp/app/js/core.min.js /var/www/html/app/js/; \
    # The email template editor: Jodit (MIT), served from the webroot. It replaces
    # TinyMCE 6.8.5, whose open advisories are fixed only in the GPL-licensed 7.x.
    rm -rf /var/www/html/app/vendor/tinymce; \
    mkdir -p /var/www/html/app/vendor/jodit /var/www/html/app/vendor/open-docx-editor; \
    cp -p  $pp/app/vendor/open-docx-editor/* /var/www/html/app/vendor/open-docx-editor/; \
    cp -p  $pp/app/vendor/jodit/jodit.min.js $pp/app/vendor/jodit/jodit.min.css $pp/app/vendor/jodit/LICENSE.txt /var/www/html/app/vendor/jodit/; \
    mkdir -p /var/www/html/app/css/dark; \
    cp -p  $pp/app/css/dark/*.css /var/www/html/app/css/dark/; \
    mkdir -p /var/www/html/app/flags; \
    cp -rp $pp/app/flags/. /var/www/html/app/flags/; \
    mkdir -p /var/www/html/app/fonts; \
    cp -rp $pp/app/fonts/. /var/www/html/app/fonts/; \
    \
    cp -p  $pp/sidebar_nav.php $pp/init.php $pp/FairCalculator.php $pp/contact-fields.php \
           $pp/cron-jobs.php $pp/csp_behaviors.php $pp/nav-settings.php \
           /var/www/html/includes/; \
    \
    cp -p  $pp/fair-defaults.php $pp/field-reference.php \
           $pp/embed-tokens.php \
           /var/www/html/includes/admin/; \
    \
    cp -p  $pp/ACL.php $pp/Auth.php \
           $pp/EmailService.php $pp/LockdownService.php $pp/BreachAlertService.php \
           $pp/AIPlatformService.php $pp/GitHubOSINTScanner.php \
           $pp/BreachEvidenceValidator.php $pp/VendorPrivacyService.php \
           $pp/ShodanClient.php $pp/ShodanService.php $pp/SRSService.php $pp/Security.php $pp/Session.php \
           $pp/VendorAssessmentService.php $pp/AssessmentTranslationService.php \
           $pp/CyberTodoService.php $pp/ContractService.php $pp/ContractDocx.php $pp/ContractOffice.php $pp/ContractReviewService.php $pp/ContractPortalService.php $pp/ContractSignatureService.php $pp/ContractSeal.php $pp/ContractOtp.php $pp/ContractPdfSig.php $pp/ContractExecutionService.php $pp/ContractFiledDates.php $pp/ContractNoticeService.php $pp/ContractSignSpots.php $pp/ContractVendorRisk.php $pp/ContractRenewalService.php $pp/ContractInsightsService.php $pp/ContractSharePoint.php $pp/ContractRunbooks.php $pp/PqcProbe.php $pp/TextDiff.php \
           $pp/GripService.php $pp/HeroService.php \
           $pp/ZscalerService.php $pp/SAMLHandler.php $pp/Pagination.php \
           $pp/FaviconService.php $pp/ContinuousMonitor.php $pp/VirusScanService.php \
           $pp/BackupService.php $pp/APIService.php $pp/PolicyService.php \
           $pp/ShadowSaasRequestService.php \
           $pp/OpenCtemClient.php $pp/OpenCtemEvidenceCollector.php $pp/OpenCtemEvidenceService.php \
           $pp/AssessmentPdfBuilder.php \
           /var/www/html/includes/classes/; \
    \
    mkdir -p /var/www/html/includes/api-v2; \
    cp -rp $pp/includes/api-v2/. /var/www/html/includes/api-v2/; \
    \
    mkdir -p /var/www/html/includes/partials; \
    cp -rp $pp/includes/partials/. /var/www/html/includes/partials/; \
    mkdir -p /var/www/html/includes/pages; \
    cp -rp $pp/includes/pages/. /var/www/html/includes/pages/; \
    cp -rp $pp/includes/classes/. /var/www/html/includes/classes/; \
    mkdir -p /var/www/html/includes/FairCalculator; \
    cp -rp $pp/includes/FairCalculator/. /var/www/html/includes/FairCalculator/; \
    mkdir -p /var/www/html/includes/reports; \
    cp -rp $pp/includes/reports/. /var/www/html/includes/reports/; \
    mkdir -p /var/www/html/includes/init; \
    cp -rp $pp/includes/init/. /var/www/html/includes/init/; \
    mkdir -p /var/www/html/includes/sidebar; \
    cp -rp $pp/includes/sidebar/. /var/www/html/includes/sidebar/; \
    \
    cp -rp $pp/init-db/. /var/www/html/init-db/; \
    \
    cp -p  $pp/config.sample.php /var/www/html/config/; \
    \
    mkdir -p /var/www/html/includes/i18n; \
    cp -rp $pp/i18n/. /var/www/html/includes/i18n/; \
    \
    mkdir -p /var/www/html/lang; \
    cp -rp $pp/lang/. /var/www/html/lang/; \
    \
    cp -p  $pp/search-vendors.php $pp/grc-unified-assessment.php \
           $pp/vendor-document-delete.php $pp/send-assessment-email.php \
           $pp/generate-fair-ai-analysis.php $pp/ai-models.php \
           /var/www/html/api/; \
    \
    cp -p  $pp/grc-task-digest.php /var/www/html/cron/; \
    \
    cp -p  $pp/fair-analysis.php $pp/breach-alerts.php $pp/api-breach-scan-status.php \
           $pp/cyber-todo.php $pp/fourth-party-risk.php \
           $pp/grc-assessment.php $pp/grc-assessment-report.php $pp/grc-audit-report.php \
           $pp/grc-audits.php $pp/grc-controls.php $pp/grc-crosswalk.php \
           $pp/grc-dashboard.php $pp/grc-evidence.php $pp/grc-fairscore.php \
           $pp/grc-framework-report.php $pp/grc-frameworks.php $pp/grc-gaps.php \
           $pp/grc-monitors.php $pp/grc-policies.php $pp/grc-risks.php \
           $pp/grc-tasks.php $pp/admin.php $pp/index.php $pp/login.php $pp/profile.php \
           $pp/procurement-contracts.php $pp/procurement-cyber-status.php $pp/legal-ccpa-vendors.php $pp/legal-contracts.php $pp/contract-terms.php $pp/legal-contract.php $pp/legal-contract-import.php $pp/legal-contract-edit.php $pp/legal-contract-view.php $pp/signatures-pending.php $pp/my-clm-tasks.php $pp/legal-contract-playbook.php $pp/legal-clm-settings.php $pp/legal-clm-dashboard.php $pp/legal-obligations.php $pp/contract-obligation.php $pp/contract-sla.php $pp/legal-service-credits.php $pp/legal-templates.php $pp/contract-library.php $pp/contract-portal.php $pp/contract-portal-edit.php $pp/nda.php $pp/nda-start.php $pp/legal-nda.php $pp/employee-nda.php $pp/employee-nda-edit.php $pp/employee-ndas.php $pp/contract-sign.php $pp/shadow-saas.php $pp/shadow-saas-new.php $pp/shadow-saas-posture.php $pp/shadow-saas-itdr.php $pp/shadow-saas-ai-apps.php $pp/shadow-saas-ai-agents.php $pp/shadow-saas-ai-dashboard.php $pp/shadow-saas-compliance.php $pp/shadow-saas-requests.php $pp/shadow-saas-request.php $pp/grip-saas-users.php \
           $pp/vendor-assessment.php $pp/vendor-assessments.php \
           $pp/vendor-assessment-view.php $pp/vendor-detailed-summary.php \
           $pp/vendor-domains.php $pp/vendor-onboarding-list.php \
           $pp/vendor-onboarding.php \
           $pp/vendor-srs-list.php $pp/vendor-srs-compliance-report.php \
           $pp/view-result.php \
           $pp/admin-users-import.php $pp/api-rescore-status.php $pp/embed-auth.php $pp/documentation.php $pp/reference-doc.php \
           $pp/download-pdf.php $pp/error.php $pp/fair_dashboard.php $pp/fair-scenarios.php \
           $pp/fair_import-analysis.php $pp/fair_results.php $pp/logout.php \
           $pp/reports.php $pp/vendor-annual-review-history.php $pp/vendor-annual-review.php \
           $pp/vendor-annual-reviews-list.php $pp/vendor-onboarding-export.php \
           $pp/vendor-onboarding-import.php $pp/vendor-srs-details.php \
           $pp/vendor-srs-export.php $pp/vendor-srs-import.php \
           /var/www/html/; \
    \
    cp -p  $pp/v3.1.0.sql /var/www/html/sql_updates/; \
    find /var/www/html/sql_updates -maxdepth 1 -type f \
         ! -name 'v3.1.0.sql' ! -name 'index.html' -delete; \
    rm -rf /var/www/html/sql_updates/.applied_hashes; \
    \
    cp -p  $pp/grc-assessment-rules.conf /etc/modsecurity/grc-assessment-rules.conf; \
    cp -p  $pp/open-tprm.cron /etc/cron.d/open-tprm; \
    chmod 644 /etc/cron.d/open-tprm; \
    \
    cp -p  $pp/entrypoint.sh /usr/local/bin/entrypoint.sh; \
    chmod 755 /usr/local/bin/entrypoint.sh; \
    \
    # www-data reaches root-owned files only through a helper that checks the content.
    # The base image let it run "tee" on the cron file and the WAF files, which wrote
    # anything: a root cron job, or an Apache directive that loads code as root.
    install -o root -g root -m 0755 $pp/fairtprm-root-write /usr/local/sbin/fairtprm-root-write; \
    install -o root -g root -m 0755 $pp/fairtprm-audit-sink /usr/local/sbin/fairtprm-audit-sink; \
    sh -n /usr/local/sbin/fairtprm-audit-sink; \
    php -l /usr/local/sbin/fairtprm-root-write >/dev/null; \
    printf '%s\n' 'www-data ALL=(root) NOPASSWD: /usr/local/sbin/fairtprm-root-write /etc/cron.d/open-tprm' > /etc/sudoers.d/crontab-writer; \
    { for f in /etc/modsecurity/modsecurity.conf /etc/modsecurity/lockdown-whitelist.conf /etc/modsecurity/scanner-detection.conf \
               /persistent/modsecurity/audit_log/modsec_audit.json; do \
          printf '%s\n' "www-data ALL=(root) NOPASSWD: /usr/local/sbin/fairtprm-root-write $f"; done; \
      printf '%s\n' 'www-data ALL=(root) NOPASSWD: /usr/sbin/apachectl graceful' 'www-data ALL=(root) NOPASSWD: /usr/sbin/apachectl configtest'; \
    } > /etc/sudoers.d/modsecurity-writer; \
    chmod 0440 /etc/sudoers.d/crontab-writer /etc/sudoers.d/modsecurity-writer; \
    visudo -c -q; \
    if grep -rqw 'tee' /etc/sudoers /etc/sudoers.d; then echo 'SUDOERS FAIL: a rule still allows tee'; exit 1; fi; \
    sed -i 's/^expose_php = On/expose_php = Off/' /etc/php/*/cli/php.ini; \
    sed -i 's/^Checks[[:space:]].*/Checks 1/' /etc/clamav/freshclam.conf; \
    \
    cp -p  $pp/fairtprm-tuning.cnf /etc/mysql/mariadb.conf.d/99-fairtprm-tuning.cnf; \
    chmod 644 /etc/mysql/mariadb.conf.d/99-fairtprm-tuning.cnf; \
    for ini in /etc/php/*/apache2/conf.d/99-hardening.ini /etc/php/*/fpm/conf.d/99-hardening.ini /etc/php/*/cli/conf.d/99-hardening.ini; do \
        [ -f "$ini" ] && printf '\n; Large-backup restore/upload headroom (appended; last value wins)\nupload_max_filesize = 8G\npost_max_size = 8G\nmax_input_time = 1800\n' >> "$ini"; \
    done; \
    printf 'Timeout 1800\n<IfModule mod_proxy.c>\nProxyTimeout 1800\n</IfModule>\n' > /etc/apache2/conf-enabled/zz-fairtprm-timeout.conf; \
    printf '# API reference docs (OpenAPI/Swagger/Postman) must not be world-readable\n# static files. Deny direct access; they are served by reference-doc.php behind\n# the admin session.\n<LocationMatch "^/app/(grip|hero)-reference/">\n    Require all denied\n</LocationMatch>\n' > /etc/apache2/conf-enabled/zz-fairtprm-reference-deny.conf; \
    printf '# No .sql file is ever served directly over HTTP. Schema and migration files\n# reach the database from inside the container (entrypoint seeding) or through\n# the admin backup/update pages, which read them server-side. Fetching one off\n# the docroot is never legitimate.\n<LocationMatch "^/(init-db|migrations)/">\n    Require all denied\n</LocationMatch>\n<FilesMatch "\\.sql$">\n    Require all denied\n</FilesMatch>\n' > /etc/apache2/conf-enabled/zz-fairtprm-sql-deny.conf; \
    \
    composer require onelogin/php-saml:^4.3 --no-interaction --no-progress \
        --working-dir=/var/www/html; \
    \
    # Replace the hand-vendored PHPMailer 5.2.9 (CVE-2016-10033/10045 mail-transport
    # RCE, GHSA-5f37-gxvh-23v6, on CISA KEV) with the Composer-managed 6.x line, and
    # delete the old bundled copy so the vulnerable code no longer ships at all.
    # EmailService only uses the SMTP transport, so this is a drop-in for its API.
    # ^7.4: every release before 7.4.0 carries the 2026-12-04 advisories (header,
    # address and MIME injection, STARTTLS buffer, ReDoS), and Composer refuses
    # them. 7.0's only BC break is a static setLanguage() for subclasses.
    composer require phpmailer/phpmailer:^7.4 --no-interaction --no-progress \
        --working-dir=/var/www/html; \
    rm -rf /var/www/html/app/template/site/bat/phpmailer; \
    \
    # dompdf 3.1.5 carries six advisories (GHSA-8hg6-c449-896m, -f5gf-2cj8-52g2,
    # -7x2p-4jvh-6384, -wvh6-f5jh-8gw4, -cx96-42px-69fm, -j8qw-6jw8-r297), all
    # fixed in 3.1.6. The PDF export paths render app-generated HTML containing
    # vendor-supplied text, so this is reachable. Same major version, no API break.
    composer update dompdf/dompdf --no-dev --optimize-autoloader \
        --no-interaction --no-progress --working-dir=/var/www/html; \
    \
    # Composer is a build tool: nothing runs it after this point. Left in the
    # image it is a component with its own advisories (2.9.7 had six), so it is
    # removed. To add or update a PHP library, do it above this line.
    rm -f /usr/local/bin/composer; \
    # The website template the theme came from (demo pages, a second copy of
    # every bundled script). No page uses it and Apache refuses to serve it.
    # Only the three default branding images survive: entrypoint.sh copies them
    # into /persistent/branding on first boot.
    find /var/www/html/app/template -type f \
        ! -path '*/site/images/logo-default-418x78.png' ! -path '*/site/images/logo-inverse-416x78.png' \
        ! -path '*/site/images/favicon.ico' -delete; \
    find /var/www/html/app/template -depth -type d -empty -delete; \
    \
    # includes/schema/*.sql are unreferenced reference copies (the live seeding
    # path is init-db/00-master_schema.sql, where entrypoint.sh substitutes a
    # per-install random password). They shipped a well-known example bcrypt
    # under a comment that named the wrong password. Overlay the corrected
    # copies from the repository so the image matches the repo byte for byte,
    # rather than patching them in place.
    cp -p  $pp/includes/schema/master_schema.sql $pp/includes/schema/schema_sqlite.sql \
           /var/www/html/includes/schema/; \
    \
    cp -p  /tmp/build/icons/announcement-03.svg /var/www/html/app/icons/announcement-03.svg; \
    \
    rm -f /var/www/html/lockdown.php; \
    rm -f /var/www/html/updates.php; \
    \
    cp -p  $pp/LICENSE.md /var/www/html/LICENSE.md; \
    \
    echo 'v3.1.0' > /var/www/html/VERSION; \
    # Build time for Admin > Version. A PHP file under includes/ rather than a
    # plain file at the web root, so it is never served; the in-app upgrader
    # extracts /var/www/html, so an in-place upgrade carries the new date too.
    built="$(date -u +%Y-%m-%dT%H:%M:%SZ)"; \
    printf "<?php\n// Written at image build time; read by Admin > Version.\nreturn ['build_date' => '%s'];\n" "$built" > /var/www/html/includes/build-info.php; \
    install -d -m 0755 /usr/local/lib/fairtprm; \
    install -m 0755 -o root -g root $pp/office/clm_office.py /usr/local/lib/fairtprm/clm_office.py; \
    mkdir -p /usr/local/share/fairtprm; \
    { echo "php $(php -r 'echo PHP_VERSION;')"; \
      dpkg-query -W -f='${Package} ${Version}\n' 'php*-cli' apache2 openssl libssl3t64 mariadb-server libc6 curl libreoffice-writer | awk 'NF == 2'; \
      echo "modsecurity $(cat /usr/local/share/fairtprm/modsecurity-version)"; \
    } > /usr/local/share/fairtprm/runtime-versions; \
    cat /usr/local/share/fairtprm/runtime-versions; \
    grep -q '^libssl3t64 ' /usr/local/share/fairtprm/runtime-versions; \
    grep -q '^mariadb-server ' /usr/local/share/fairtprm/runtime-versions; \
    # The same build time, outside the webroot: the in-app upgrader never replaces
    # it, so Admin > Version can tell a container whose files are newer than its
    # image (upgraded in place, OS packages not updated). PHP may read this one
    # directory; a container started from an older image cannot, which says the same.
    printf '%s\n' "$built" > /usr/local/share/fairtprm/image-build; \
    # Tells the application that this image has the checking helper (PHP cannot see /usr/local/sbin).
    : > /usr/local/share/fairtprm/root-write; \
    for ini in /etc/php/*/apache2/conf.d/99-hardening.ini /etc/php/*/fpm/conf.d/99-hardening.ini; do \
        if [ -f "$ini" ] && ! grep -q '^open_basedir.*/usr/local/share/fairtprm' "$ini"; then sed -i '/^open_basedir[[:space:]]*=/ s#[[:space:]]*$#:/usr/local/share/fairtprm#' "$ini"; fi; \
    done; \
    grep -q '^open_basedir.*:/usr/local/share/fairtprm$' /etc/php/*/apache2/conf.d/99-hardening.ini; \
    # The cleanup job deletes session files older than this. The application ends idle sessions itself
    # (Admin > General), so this is the largest value that page takes, not the limit.
    sed -i 's/^session\.gc_maxlifetime *=.*/session.gc_maxlifetime = 86400/' /etc/php/*/apache2/conf.d/99-hardening.ini; \
    grep -q '^session\.gc_maxlifetime = 86400$' /etc/php/*/apache2/conf.d/99-hardening.ini; \
    chown -R www-data:www-data /var/www/html/; \
    rm -rf /tmp/build; \
    \
    for f in \
        /var/www/html/includes/sidebar_nav.php \
        /var/www/html/includes/init.php \
        /var/www/html/includes/cron-jobs.php \
        /var/www/html/includes/FairCalculator.php \
        /var/www/html/includes/admin/email.php \
        /var/www/html/includes/admin/fair-defaults.php \
        /var/www/html/includes/admin/field-reference.php \
        /var/www/html/includes/admin/assessment-templates.php \
        /var/www/html/includes/admin/api-integration.php \
        /var/www/html/includes/admin/shadow-saas-grip.php \
        /var/www/html/includes/admin/version.php \
        /var/www/html/includes/admin/general.php \
        /var/www/html/includes/admin/api-tokens.php \
        /var/www/html/includes/admin/backup.php \
        /var/www/html/includes/admin/lockdown.php \
        /var/www/html/includes/admin/saml.php \
        /var/www/html/includes/admin/scheduler.php \
        /var/www/html/includes/admin/shodan-srs.php \
        /var/www/html/includes/admin/srs.php \
        /var/www/html/includes/admin/updates.php \
        /var/www/html/includes/admin/users.php \
        /var/www/html/includes/admin/workflows.php \
        /var/www/html/includes/admin/activity-log.php \
        /var/www/html/profile.php \
        /var/www/html/includes/classes/AssessmentTranslationService.php \
        /var/www/html/includes/classes/CyberTodoService.php \
        /var/www/html/includes/classes/FourthPartyCatalog.php /var/www/html/includes/classes/FourthPartyDetector.php \
        /var/www/html/includes/classes/FourthPartyService.php /var/www/html/includes/classes/SubprocessorMatcher.php \
        /var/www/html/includes/partials/fourth-party-dns.php /var/www/html/cron/fourth-party-dns.php \
        /var/www/html/includes/i18n/en.php \
        /var/www/html/includes/i18n/es.php \
        /var/www/html/includes/i18n/it.php \
        /var/www/html/includes/i18n/uk.php \
        /var/www/html/includes/i18n/zh-Hans.php \
        /var/www/html/includes/i18n/hi.php \
        /var/www/html/includes/i18n/fr.php \
        /var/www/html/includes/i18n/pt.php \
        /var/www/html/api/assessment-submit.php \
        /var/www/html/api/assessment-certificate-upload.php \
        /var/www/html/includes/classes/EmailService.php \
        /var/www/html/includes/classes/LockdownService.php \
        /var/www/html/includes/classes/BreachAlertService.php \
        /var/www/html/includes/classes/AIPlatformService.php \
        /var/www/html/includes/classes/GitHubOSINTScanner.php \
        /var/www/html/includes/classes/BreachEvidenceValidator.php \
        /var/www/html/includes/classes/ShodanClient.php \
        /var/www/html/includes/classes/ShodanService.php \
        /var/www/html/includes/classes/Auth.php \
        /var/www/html/includes/classes/Security.php \
        /var/www/html/includes/classes/Session.php \
        /var/www/html/includes/classes/VendorAssessmentService.php \
        /var/www/html/includes/classes/ContractService.php \
        /var/www/html/includes/classes/ContractDocx.php \
        /var/www/html/includes/classes/ContractOffice.php \
        /var/www/html/includes/classes/ContractReviewService.php \
        /var/www/html/includes/classes/ContractPortalService.php \
        /var/www/html/contract-portal.php \
        /var/www/html/contract-sign.php \
        /var/www/html/includes/classes/ContractSignatureService.php \
        /var/www/html/includes/classes/ContractSignature/SignerFlow.php \
        /var/www/html/includes/classes/ContractSignature/Layout.php \
        /var/www/html/includes/classes/ContractSignature/AdobeFields.php \
        /var/www/html/includes/classes/ContractSignature/Finalize.php \
        /var/www/html/includes/classes/ContractSeal.php \
        /var/www/html/includes/classes/ContractOtp.php \
        /var/www/html/includes/classes/ContractPdfSig.php /var/www/html/includes/classes/ContractPdfTail.php \
        /var/www/html/includes/classes/ContractSignSpots.php \
        /var/www/html/includes/classes/ContractExecutionService.php \
        /var/www/html/includes/classes/ContractTermsService.php \
        /var/www/html/includes/classes/ContractTerms/Records.php \
        /var/www/html/includes/classes/ContractAccess/ReadAccess.php \
        /var/www/html/includes/classes/ContractImportService.php /var/www/html/includes/classes/ContractImport/Reader.php \
        /var/www/html/includes/classes/ContractImport/Check.php /var/www/html/includes/classes/ContractImport/Run.php \
        /var/www/html/includes/classes/ContractImport/Template.php /var/www/html/cron/clm-import.php /var/www/html/cron/clm-nda-requests.php \
        /var/www/html/legal-contract-import.php /var/www/html/includes/pages/legal-contract-import/view.php \
        /var/www/html/includes/pages/legal-contract-import/waiting.php /var/www/html/includes/classes/ContractImport/Activate.php \
        /var/www/html/includes/classes/ContractImport/Attribution.php /var/www/html/includes/classes/ContractDeletionService.php \
        /var/www/html/includes/classes/ContractDeletion/Purge.php /var/www/html/includes/pages/legal-contract/cards/deletion.php \
        /var/www/html/includes/classes/UserDepartureService.php /var/www/html/includes/classes/UserDeparture/Items.php \
        /var/www/html/includes/classes/UserDeparture/Reassign.php /var/www/html/includes/admin/handover.php \
        /var/www/html/includes/classes/AdobeSignClient.php /var/www/html/includes/classes/ContractAdobeSignService.php \
        /var/www/html/api/adobesign-webhook.php /var/www/html/cron/clm-adobesign.php \
        /var/www/html/includes/pages/legal-clm-settings/adobesign-card.php /var/www/html/includes/pages/legal-clm-settings/adobesign-actions.php /var/www/html/includes/pages/legal-clm-settings/adobesign-return.php \
        /var/www/html/includes/pages/legal-contract/cards/adobesign.php \
        /var/www/html/api/contract-vendor-search.php /var/www/html/app/js/vendor-picker.js /var/www/html/includes/pages/legal-contract/vendor-picker.php \
        /var/www/html/api/contract-people-search.php /var/www/html/app/js/people-picker.js /var/www/html/includes/pages/legal-contract/people-picker.php /var/www/html/includes/classes/ContractPeople.php \
        /var/www/html/includes/classes/ContractNextStep.php /var/www/html/includes/pages/legal-contract/next-step.php \
        /var/www/html/includes/classes/ContractFiledDates.php \
        /var/www/html/includes/classes/ContractNoticeService.php \
        /var/www/html/includes/classes/ContractVendorRisk.php /var/www/html/includes/classes/ContractSharePoint.php \
        /var/www/html/includes/classes/ContractSigningAuthority.php /var/www/html/includes/classes/ContractSignature/Authority.php \
        /var/www/html/includes/classes/Lockdown/SafePaths.php \
        /var/www/html/includes/classes/VendorCoiService.php /var/www/html/includes/classes/VendorCoi/Ai.php /var/www/html/includes/classes/VendorCoi/Requirements.php \
        /var/www/html/includes/classes/VendorAssessment/CompletionHooks.php /var/www/html/includes/pages/legal-contract/cards/insurance.php \
        /var/www/html/includes/classes/VendorCoi/Reminders.php /var/www/html/includes/classes/Email/LegalTemplates.php \
        /var/www/html/includes/pages/legal-clm-settings/coi-card.php /var/www/html/cron/coi-reminders.php \
        /var/www/html/includes/classes/ContractRenewalService.php /var/www/html/includes/classes/ContractRunbooks.php /var/www/html/includes/classes/PqcProbe.php \
        /var/www/html/includes/classes/ContractInsightsService.php \
        /var/www/html/legal-clm-dashboard.php \
        /var/www/html/contract-sla.php /var/www/html/legal-service-credits.php /var/www/html/legal-templates.php /var/www/html/contract-library.php /var/www/html/includes/pages/legal-templates/view.php /var/www/html/includes/pages/contract-library/view.php /var/www/html/includes/classes/ContractTemplates.php /var/www/html/includes/classes/ContractClauses.php /var/www/html/includes/classes/ContractApprovedText.php /var/www/html/includes/classes/ContractService/Library.php /var/www/html/cron/clm-sla.php /var/www/html/includes/classes/ContractFollowUp.php /var/www/html/includes/classes/ContractSla.php /var/www/html/includes/classes/ContractSlaMath.php \
        /var/www/html/includes/classes/ContractSla/Months.php /var/www/html/includes/classes/ContractSla/Money.php /var/www/html/includes/classes/ContractSla/View.php /var/www/html/includes/classes/ContractSla/Remind.php \
        /var/www/html/includes/pages/contract-sla/actions.php /var/www/html/includes/pages/contract-sla/view.php /var/www/html/includes/pages/contract-sla/rule.php /var/www/html/includes/pages/legal-contract/sla-actions.php \
        /var/www/html/includes/pages/legal-contract/cards/service-credits.php /var/www/html/includes/pages/legal-contract/cards/sla-form.php \
        /var/www/html/contract-terms.php /var/www/html/app/js/contract-terms.js /var/www/html/includes/pages/contract-terms/view.php /var/www/html/includes/classes/ContractTermSearch.php /var/www/html/includes/classes/ContractTerms/Portfolio.php /var/www/html/legal-obligations.php /var/www/html/contract-obligation.php /var/www/html/app/js/contract-obligations.js \
        /var/www/html/cron/clm-obligations.php /var/www/html/includes/classes/ContractObligations.php /var/www/html/includes/classes/ContractObligationClock.php \
        /var/www/html/includes/classes/ContractObligations/Items.php /var/www/html/includes/classes/ContractObligations/Work.php /var/www/html/includes/classes/ContractObligations/Remind.php \
        /var/www/html/includes/classes/ContractReviewService/Obligations.php /var/www/html/includes/pages/contract-obligation/actions.php /var/www/html/includes/pages/contract-obligation/view.php \
        /var/www/html/includes/pages/legal-contract/obligation-actions.php /var/www/html/includes/pages/legal-contract/cards/obligations.php /var/www/html/includes/pages/legal-contract/cards/obligation-form.php \
        /var/www/html/includes/pages/legal-clm-settings/holidays-card.php /var/www/html/includes/pages/vendor-onboarding/obligations-card.php \
        /var/www/html/my-clm-tasks.php /var/www/html/legal-contract-edit.php /var/www/html/legal-contract-view.php /var/www/html/api/contract-edit.php /var/www/html/contract-portal-edit.php /var/www/html/api/contract-portal-edit.php /var/www/html/app/js/contract-portal-edit.js /var/www/html/includes/classes/ContractPortalEdit.php /var/www/html/includes/classes/ContractPortalReply.php /var/www/html/includes/pages/legal-contract/cards/sign-check.php /var/www/html/includes/classes/ContractDocx/Shape.php /var/www/html/includes/classes/ContractDocx/Fields.php /var/www/html/includes/classes/ContractDocx/Printed.php /var/www/html/nda.php /var/www/html/nda-start.php /var/www/html/legal-nda.php /var/www/html/employee-nda.php /var/www/html/employee-nda-edit.php /var/www/html/employee-ndas.php /var/www/html/api/employee-nda-edit.php /var/www/html/includes/pages/employee-nda/style.php /var/www/html/includes/pages/employee-nda/view.php /var/www/html/includes/pages/employee-ndas/actions.php /var/www/html/includes/pages/employee-ndas/head.php /var/www/html/includes/pages/employee-ndas/list.php /var/www/html/includes/pages/employee-ndas/one.php /var/www/html/includes/pages/employee-ndas/templates.php /var/www/html/includes/classes/EmployeeNdas.php /var/www/html/includes/classes/EmployeeNdaAccess.php /var/www/html/includes/classes/EmployeeNdaTemplates.php /var/www/html/includes/classes/EmployeeNdaText.php /var/www/html/includes/classes/EmployeeNdaSigning.php /var/www/html/includes/classes/EmployeeNdaTalk.php /var/www/html/includes/classes/EmployeeNdaSignin.php /var/www/html/includes/pages/legal-nda/view.php /var/www/html/includes/pages/legal-nda/start.php /var/www/html/includes/classes/NdaRequests.php /var/www/html/includes/classes/NdaStart.php /var/www/html/includes/classes/NdaTemplates.php /var/www/html/includes/classes/NdaRouting.php /var/www/html/includes/classes/NdaDefaultText.php /var/www/html/includes/pages/legal-contract/cards/comment-share.php /var/www/html/api/contract-ai-progress.php /var/www/html/signatures-pending.php /var/www/html/includes/pages/signatures-pending/actions.php \
        /var/www/html/api/signature-pending-file.php /var/www/html/api/my-signature.php \
        /var/www/html/cron/clm-renewals.php \
        /usr/local/lib/fairtprm/clm_office.py \
        /var/www/html/includes/classes/TextDiff.php \
        /var/www/html/includes/classes/GripService.php \
        /var/www/html/includes/classes/HeroService.php \
        /var/www/html/includes/classes/ZscalerService.php \
        /var/www/html/includes/classes/Pagination.php \
        /var/www/html/includes/classes/SAMLHandler.php \
        /var/www/html/includes/classes/FaviconService.php \
        /var/www/html/includes/classes/ContinuousMonitor.php \
        /var/www/html/includes/classes/VirusScanService.php \
        /var/www/html/includes/classes/APIService.php \
        /var/www/html/includes/classes/OpenCtemClient.php \
        /var/www/html/includes/classes/OpenCtemEvidenceCollector.php \
        /var/www/html/includes/classes/OpenCtemEvidenceService.php \
        /var/www/html/includes/api-v2/grc.php \
        /var/www/html/includes/api-v2/grc-risks.php \
        /var/www/html/includes/api-v2/grc-control-tests.php \
        /var/www/html/includes/api-v2/shadow-saas.php \
        /var/www/html/includes/api-v2/vendor-score-history.php \
        /var/www/html/includes/api-v2/contracts.php \
        /var/www/html/includes/admin/open-ctem.php \
        /var/www/html/api/v2/router.php \
        /var/www/html/includes/partials/vendor-tasks-data.php \
        /var/www/html/includes/partials/shadow-saas-detail.php \
        /var/www/html/includes/partials/shadow-saas-helpers.php \
        /var/www/html/includes/partials/shadow-saas-notes-modal.php \
        /var/www/html/api/shadow-saas-notes.php \
        /var/www/html/vendor/onelogin/php-saml/src/Saml2/Response.php \
        /var/www/html/config/config.sample.php \
        /var/www/html/api/ai-job-status.php \
        /var/www/html/api/assessment-ai-apply.php \
        /var/www/html/api/assessment-download-pdf.php \
        /var/www/html/api/assessment-import-pdf.php \
        /var/www/html/api/assessment-download-xlsx.php \
        /var/www/html/api/assessment-import.php \
        /var/www/html/api/vendor-document-upload.php \
        /var/www/html/api/search-vendors.php \
        /var/www/html/api/grc-unified-assessment.php \
        /var/www/html/api/vendor-document-delete.php \
        /var/www/html/api/send-assessment-email.php \
        /var/www/html/api/generate-fair-ai-analysis.php \
        /var/www/html/api/ai-models.php \
        /var/www/html/api/generate-detailed-summary.php \
        /var/www/html/api/assessment-ai-autofill.php \
        /var/www/html/api/grc-generate-report.php \
        /var/www/html/api/generate-srs-summary.php \
        /var/www/html/api/contract-pricing-ai-extract.php \
        /var/www/html/api/procurement-update-save.php \
        /var/www/html/api/procurement-notes-list.php \
        /var/www/html/api/procurement-note-manage.php \
        /var/www/html/cron/ai-queue.php \
        /var/www/html/cron/assessment-reminders.php \
        /var/www/html/cron/breach-monitor.php \
        /var/www/html/cron/breach-scan-queue.php \
        /var/www/html/cron/grip-discovery.php \
        /var/www/html/cron/grip-sync.php \
        /var/www/html/cron/osint-company.php \
        /var/www/html/cron/osint-vendors.php \
        /var/www/html/cron/sync-crontab.php \
        /var/www/html/cron/shadow-saas-sync.php \
        /var/www/html/cron/grc-task-digest.php \
        /var/www/html/cron/procurement-digest.php \
        /var/www/html/cron/onboarding-scheduled-actions.php \
        /var/www/html/cron/annual-review-reminders.php \
        /var/www/html/app/grip-reference/grip-openapi.json \
        /var/www/html/app/grip-reference/grip-openapi.yaml \
        /var/www/html/app/grip-reference/grip-postman-collection.json \
        /var/www/html/app/hero-reference/hero-openapi.yaml \
        /var/www/html/app/docs/.htaccess \
        /var/www/html/app/docs/dashboard.png \
        /var/www/html/api/doc-picture.php \
        /var/www/html/errors/403.html \
        /var/www/html/errors/404.html \
        /var/www/html/app/docs/profile-language-card.png \
        /var/www/html/app/docs/procurement-cyber-status.png \
        /var/www/html/app/docs/grip-card.png \
        /var/www/html/app/docs/zscaler-card.png \
        /var/www/html/app/docs/vendor-info-card.png \
        /var/www/html/app/docs/procurement-cyber-status-updates.png \
        /var/www/html/app/docs/grc-fairscore.png \
        /var/www/html/app/docs/grc-gaps.png \
        /var/www/html/app/docs/grc-frameworks.png \
        /var/www/html/app/docs/grc-assessment.png \
        /var/www/html/app/docs/grc-assessment-questions.png \
        /var/www/html/app/icons/announcement-03.svg \
        /var/www/html/app/flags/us.svg \
        /var/www/html/app/fonts/roboto/roboto.css \
        /var/www/html/app/fonts/roboto/roboto-latin.woff2 \
        /var/www/html/app/fonts/dancing-script/DancingScript.ttf \
        /var/www/html/app/fonts/dancing-script/OFL.txt \
        /var/www/html/fair-analysis.php \
        /var/www/html/breach-alerts.php \
        /var/www/html/api-breach-scan-status.php \
        /var/www/html/cyber-todo.php \
        /var/www/html/fourth-party-risk.php \
        /var/www/html/grc-assessment.php \
        /var/www/html/grc-assessment-report.php \
        /var/www/html/grc-audit-report.php \
        /var/www/html/grc-audits.php \
        /var/www/html/grc-controls.php \
        /var/www/html/grc-crosswalk.php \
        /var/www/html/grc-dashboard.php \
        /var/www/html/grc-evidence.php \
        /var/www/html/grc-fairscore.php \
        /var/www/html/grc-framework-report.php \
        /var/www/html/grc-frameworks.php \
        /var/www/html/grc-gaps.php \
        /var/www/html/grc-monitors.php \
        /var/www/html/grc-policies.php \
        /var/www/html/grc-risks.php \
        /var/www/html/grc-tasks.php \
        /var/www/html/admin.php \
        /var/www/html/index.php \
        /var/www/html/login.php \
        /var/www/html/procurement-contracts.php \
        /var/www/html/procurement-cyber-status.php \
        /var/www/html/shadow-saas.php \
        /var/www/html/shadow-saas-new.php \
        /var/www/html/shadow-saas-posture.php \
        /var/www/html/shadow-saas-itdr.php \
        /var/www/html/shadow-saas-ai-apps.php \
        /var/www/html/shadow-saas-ai-agents.php \
        /var/www/html/shadow-saas-ai-dashboard.php \
        /var/www/html/shadow-saas-compliance.php \
        /var/www/html/shadow-saas-requests.php \
        /var/www/html/shadow-saas-request.php \
        /var/www/html/includes/classes/ShadowSaasRequestService.php \
        /var/www/html/includes/partials/shadow-saas-tabs.php \
        /var/www/html/grip-saas-users.php \
        /var/www/html/vendor-assessment.php \
        /var/www/html/vendor-assessments.php \
        /var/www/html/vendor-assessment-view.php \
        /var/www/html/vendor-detailed-summary.php \
        /var/www/html/vendor-domains.php \
        /var/www/html/vendor-onboarding-list.php \
        /var/www/html/vendor-onboarding.php \
        /var/www/html/vendor-srs-list.php \
        /var/www/html/vendor-srs-compliance-report.php \
        /var/www/html/view-result.php \
        /var/www/html/admin-users-import.php \
        /var/www/html/api-rescore-status.php \
        /var/www/html/embed-auth.php \
        /var/www/html/includes/admin/embed-tokens.php \
        /var/www/html/documentation.php \
        /var/www/html/lang/en/documentation.php \
        /var/www/html/lang/es/documentation.php \
        /var/www/html/lang/fr/documentation.php \
        /var/www/html/lang/hi/documentation.php \
        /var/www/html/lang/it/documentation.php \
        /var/www/html/lang/pt/documentation.php \
        /var/www/html/lang/uk/documentation.php \
        /var/www/html/lang/zh-Hans/documentation.php \
        /var/www/html/reference-doc.php \
        /var/www/html/download-pdf.php \
        /var/www/html/error.php \
        /var/www/html/fair_dashboard.php \
        /var/www/html/fair-scenarios.php \
        /var/www/html/fair_import-analysis.php \
        /var/www/html/fair_results.php \
        /var/www/html/logout.php \
        /var/www/html/reports.php \
        /var/www/html/vendor-annual-review-history.php \
        /var/www/html/vendor-annual-review.php \
        /var/www/html/vendor-annual-reviews-list.php \
        /var/www/html/vendor-onboarding-export.php \
        /var/www/html/vendor-onboarding-import.php \
        /var/www/html/vendor-srs-details.php /var/www/html/includes/pages/vendor-srs-details/actions.php \
        /var/www/html/includes/pages/vendor-srs-details/data.php /var/www/html/includes/pages/vendor-srs-details/view/findings/signals.php \
        /var/www/html/includes/classes/ShodanClient/Config.php /var/www/html/includes/classes/VendorAssessmentService/Roles.php \
        /var/www/html/includes/classes/GripService/Core.php /var/www/html/includes/classes/EmailService/Transport.php \
        /var/www/html/includes/classes/Email/VendorTemplates.php /var/www/html/includes/classes/ShodanService/Config.php \
        /var/www/html/includes/classes/LockdownService/Config.php /var/www/html/includes/classes/ContractService/Access.php \
        /var/www/html/includes/classes/ContractDocx/Analyze.php /var/www/html/includes/classes/ContractReviewService/Run.php \
        /var/www/html/includes/classes/AIPlatformService/Config.php /var/www/html/includes/classes/BreachAlertService/Alerts.php \
        /var/www/html/includes/admin/email/data.php /var/www/html/includes/admin/version/helpers.php \
        /var/www/html/includes/pages/index/data.php /var/www/html/includes/pages/profile/actions.php \
        /var/www/html/includes/pages/vendor-assessments/actions.php /var/www/html/includes/pages/grc-controls/actions.php \
        /var/www/html/includes/FairCalculator/Model.php /var/www/html/includes/classes/SRSService/Scoring.php \
        /var/www/html/includes/classes/CyberTodoService/Sources.php /var/www/html/includes/classes/VendorPrivacyService/Review.php \
        /var/www/html/includes/admin/users/actions.php /var/www/html/includes/admin/lockdown/actions.php \
        /var/www/html/includes/classes/AssessmentPdfBuilder/Inputs.php /var/www/html/includes/partials/assessment-pdf-helpers.php \
        /var/www/html/includes/reports/grc-cyber-report/chart.php /var/www/html/includes/partials/grc-report-helpers.php \
        /var/www/html/includes/classes/UnifiedAssessmentService/Scoring.php /var/www/html/includes/classes/GRCService/Catalog.php \
        /var/www/html/includes/classes/ContractSeal/Signature.php /var/www/html/includes/classes/APIService/SwaggerPaths.php \
        /var/www/html/includes/classes/BreachEvidenceValidator/Fetch.php /var/www/html/includes/classes/BackupService/Updates.php /var/www/html/includes/classes/BackupService/ReEncrypt.php \
        /var/www/html/includes/classes/ContractRenewalService/Job.php /var/www/html/includes/classes/ShadowSaasRequestService/Respond.php \
        /var/www/html/includes/classes/ACL/Membership.php /var/www/html/includes/classes/Auth/Session.php /var/www/html/includes/classes/SAMLHandler/Login.php \
        /var/www/html/includes/classes/AssessmentXlsxWriter.php /var/www/html/includes/partials/assessment-import-helpers.php \
        /var/www/html/includes/init/access.php /var/www/html/includes/init/core.php /var/www/html/includes/init/risk.php /var/www/html/includes/init/ui.php \
        /var/www/html/includes/sidebar/setup.php /var/www/html/includes/sidebar/tprm.php /var/www/html/includes/sidebar/script.php \
        /var/www/html/includes/classes/SCIMHandler/Users.php /var/www/html/includes/partials/ai-queue-postprocess.php \
        /var/www/html/saml/acs.php \
        /var/www/html/includes/pages/vendor-onboarding-list/contract-case.php \
        /var/www/html/includes/classes/ContractNoticeLetter.php /var/www/html/includes/pages/legal-contract/cards/notice-letters.php \
        /var/www/html/includes/pages/legal-contract/letter-actions.php \
        /var/www/html/includes/classes/SrsRatingClient.php /var/www/html/includes/classes/SrsRatingProviders.php \
        /var/www/html/includes/classes/BitsightClient.php /var/www/html/includes/classes/SecurityScorecardClient.php \
        /var/www/html/includes/classes/BlackKiteClient.php /var/www/html/includes/admin/srs/actions-providers.php \
        /var/www/html/includes/admin/srs/view/rating-provider.php \
        /var/www/html/includes/admin/home.php \
        /var/www/html/app/vendor/open-docx-editor/open-docx-editor.js /var/www/html/app/vendor/open-docx-editor/open-docx-editor.css \
        /var/www/html/app/vendor/jodit/jodit.min.js /var/www/html/app/vendor/jodit/jodit.min.css \
        /var/www/html/includes/admin/version/docker/upgrade-guide.php \
        /var/www/html/includes/classes/ContractApprovalService.php /var/www/html/includes/pages/legal-contract/cards/approvals.php \
        /var/www/html/includes/pages/contact-fields/vat.php /var/www/html/includes/pages/admin/styles.php \
        /var/www/html/includes/pages/vendor-tasks-view/script.php /var/www/html/includes/partials/vendor-tasks-view.php \
        /var/www/html/includes/partials/generate-detailed-summary-prompt.php /var/www/html/includes/partials/enrich-fair-vendor-assessments.php \
        /var/www/html/vendor-srs-export.php \
        /var/www/html/vendor-srs-import.php \
        /var/www/html/includes/i18n/en.php \
        /var/www/html/includes/contact-fields.php \
        /var/www/html/app/js/phone-input.js \
        /var/www/html/app/js/contract-sign.js \
        /var/www/html/app/js/domain-input.js /var/www/html/app/js/contract-sign-designer.js /var/www/html/app/js/signatures-pending.js /var/www/html/app/js/contract-import.js /var/www/html/app/js/contract-edit.js /var/www/html/app/js/contract-ai-run.js /var/www/html/app/js/contract-clause-batch.js /var/www/html/app/js/contract-tabs.js /var/www/html/app/js/contract-view.js /var/www/html/app/js/clm-dashboard.js /var/www/html/app/js/theme-mode.js /var/www/html/app/js/command-palette.js /var/www/html/app/js/event-handlers.js /var/www/html/includes/classes/SignInRules.php /var/www/html/includes/classes/ScoreGrade.php /var/www/html/includes/classes/CertificateReminders.php /var/www/html/includes/classes/AssessmentNotice.php /var/www/html/includes/classes/DashboardData.php /var/www/html/cron/certificate-reminders.php \
        /var/www/html/app/css/dark/base.css /var/www/html/app/css/dark/page-contract-terms.css /var/www/html/app/css/dark/page-legal-obligations.css /var/www/html/app/css/dark/bootstrap.css \
        /var/www/html/app/js/vat-input.js /var/www/html/app/js/vendor-search.js /var/www/html/app/js/table-sort.js \
        /var/www/html/api/vat-validate.php \
        /var/www/html/api/template-question-save.php \
        /var/www/html/sql_updates/v3.1.0.sql \
        /usr/local/bin/entrypoint.sh \
        /usr/local/sbin/fairtprm-root-write /usr/local/share/fairtprm/root-write /usr/local/sbin/fairtprm-audit-sink \
        /etc/mysql/mariadb.conf.d/99-fairtprm-tuning.cnf \
        /etc/apache2/conf-enabled/zz-fairtprm-timeout.conf \
        /etc/apache2/conf-enabled/zz-fairtprm-reference-deny.conf \
        /etc/modsecurity/grc-assessment-rules.conf \
        /etc/cron.d/open-tprm \
        /var/www/html/VERSION \
        /var/www/html/includes/build-info.php \
        /var/www/html/LICENSE.md \
    ; do \
        if [ ! -f "$f" ]; then echo "MANIFEST FAIL: missing $f"; exit 1; fi; \
    done; \
    stray="$(ls /var/www/html/sql_updates/*.sql 2>/dev/null | grep -v '/v3.1.0.sql$' || true)"; \
    if [ -n "$stray" ]; then echo "CLEAN FAIL: stray schema files remain:"; echo "$stray"; exit 1; fi; \
    echo "Manifest verification passed; sql_updates contains only v3.1.0.sql"; \
    \
    # The server must resolve the data directory to the volume path, and the
    # package's own default directory must not exist to be used by mistake.
    rm -rf /var/lib/mariadb; \
    dd="$(my_print_defaults --mysqld | sed -n 's/^--datadir=//p' | tail -n 1)"; \
    [ "${dd%/}" = /var/lib/mysql ] || { echo "DATADIR FAIL: MariaDB resolves datadir to '${dd}'"; exit 1; }; \
    test ! -e /usr/local/bin/composer; \
    test ! -e /usr/bin/pebble; \
    test ! -e /tmp/build; \
    apache2ctl -t

EXPOSE 8080
VOLUME ["/persistent", "/var/lib/mysql"]
# The image reports its own health, so a plain "docker run" (no compose file) and
# orchestrators see it too. The compose file carries the same check.
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -fsS -o /dev/null http://localhost:8080/login.php || exit 1
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
