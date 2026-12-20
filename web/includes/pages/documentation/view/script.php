<?php /*
   documentation.php: Page script: table of contents, search, FAQ filter, print to PDF and the active section.
   Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo $nonce; ?>">
(function() {
    // Build TOC on load so links are always clickable
    buildPrintTOC();

    document.getElementById('printBtn').addEventListener('click', function() {
        // Clear any active search so hidden sections appear in the PDF
        var ds = document.getElementById('docSearch');
        if (ds && ds.value) {
            ds.value = '';
            ds.dispatchEvent(new Event('input'));
        }
        // Recalculate page numbers right before printing
        buildPrintTOC();
        setTimeout(function() { window.print(); }, 150);
    });

    function buildPrintTOC() {
        // Approximate page height in px for A4 at 96dpi with 2cm+2.8cm margins
        var PAGE_H = 1123 - 182; // ~941px usable
        var FRONT_PAGES = 3; // cover + intro + toc itself

        var tocBody = document.getElementById('tocBody');
        if (!tocBody) return;
        tocBody.innerHTML = '';

        // Define TOC structure: section groups with entries pointing to element IDs
        var structure = [
            { heading: '1. Getting Started', entries: [
                { label: '1.1 Platform Overview', id: 'overview' },
                { label: '1.2 Navigating the Sidebar', id: 'navigation' },
                { label: '1.3 User Roles & Permissions', id: 'roles' },
                { label: '1.4 Your First Login', id: 'first-login' },
                { label: '1.5 What’s New in Version 2.6.2', id: 'whats-new' },
                { label: '1.6 Changing Your Language', id: 'language' },
                { label: '1.7 Phone & VAT Question Types', id: 'question-types' }
            ]},
            { heading: '2. GRC Module — Quick Start', entries: [
                { label: '2.1 What is GRC?', id: 'grc-overview' },
                { label: '2.2 Getting Started with GRC', id: 'grc-getting-started' },
                { label: '2.3 Step 1: Create Your First Assessment', id: 'grc-step1' },
                { label: '2.4 Step 2: Answer Assessment Questions', id: 'grc-step2' },
                { label: '2.5 Step 3: Upload Evidence', id: 'grc-step3' },
                { label: '2.6 Step 4: View Your Compliance Scores', id: 'grc-step4' },
                { label: '2.7 Step 5: Generate a Compliance Report', id: 'grc-step5' }
            ]},
            { heading: '3. GRC Module — Features', entries: [
                { label: '3.1 CSF Maturity Score Dashboard', id: 'grc-fairscore' },
                { label: '3.2 Gap Analysis', id: 'grc-gaps' },
                { label: '3.3 Frameworks Page', id: 'grc-frameworks' },
                { label: '3.4 Internal Controls', id: 'grc-controls' },
                { label: '3.5 Framework Crosswalk', id: 'grc-crosswalk' },
                { label: '3.6 Evidence Library', id: 'grc-evidence' },
                { label: '3.7 Policy Management', id: 'grc-policies' },
                { label: '3.8 Audits & Findings', id: 'grc-audits' },
                { label: '3.9 Risk Register', id: 'grc-risks' },
                { label: '3.10 Continuous Monitors', id: 'grc-monitors' },
                { label: '3.11 Task Inbox', id: 'grc-tasks' },
                { label: '3.12 GRC Dashboard', id: 'grc-dashboard' }
            ]},
            { heading: '4. TPRM Module', entries: [
                { label: '4.1 What is TPRM?', id: 'tprm-overview' },
                { label: '4.2 Adding a New Vendor', id: 'tprm-add-vendor' },
                { label: '4.3 Vendor Lifecycle', id: 'tprm-lifecycle' },
                { label: '4.4 Assessment Respondent', id: 'assessment-respondent' },
                { label: '4.5 Send Assessment to Stakeholder', id: 'assessment-stakeholder-copy' },
                { label: '4.6 Vendor Assessments', id: 'tprm-assessments' },
                { label: '4.7 Assessment Forms & AI Auto-Fill', id: 'assessment-forms' },
                { label: '4.8 Vendor Action Plan', id: 'tprm-action-plan' },
                { label: '4.9 Alternate Stakeholders', id: 'alternate-stakeholders' },
                { label: '4.10 Security Risk Scorecard', id: 'tprm-srs' },
                { label: '4.11 FAIR Analysis', id: 'tprm-fair' },
                { label: '4.12 4th Party Risk', id: 'tprm-fourth-party' },
                { label: '4.13 Shadow SaaS Requests', id: 'shadow-saas-requests' },
                { label: '4.14 Shadow SaaS Privacy Alerts', id: 'shadow-saas-privacy-alerts' },
                { label: '4.15 Shadow SaaS Discovery', id: 'tprm-shadow-saas' }
            ]},
            { heading: '5. Onboarding & Procurement (New in 2.6.2)', entries: [
                { label: '5.1 Vendor Onboarding & Procurement Onboarding', id: 'onboarding-workflow' },
                { label: '5.2 Custom Onboarding Fields & Data', id: 'custom-onboarding' },
                { label: '5.3 AI Review for Vendors', id: 'ai-review' },
                { label: '5.4 Procurement Cyber Status', id: 'procurement-cyber-status' },
                { label: '5.5 Grip Shadow SaaS Integration', id: 'shadow-saas-grip' },
                { label: '5.6 Posture Management Role (Grip)', id: 'posture-management-role' },
                { label: '5.7 Hero Shadow SaaS Integration', id: 'shadow-saas-hero' },
                { label: '5.8 Zscaler Blocking Integration', id: 'zscaler' },
                { label: '5.9 Breach / Cyber Alerts', id: 'breach-alerts' }
            ]},
            { heading: '6. Admin Portal', entries: [
                { label: '6.1 Dashboard Modules', id: 'dashboard-modules' },
                { label: '6.2 General Settings', id: 'admin-general' },
                { label: '6.3 Branding & Theme', id: 'admin-branding' },
                { label: '6.4 Super-Admin Tier', id: 'admin-super-admin' },
                { label: '6.5 User Management', id: 'admin-users' },
                { label: '6.6 ACL Groups & Access Control', id: 'admin-acl-groups' },
                { label: '6.7 Assessment Template Builder', id: 'admin-templates' },
                { label: '6.8 Risk Scoring & Maturity', id: 'admin-risk-scoring' },
                { label: '6.9 Workflow Rules', id: 'workflow-rules' },
                { label: '6.10 AI Usage & Costs', id: 'admin-ai-costs' },
                { label: '6.11 Email Configuration', id: 'admin-email' },
                { label: '6.12 SAML / SSO', id: 'admin-saml' },
                { label: '6.13 AI Integration', id: 'admin-ai' },
                { label: '6.14 Large Database Backups', id: 'admin-backup' },
                { label: '6.15 Updating the Platform', id: 'admin-updates' }
            ]},
            { heading: '7. Help & Reference', entries: [
                { label: '7.1 Frequently Asked Questions', id: 'faq' },
                { label: '7.2 Troubleshooting', id: 'troubleshooting' },
                { label: '7.3 Glossary', id: 'glossary' }
            ]}
        ];

        structure.forEach(function(group) {
            var groupDiv = document.createElement('div');
            groupDiv.className = 'toc-section-group';

            var headingDiv = document.createElement('div');
            headingDiv.className = 'toc-section-heading';
            headingDiv.textContent = group.heading;
            groupDiv.appendChild(headingDiv);

            group.entries.forEach(function(entry) {
                var el = document.getElementById(entry.id);
                var pageNum = '—';
                if (el) {
                    var yPos = el.getBoundingClientRect().top + window.scrollY;
                    pageNum = Math.floor(yPos / PAGE_H) + FRONT_PAGES + 1;
                }

                var row = document.createElement('a');
                row.className = 'toc-entry';
                row.href = '#' + entry.id;
                row.innerHTML =
                    '<span class="toc-label">' + entry.label + '</span>' +
                    '<span class="toc-leader"></span>' +
                    '<span class="toc-page">' + pageNum + '</span>';
                groupDiv.appendChild(row);
            });

            tocBody.appendChild(groupDiv);
        });
    }

    // === Floating TOC + scroll-spy ===
    var sidebarToc = document.getElementById('sidebarToc');
    if (sidebarToc) {
        var tocLinks = sidebarToc.querySelectorAll('a[href^="#"]');
        var sectionIds = [];
        tocLinks.forEach(function(link) {
            var id = link.getAttribute('href').substring(1);
            if (id) sectionIds.push(id);
        });

        var mainContent = document.querySelector('.main-content');

        // Reliable in-page scroll. The doc has lazy-loaded figure images; when we
        // jump toward a section, images ABOVE the target load and grow the page,
        // which would otherwise leave the viewport parked at a now-stale offset
        // (e.g. clicking "FAQ" landed on Zscaler). We re-align to the element's live
        // position until the layout stops moving. scrollIntoView honours the
        // .doc-section scroll-margin-top and works whatever ancestor is the scroller.
        function scrollToTarget(id) {
            var el = document.getElementById(id);
            if (!el) return;
            var ticks = 0, stable = 0, last = null;
            function align() { el.scrollIntoView({ block: 'start' }); }
            align();
            var timer = setInterval(function () {
                var top = Math.round(el.getBoundingClientRect().top);
                if (last !== null && Math.abs(top - last) < 2) {
                    stable++;
                } else {
                    stable = 0;
                    align();
                }
                last = top;
                if (stable >= 3 || ++ticks > 30) clearInterval(timer);
            }, 80);
        }

        // Delegate clicks for in-page anchors in the TOC and the doc body (What's New
        // table, cross-links, glossary). Scoped so the global app nav is untouched.
        document.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
            if (!a) return;
            if (!a.closest('#sidebarToc') && !a.closest('.doc-body')) return;
            var href = a.getAttribute('href');
            if (!href || href === '#') return;
            var el = document.getElementById(href.substring(1));
            if (!el) return;
            e.preventDefault();
            scrollToTarget(href.substring(1));
            setTimeout(function () { history.replaceState(null, '', href); }, 120);
        });

        // Honour a #hash in the URL on load (same reflow-safe alignment).
        if (location.hash && location.hash.length > 1) {
            var hid = location.hash.substring(1);
            if (document.getElementById(hid)) {
                window.addEventListener('load', function () { scrollToTarget(hid); });
            }
        }

        // Scroll-spy: highlight active section. The window is the scroll container
        // (the .main-content column is as tall as its content), so listen on window.
        function updateActiveToc() {
            var offset = 120;
            var activeId = null;

            for (var i = sectionIds.length - 1; i >= 0; i--) {
                var el = document.getElementById(sectionIds[i]);
                if (el) {
                    if (el.getBoundingClientRect().top <= offset) {
                        activeId = sectionIds[i];
                        break;
                    }
                }
            }

            tocLinks.forEach(function(link) {
                var linkId = link.getAttribute('href').substring(1);
                if (linkId === activeId) {
                    link.classList.add('active-toc');
                } else {
                    link.classList.remove('active-toc');
                }
            });

            // Keep active link visible in TOC sidebar
            if (activeId) {
                var activeLink = sidebarToc.querySelector('a.active-toc');
                if (activeLink) {
                    var tocRect = sidebarToc.getBoundingClientRect();
                    var linkRect = activeLink.getBoundingClientRect();
                    if (linkRect.top < tocRect.top || linkRect.bottom > tocRect.bottom) {
                        activeLink.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                    }
                }
            }
        }

        window.addEventListener('scroll', updateActiveToc, { passive: true });
        if (mainContent) {
            mainContent.addEventListener('scroll', updateActiveToc, { passive: true });
        }
        updateActiveToc();
    }

    // === Full-doc search ===
    var docSearch = document.getElementById('docSearch');
    var docSearchClear = document.getElementById('docSearchClear');
    var docSearchStatus = document.getElementById('docSearchStatus');
    var docNoResults = document.getElementById('docNoResults');

    if (docSearch) {
        var allSections = Array.prototype.slice.call(document.querySelectorAll('.doc-section'));
        var origHtml = allSections.map(function(s) { return s.innerHTML; });
        var sidebarInput = null;

        // Inject a compact search mirror into the floating sidebar TOC
        var sidebarToc = document.querySelector('.doc-sidebar-toc');
        if (sidebarToc) {
            var sidebarSearchDiv = document.createElement('div');
            sidebarSearchDiv.className = 'doc-sidebar-search';
            sidebarSearchDiv.innerHTML =
                '<div class="doc-sidebar-search-wrap">' +
                '<span class="doc-sidebar-search-icon">&#128269;</span>' +
                '<input type="search" placeholder="Search docs..." autocomplete="off" spellcheck="false">' +
                '</div>';
            sidebarToc.insertBefore(sidebarSearchDiv, sidebarToc.firstChild);
            sidebarInput = sidebarSearchDiv.querySelector('input');
        }

        function escapeRe(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        // Strip common English suffixes to get a matching root (simple stemmer)
        function stem(word) {
            if (word.length <= 3) return word;
            var w = word;
            var sfx = ['ation','ition','ings','ment','ness','able','ible','ity',
                       'ing','tion','ers','ies','ous','al','ed','es','er','s'];
            for (var i = 0; i < sfx.length; i++) {
                var s = sfx[i];
                if (w.length - s.length >= 3 && w.slice(-s.length) === s) {
                    w = w.slice(0, -s.length); break;
                }
            }
            if (w.length > 4 && w.slice(-1) === 'e') w = w.slice(0, -1);
            return w;
        }

        // Highlight by stemmed root (matches morphological variants)
        function highlightText(html, words) {
            return words.reduce(function(h, word) {
                var root = escapeRe(stem(word));
                var pat = new RegExp('(' + root + '[a-zA-Z]*)', 'gi');
                return h.replace(/(<[^>]+>)|([^<]+)/g, function(m, tag, text) {
                    if (tag) return tag;
                    return text.replace(pat, '<mark>$1</mark>');
                });
            }, html);
        }

        // All words must match (using stem for each word)
        function matchesAllWords(text, words) {
            var lower = text.toLowerCase();
            return words.every(function(w) { return lower.indexOf(stem(w)) !== -1; });
        }

        function setSearchValue(val) {
            docSearch.value = val;
            if (sidebarInput) sidebarInput.value = val;
        }

        function runDocSearch() {
            var q = docSearch.value.trim();
            var words = q.toLowerCase().split(/\s+/).filter(Boolean);
            var shown = 0;

            allSections.forEach(function(s, i) {
                s.innerHTML = origHtml[i];
                if (!words.length) { s.style.display = ''; return; }
                if (matchesAllWords(s.textContent, words)) {
                    s.innerHTML = highlightText(origHtml[i], words);
                    s.style.display = '';
                    shown++;
                } else {
                    s.style.display = 'none';
                }
            });

            if (docSearchClear) docSearchClear.style.display = q ? 'block' : 'none';

            if (!docSearchStatus || !docNoResults) return;
            if (!words.length) {
                docSearchStatus.textContent = '';
                docNoResults.style.display = 'none';
            } else if (shown === 0) {
                docSearchStatus.textContent = '';
                docNoResults.style.display = 'block';
            } else {
                docNoResults.style.display = 'none';
                docSearchStatus.innerHTML = shown + ' section' + (shown === 1 ? '' : 's') +
                    ' match <mark>' + q.replace(/</g, '&lt;') + '</mark>';
            }
        }

        // Live filter as you type, plus Enter to trigger explicitly
        docSearch.addEventListener('input', runDocSearch);
        docSearch.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); runDocSearch(); }
            if (e.key === 'Escape') { setSearchValue(''); runDocSearch(); }
        });
        // Handle native search-field clear (browser X button on type=search)
        docSearch.addEventListener('search', runDocSearch);

        if (docSearchClear) {
            docSearchClear.addEventListener('click', function() {
                setSearchValue('');
                runDocSearch();
                docSearch.focus();
            });
        }

        // Mirror input from sidebar search → main search
        if (sidebarInput) {
            sidebarInput.addEventListener('input', function() {
                docSearch.value = this.value;
                runDocSearch();
            });
            sidebarInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); runDocSearch(); }
                if (e.key === 'Escape') { setSearchValue(''); runDocSearch(); }
            });
            sidebarInput.addEventListener('search', function() {
                docSearch.value = this.value;
                runDocSearch();
            });
        }
    }

    // === FAQ live search ===
    var faqSearch = document.getElementById('faqSearch');
    if (faqSearch) {
        var faqItems = Array.prototype.slice.call(document.querySelectorAll('#faqList .faq-item'));
        var faqCount = document.getElementById('faqCount');
        var faqNoResults = document.getElementById('faqNoResults');
        var totalFaq = faqItems.length;

        function updateFaqCount(shown) {
            if (!faqCount) return;
            if (!faqSearch.value.trim()) {
                faqCount.textContent = totalFaq + ' questions. Start typing to filter.';
            } else {
                faqCount.textContent = shown + ' of ' + totalFaq + ' question' + (totalFaq === 1 ? '' : 's') + ' match “' + faqSearch.value.trim() + '”.';
            }
        }

        function filterFaq() {
            var q = faqSearch.value.trim().toLowerCase();
            var shown = 0;
            faqItems.forEach(function(item) {
                var text = (item.textContent || '').toLowerCase();
                var match = q === '' || text.indexOf(q) !== -1;
                item.style.display = match ? '' : 'none';
                if (match) shown++;
                // Auto-open matches when searching, collapse when cleared
                if (q !== '' && match) { item.setAttribute('open', ''); }
                else if (q === '') { item.removeAttribute('open'); }
            });
            if (faqNoResults) faqNoResults.style.display = (shown === 0 && q !== '') ? 'block' : 'none';
            updateFaqCount(shown);
        }

        faqSearch.addEventListener('input', filterFaq);
        updateFaqCount(totalFaq);
    }
})();
</script>
