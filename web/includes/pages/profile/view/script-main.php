<?php /*
   profile.php: Page script: theme color and width inputs, password visibility and hints, dashboard module cards.
   Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Sync color picker with text field for theme colors
        document.getElementById('theme_header_color').addEventListener('input', function() {
            document.getElementById('theme_header_color_text').value = this.value.toUpperCase();
        });
        document.getElementById('theme_footer_color').addEventListener('input', function() {
            document.getElementById('theme_footer_color_text').value = this.value.toUpperCase();
        });
        document.getElementById('theme_button_color').addEventListener('input', function() {
            document.getElementById('theme_button_color_text').value = this.value.toUpperCase();
        });
        document.getElementById('theme_nav_fill_color').addEventListener('input', function() {
            document.getElementById('theme_nav_fill_color_text').value = this.value.toUpperCase();
        });
        document.getElementById('theme_nav_font_color').addEventListener('input', function() {
            document.getElementById('theme_nav_font_color_text').value = this.value.toUpperCase();
        });

        // Sync range slider with number input for nav width
        document.getElementById('theme_nav_width_range').addEventListener('input', function() {
            document.getElementById('theme_nav_width').value = this.value;
        });
        document.getElementById('theme_nav_width').addEventListener('input', function() {
            var val = parseInt(this.value) || 220;
            val = Math.max(150, Math.min(400, val));
            document.getElementById('theme_nav_width_range').value = val;
        });

        // Password visibility toggle
        document.querySelectorAll('.password-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var input = document.getElementById(this.getAttribute('data-target'));
                var open = this.querySelector('.eye-open');
                var closed = this.querySelector('.eye-closed');
                if (input.type === 'password') {
                    input.type = 'text';
                    open.style.display = 'none';
                    closed.style.display = '';
                    this.title = 'Hide password';
                } else {
                    input.type = 'password';
                    open.style.display = '';
                    closed.style.display = 'none';
                    this.title = 'Show password';
                }
            });
        });

        // Live password complexity hints
        var minLength = <?php echo (int)$pwReqs['min_length']; ?>;
        var newPw = document.getElementById('new_password');
        if (newPw) {
            function checkPasswordHints() {
                var pw = newPw.value;
                var rules = {
                    length:    pw.length >= minLength,
                    uppercase: /[A-Z]/.test(pw),
                    lowercase: /[a-z]/.test(pw),
                    number:    /[0-9]/.test(pw),
                    special:   /[^A-Za-z0-9]/.test(pw)
                };
                document.querySelectorAll('#password-hints .hint').forEach(function(el) {
                    var rule = el.getAttribute('data-rule');
                    if (rules.hasOwnProperty(rule)) {
                        el.classList.toggle('pass', rules[rule]);
                        el.classList.toggle('fail', !rules[rule]);
                    }
                });
            }
            newPw.addEventListener('input', checkPasswordHints);
            newPw.addEventListener('focus', checkPasswordHints);
        }

        // Dashboard module toggle cards
        (function() {
            var MAX = <?php echo (int)DASHBOARD_MODULE_MAX; ?>;
            var checkSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
            var sel = document.getElementById('module-selector');
            if (!sel) return;
            var countEl = document.getElementById('mod-selected');
            var labels = sel.querySelectorAll('.mod-pick');

            function updateCount() {
                var n = sel.querySelectorAll('input[type=checkbox]:checked').length;
                if (countEl) countEl.textContent = n;
            }

            labels.forEach(function(lbl) {
                lbl.addEventListener('click', function(e) {
                    e.preventDefault();
                    var cb = lbl.querySelector('input[type=checkbox]');
                    var chk = lbl.querySelector('.mod-check');
                    if (cb.checked) {
                        cb.checked = false;
                        lbl.style.borderColor = '#e5e7eb';
                        lbl.style.background = '#fff';
                        chk.style.borderColor = '#d1d5db';
                        chk.style.background = '#fff';
                        chk.innerHTML = '';
                    } else {
                        var current = sel.querySelectorAll('input[type=checkbox]:checked').length;
                        if (current >= MAX) return;
                        cb.checked = true;
                        lbl.style.borderColor = 'var(--theme-button-color, #35a0a3)';
                        lbl.style.background = 'rgba(53,160,163,0.05)';
                        chk.style.borderColor = 'var(--theme-button-color, #35a0a3)';
                        chk.style.background = 'var(--theme-button-color, #35a0a3)';
                        chk.innerHTML = checkSvg;
                    }
                    updateCount();
                });
            });
        })();
    </script>
