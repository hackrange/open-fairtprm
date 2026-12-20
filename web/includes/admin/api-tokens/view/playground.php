<?php /*
   includes/admin/api-tokens.php: The API playground: endpoint list, request builder and response viewer. Included in
   place; runs in the page's scope.
*/ ?>
<!-- Swagger-style API Playground -->
<style>
    .play-auth { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; margin-bottom:20px; }
    .play-auth label { font-size:12px; font-weight:600; color:#374151; display:block; margin-bottom:6px; }
    .play-auth input { width:100%; padding:9px 12px; border:1px solid #d1d5db; border-radius:6px; font-family:'Roboto Mono',monospace; font-size:13px; }
    .play-tag-group { margin-bottom:16px; }
    .play-tag-header { font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; padding:8px 0; border-bottom:1px solid #e5e7eb; margin-bottom:4px; }
    .play-endpoint { border:1px solid #e5e7eb; border-radius:8px; margin-bottom:6px; overflow:hidden; background:#fff; }
    .play-endpoint.open { box-shadow:0 2px 8px rgba(0,0,0,0.08); }
    .play-ep-header { display:flex; align-items:center; gap:10px; padding:10px 16px; cursor:pointer; user-select:none; }
    .play-ep-header:hover { background:#f9fafb; }
    .play-method { display:inline-block; min-width:56px; padding:3px 0; border-radius:4px; font-size:11px; font-weight:700; text-align:center; color:#fff; text-transform:uppercase; }
    .play-method.get { background:#3b82f6; }
    .play-method.post { background:#22c55e; }
    .play-method.put { background:#f59e0b; }
    .play-method.delete { background:#ef4444; }
    .play-ep-path { font-family:'Roboto Mono',monospace; font-size:13px; color:#1f2937; font-weight:500; }
    .play-ep-summary { font-size:12px; color:#6b7280; margin-left:auto; white-space:nowrap; }
    .play-ep-body { display:none; border-top:1px solid #e5e7eb; padding:16px; background:#f9fafb; }
    .play-endpoint.open .play-ep-body { display:block; }
    .play-ep-desc { font-size:13px; color:#4b5563; margin-bottom:14px; line-height:1.5; }
    .play-params { margin-bottom:14px; }
    .play-params table { width:100%; border-collapse:collapse; font-size:12px; }
    .play-params th { text-align:left; padding:6px 10px; background:#f3f4f6; border-bottom:1px solid #e5e7eb; font-weight:600; color:#374151; }
    .play-params td { padding:6px 10px; border-bottom:1px solid #f3f4f6; color:#4b5563; }
    .play-params input { padding:5px 8px; border:1px solid #d1d5db; border-radius:4px; font-size:12px; width:100%; font-family:'Roboto Mono',monospace; }
    .play-params .req { color:#ef4444; font-weight:600; }
    .play-body-input { margin-bottom:14px; }
    .play-body-input label { font-size:12px; font-weight:600; color:#374151; display:block; margin-bottom:4px; }
    .play-body-input textarea { width:100%; padding:10px; border:1px solid #d1d5db; border-radius:6px; font-family:'Roboto Mono',monospace; font-size:12px; min-height:80px; resize:vertical; }
    .play-actions { display:flex; gap:10px; align-items:center; margin-bottom:14px; }
    .play-try-btn { padding:8px 20px; background:#374151; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer; }
    .play-try-btn:hover { background:#1f2937; }
    .play-response { margin-top:14px; }
    .play-resp-bar { display:flex; gap:12px; align-items:center; margin-bottom:8px; }
    .play-resp-code { font-size:13px; font-weight:700; padding:2px 8px; border-radius:4px; }
    .play-resp-code.ok { background:#dcfce7; color:#166534; }
    .play-resp-code.err { background:#fee2e2; color:#991b1b; }
    .play-resp-time { font-size:12px; color:#6b7280; }
    .play-resp-body { background:#1e293b; color:#e2e8f0; padding:14px; border-radius:6px; font-family:'Roboto Mono',monospace; font-size:11px; max-height:350px; overflow:auto; white-space:pre-wrap; line-height:1.5; }
    .play-code-tabs { display:flex; gap:4px; margin-bottom:8px; }
    .play-code-tab { padding:5px 12px; border-radius:4px; font-size:11px; font-weight:600; cursor:pointer; border:1px solid #d1d5db; background:#fff; color:#374151; }
    .play-code-tab.active { background:#374151; color:#fff; border-color:#374151; }
    .play-code-block { background:#1e293b; color:#e2e8f0; padding:14px; border-radius:6px; font-family:'Roboto Mono',monospace; font-size:11px; overflow-x:auto; white-space:pre-wrap; line-height:1.5; position:relative; }
    .play-copy-btn { position:absolute; top:8px; right:8px; padding:3px 8px; background:rgba(255,255,255,0.15); color:#94a3b8; border:none; border-radius:4px; font-size:10px; cursor:pointer; }
    .play-copy-btn:hover { background:rgba(255,255,255,0.25); color:#fff; }
</style>

<div class="play-auth">
    <label><?php echo e(t('admin_api-tokens.bearer_token_label')); ?></label>
    <input type="password" id="playToken" placeholder="tprm_your_api_token_here">
    <div style="margin-top:8px;font-size:12px;color:#6b7280;">
        <?php echo e(t('admin_api-tokens.detected_ip_prefix')); ?> <strong style="font-family:'Roboto Mono',monospace;color:#374151;"><?php echo e($security->getClientIP()); ?></strong><?php echo e(t('admin_api-tokens.detected_ip_suffix')); ?>
    </div>
</div>

<?php foreach ($tagGroups as $tag => $endpoints): ?>
<div class="play-tag-group">
    <div class="play-tag-header"><?php echo e($tag); ?></div>
    <?php foreach ($endpoints as $i => $ep):
        $uid = 'ep_' . md5($ep['method'] . $ep['path']);
        $params = $ep['spec']['parameters'] ?? [];
        $pathParams = array_filter($params, function($p) { return $p['in'] === 'path'; });
        $queryParams = array_filter($params, function($p) { return $p['in'] === 'query'; });
        $hasBody = in_array($ep['method'], ['POST', 'PUT']);
    ?>
    <div class="play-endpoint" id="<?php echo $uid; ?>">
        <div class="play-ep-header">
            <span class="play-method <?php echo strtolower($ep['method']); ?>"><?php echo $ep['method']; ?></span>
            <span class="play-ep-path"><?php echo e($ep['path']); ?></span>
            <span class="play-ep-summary"><?php echo e($ep['spec']['summary'] ?? ''); ?></span>
        </div>
        <div class="play-ep-body">
            <?php if (!empty($ep['spec']['description'])): ?>
            <div class="play-ep-desc"><?php echo e($ep['spec']['description']); ?></div>
            <?php endif; ?>

            <?php if (!empty($params)): ?>
            <div class="play-params">
                <table>
                    <thead><tr><th><?php echo e(t('admin_api-tokens.param_parameter')); ?></th><th><?php echo e(t('admin_api-tokens.param_in')); ?></th><th><?php echo e(t('admin_api-tokens.param_required')); ?></th><th><?php echo e(t('admin_api-tokens.param_value')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($params as $p): ?>
                    <tr>
                        <td><strong><?php echo e($p['name']); ?></strong><?php if (!empty($p['description'])): ?><br><span style="color:#9ca3af;font-size:11px;"><?php echo e($p['description']); ?></span><?php endif; ?></td>
                        <td><?php echo e($p['in']); ?></td>
                        <td><?php echo !empty($p['required']) ? '<span class="req">' . t('admin_api-tokens.param_yes') . '</span>' : t('admin_api-tokens.param_no'); ?></td>
                        <td><input type="text" data-ep="<?php echo $uid; ?>" data-param="<?php echo e($p['name']); ?>" data-in="<?php echo e($p['in']); ?>" placeholder="<?php echo e($p['schema']['default'] ?? ''); ?>"></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if ($hasBody): ?>
            <div class="play-body-input">
                <label><?php echo e(t('admin_api-tokens.request_body_label')); ?></label>
                <textarea id="<?php echo $uid; ?>_body"><?php
                    $rb = $ep['spec']['requestBody']['content']['application/json']['schema']['properties'] ?? null;
                    if ($rb) {
                        $example = [];
                        foreach ($rb as $k => $v) {
                            if (!empty($v['enum'])) {
                                $example[$k] = $v['enum'][0];
                            } elseif ($v['type'] === 'integer') {
                                $example[$k] = 0;
                            } elseif ($v['type'] === 'boolean') {
                                $example[$k] = true;
                            } else {
                                $example[$k] = '';
                            }
                        }
                        echo e(json_encode($example, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                    } else {
                        echo '{"key": "value"}';
                    }
                ?></textarea>
            </div>
            <?php endif; ?>

            <div class="play-actions">
                <button class="play-try-btn" data-uid="<?php echo $uid; ?>" data-method="<?php echo $ep['method']; ?>" data-path="<?php echo e($ep['path']); ?>"><?php echo e(t('admin_api-tokens.try_it_out')); ?></button>
            </div>

            <!-- Code Examples -->
            <div class="play-code-tabs" id="<?php echo $uid; ?>_tabs">
                <div class="play-code-tab active" data-lang="curl" data-uid="<?php echo $uid; ?>">cURL</div>
                <div class="play-code-tab" data-lang="php" data-uid="<?php echo $uid; ?>">PHP</div>
                <div class="play-code-tab" data-lang="python" data-uid="<?php echo $uid; ?>">Python</div>
                <div class="play-code-tab" data-lang="js" data-uid="<?php echo $uid; ?>">JavaScript</div>
            </div>
            <div style="position:relative;">
                <pre class="play-code-block" id="<?php echo $uid; ?>_code"></pre>
                <button class="play-copy-btn" data-copy-target="<?php echo $uid; ?>_code"><?php echo e(t('admin_api-tokens.btn_copy')); ?></button>
            </div>

            <!-- Response -->
            <div class="play-response" id="<?php echo $uid; ?>_resp" style="display:none;">
                <div class="play-resp-bar">
                    <span class="play-resp-code" id="<?php echo $uid; ?>_status"></span>
                    <span class="play-resp-time" id="<?php echo $uid; ?>_time"></span>
                </div>
                <pre class="play-resp-body" id="<?php echo $uid; ?>_body_resp"></pre>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    // Endpoint header click to expand/collapse
    document.querySelectorAll('.play-ep-header').forEach(function(hdr) {
        hdr.addEventListener('click', function() {
            this.parentElement.classList.toggle('open');
        });
    });

    // Copy button
    document.querySelectorAll('.play-copy-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = document.getElementById(this.getAttribute('data-copy-target'));
            if (target && navigator.clipboard) {
                navigator.clipboard.writeText(target.textContent);
                var orig = this.textContent;
                this.textContent = <?php echo json_encode(t('admin_api-tokens.js_copied')); ?>;
                var b = this;
                setTimeout(function() { b.textContent = orig; }, 1500);
            }
        });
    });

    var baseUrl = <?php echo json_encode(rtrim($baseUrl, '/') . '/api/v2'); ?>;

    function buildUrl(uid, pathTemplate) {
        var url = pathTemplate;
        var queryParts = [];
        document.querySelectorAll('input[data-ep="' + uid + '"]').forEach(function(inp) {
            var val = inp.value.trim();
            if (!val) return;
            if (inp.dataset.in === 'path') {
                url = url.replace('{' + inp.dataset.param + '}', encodeURIComponent(val));
            } else if (inp.dataset.in === 'query') {
                queryParts.push(encodeURIComponent(inp.dataset.param) + '=' + encodeURIComponent(val));
            }
        });
        if (queryParts.length) url += '?' + queryParts.join('&');
        return url;
    }

    function getToken() {
        return document.getElementById('playToken').value.trim();
    }

    function genCurl(method, fullUrl, token, body) {
        var s = "curl -sX " + method + " \\\n  '" + fullUrl + "' \\\n  -H 'Authorization: Bearer " + (token || 'YOUR_TOKEN') + "' \\\n  -H 'Content-Type: application/json'";
        if (body) s += " \\\n  -d '" + body + "'";
        return s;
    }
    function genPhp(method, fullUrl, token, body) {
        var s = "$ch = curl_init();\ncurl_setopt_array($ch, [\n    CURLOPT_URL => '" + fullUrl + "',\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_CUSTOMREQUEST => '" + method + "',\n    CURLOPT_HTTPHEADER => [\n        'Authorization: Bearer " + (token || 'YOUR_TOKEN') + "',\n        'Content-Type: application/json',\n    ],";
        if (body) s += "\n    CURLOPT_POSTFIELDS => '" + body + "',";
        s += "\n]);\n$response = curl_exec($ch);\n$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);\ncurl_close($ch);\n$data = json_decode($response, true);";
        return s;
    }
    function genPython(method, fullUrl, token, body) {
        var s = "import requests\n\nresponse = requests." + method.toLowerCase() + "(\n    '" + fullUrl + "',\n    headers={\n        'Authorization': 'Bearer " + (token || 'YOUR_TOKEN') + "',\n        'Content-Type': 'application/json',\n    },";
        if (body) s += "\n    json=" + body + ",";
        s += "\n)\ndata = response.json()";
        return s;
    }
    function genJs(method, fullUrl, token, body) {
        var s = "const response = await fetch('" + fullUrl + "', {\n    method: '" + method + "',\n    headers: {\n        'Authorization': 'Bearer " + (token || 'YOUR_TOKEN') + "',\n        'Content-Type': 'application/json',\n    },";
        if (body) s += "\n    body: JSON.stringify(" + body + "),";
        s += "\n});\nconst data = await response.json();";
        return s;
    }

    var generators = { curl: genCurl, php: genPhp, python: genPython, js: genJs };

    function updateCode(uid, method, pathTemplate) {
        var url = buildUrl(uid, pathTemplate);
        var fullUrl = baseUrl + url;
        var token = getToken();
        var bodyEl = document.getElementById(uid + '_body');
        var body = bodyEl ? bodyEl.value.trim() : '';
        var activeTab = document.querySelector('.play-code-tab.active[data-uid="' + uid + '"]');
        var lang = activeTab ? activeTab.dataset.lang : 'curl';
        var gen = generators[lang] || genCurl;
        document.getElementById(uid + '_code').textContent = gen(method, fullUrl, token, body);
    }

    // Tab clicks
    document.querySelectorAll('.play-code-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            var uid = this.dataset.uid;
            document.querySelectorAll('.play-code-tab[data-uid="' + uid + '"]').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            var btn = document.querySelector('.play-try-btn[data-uid="' + uid + '"]');
            if (btn) updateCode(uid, btn.dataset.method, btn.dataset.path);
        });
    });

    // Initialize code examples and listen for param changes
    document.querySelectorAll('.play-try-btn').forEach(function(btn) {
        var uid = btn.dataset.uid;
        // Initial render
        updateCode(uid, btn.dataset.method, btn.dataset.path);

        // Update code when params change
        document.querySelectorAll('input[data-ep="' + uid + '"]').forEach(function(inp) {
            inp.addEventListener('input', function() { updateCode(uid, btn.dataset.method, btn.dataset.path); });
        });
        var bodyEl = document.getElementById(uid + '_body');
        if (bodyEl) bodyEl.addEventListener('input', function() { updateCode(uid, btn.dataset.method, btn.dataset.path); });

        // Try it out
        btn.addEventListener('click', function() {
            var method = btn.dataset.method;
            var url = buildUrl(uid, btn.dataset.path);
            var fullUrl = baseUrl + url;
            var token = getToken();
            var bodyEl = document.getElementById(uid + '_body');
            var body = bodyEl ? bodyEl.value.trim() : '';

            if (!token) { alert(<?php echo json_encode(t('admin_api-tokens.js_enter_bearer')); ?>); return; }

            btn.disabled = true;
            btn.textContent = <?php echo json_encode(t('admin_api-tokens.js_sending')); ?>;
            var start = Date.now();
            var opts = { method: method, headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json' } };
            if (method !== 'GET' && body) opts.body = body;

            fetch(fullUrl, opts).then(function(r) {
                var elapsed = Date.now() - start;
                var statusEl = document.getElementById(uid + '_status');
                statusEl.textContent = 'HTTP ' + r.status;
                statusEl.className = 'play-resp-code ' + (r.status < 400 ? 'ok' : 'err');
                document.getElementById(uid + '_time').textContent = elapsed + 'ms';
                return r.text();
            }).then(function(text) {
                try { text = JSON.stringify(JSON.parse(text), null, 2); } catch(e) {}
                document.getElementById(uid + '_body_resp').textContent = text;
                document.getElementById(uid + '_resp').style.display = 'block';
                btn.disabled = false;
                btn.textContent = <?php echo json_encode(t('admin_api-tokens.try_it_out')); ?>;
            }).catch(function(e) {
                document.getElementById(uid + '_body_resp').textContent = <?php echo json_encode(t('admin_api-tokens.js_network_error')); ?> + e.message;
                document.getElementById(uid + '_resp').style.display = 'block';
                btn.disabled = false;
                btn.textContent = <?php echo json_encode(t('admin_api-tokens.try_it_out')); ?>;
            });
        });
    });

    // Update all code blocks when token changes
    document.getElementById('playToken').addEventListener('input', function() {
        document.querySelectorAll('.play-try-btn').forEach(function(btn) {
            updateCode(btn.dataset.uid, btn.dataset.method, btn.dataset.path);
        });
    });
})();
</script>

