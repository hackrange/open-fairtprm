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

        // The one contents list is the on-page nav (#sidebarToc): same sections, same order, same language.
        var nav = document.getElementById('sidebarToc');
        var structure = [];
        if (nav) nav.querySelectorAll('h4, a[href^="#"]').forEach(function(el) {
            if (el.tagName === 'H4') {
                structure.push({ heading: (structure.length + 1) + '. ' + el.textContent.trim(), entries: [] });
            } else if (structure.length) {
                var g = structure[structure.length - 1];
                g.entries.push({ label: structure.length + '.' + (g.entries.length + 1) + ' ' + el.textContent.trim(),
                                 id: el.getAttribute('href').substring(1) });
            }
        });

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
                [['toc-label', entry.label], ['toc-leader', ''], ['toc-page', pageNum]].forEach(function(p) {
                    var s = document.createElement('span');
                    s.className = p[0];
                    s.textContent = p[1];
                    row.appendChild(s);
                });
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
