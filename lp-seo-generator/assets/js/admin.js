/* LP SEO Generator admin JS: "Generate" button -> AI suggestions for empty form fields. */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }

    ready(function () {
        // Show only the selected number of price cards (1-4).
        function applyPriceCards() {
            var select = field('pricing_count');
            var count = select ? parseInt(select.value, 10) : 1;
            if (!count || count < 1) { count = 1; }
            if (count > 4) { count = 4; }
            document.querySelectorAll('[name^="lpseo_brief[price_"]').forEach(function (el) {
                var match = el.getAttribute('name').match(/^lpseo_brief\[price_(\d+)_/);
                var row = el.closest('tr');
                if (row) { row.style.display = match && parseInt(match[1], 10) <= count ? '' : 'none'; }
            });
        }
        var countSelect = field('pricing_count');
        if (countSelect) {
            countSelect.addEventListener('change', applyPriceCards);
            applyPriceCards();
        }

        var btn = document.getElementById('lpseo-suggest') || document.getElementById('lpseo-wizard-suggest');
        var statusEl = document.querySelector('.lpseo-suggest-status');
        var cfg = window.lpseoAdmin || {};
        var i18n = cfg.i18n || {};

        function setStatus(msg) { if (statusEl) { statusEl.textContent = msg || ''; } }
        function field(name) {
            return document.querySelector('[name="lpseo_brief[' + name + ']"]') || document.querySelector('[name="' + name + '"]');
        }

        // Fill only empty fields; never overwrite user input.
        function setField(name, value) {
            if (value === undefined || value === null || value === '') { return false; }
            var el = field(name);
            if (!el) { return false; }
            if (el.tagName === 'SELECT') {
                if (el.value && el.value !== '') { return false; }
                var ok = Array.prototype.some.call(el.options, function (o) { return o.value === value; });
                if (!ok) { return false; }
            } else if (el.value && el.value.trim() !== '') {
                return false;
            }
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        }

        if (btn) { btn.addEventListener('click', function () {
            btn.disabled = true;
            setStatus(i18n.working || '');
            var data = new FormData();
            data.append('action', 'lpseo_suggest');
            data.append('_ajax_nonce', cfg.nonce || '');
            var postId = document.getElementById('post_ID');
            data.append('post_id', postId ? postId.value : '');
            var typeEl = field('type');
            var currentType = typeEl ? typeEl.value : 'service';
            ['keyword', 'market', 'brand', 'offer', 'type', 'framework', 'language', 'provider', 'cta', 'seo_title', 'seo_description',
                'local_area', 'local_business_type', 'local_case', 'local_price', 'local_contact']
                .forEach(function (k) { var el = field(k); if (el) { data.append('lpseo_brief[' + k + ']', el.value); } });

            fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.success) {
                        var msg = res && res.data && res.data.message ? res.data.message : (i18n.error || '');
                        setStatus(msg);
                        return;
                    }
                    var s = res.data || {};
                    var changed = false;
                    ['keyword', 'market', 'brand', 'offer', 'seo_title', 'seo_description', 'framework']
                        .forEach(function (k) { if (setField(k, s[k])) { changed = true; } });
                    var cf = s.category_fields || {};
                    Object.keys(cf).forEach(function (k) { if (setField(currentType + '_' + k, cf[k])) { changed = true; } });
                    var lf = s.local_facts || {};
                    Object.keys(lf).forEach(function (k) { if (setField(k, lf[k])) { changed = true; } });
                    var done = changed ? (i18n.done || '') : (i18n.nothing || '');
                    if (s.source === 'local') { done += ' ' + (i18n.local || '').trim(); }
                    setStatus(done);
                })
                .catch(function () { setStatus(i18n.error || ''); })
                .then(function () { btn.disabled = false; });
        }); }

        var genBtn = document.getElementById('lpseo-keyword-generate');
        var genStatus = document.querySelector('.lpseo-keyword-suggest-status');
        if (genBtn && kwEl) {
            genBtn.addEventListener('click', function () {
                var keyword = kwEl.value.trim();
                if (!keyword) {
                    if (genStatus) { genStatus.textContent = 'Isi keyword target terlebih dahulu.'; }
                    return;
                }
                genBtn.disabled = true;
                if (genStatus) { genStatus.textContent = '✨ Menganalisis keyword dengan AI...'; }
                var data = new FormData();
                data.append('action', 'lpseo_keyword_intel');
                data.append('_ajax_nonce', cfg.nonce || '');
                data.append('keyword', keyword);
                ['market', 'type', 'language', 'framework', 'business_category'].forEach(function (k) {
                    var el = field(k);
                    if (el) { data.append(k, el.value); }
                });
                fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        genBtn.disabled = false;
                        if (!res || !res.success || !res.data) {
                            var errMsg = res && res.data && res.data.message ? res.data.message : 'Gagal memuat riset AI.';
                            if (genStatus) { genStatus.textContent = errMsg; }
                            return;
                        }
                        applyIntel(res.data);
                        renderIntent(res.data.keyword_intent);
                        if (genStatus) { genStatus.textContent = '✅ Riset AI berhasil diperbarui.'; }
                    })
                    .catch(function (err) {
                        genBtn.disabled = false;
                        if (genStatus) { genStatus.textContent = 'Koneksi AJAX gagal.'; }
                    });
            });
        }
        var renderIntent = function (intent) {
            var box = document.getElementById('lpseo-intent-result');
            if (!box || !intent) { return; }
            var list = function (label, items) {
                if (!items || !items.length) { return ''; }
                return '<p><strong>' + label + '</strong></p><ul>' + items.map(function (x) {
                    return '<li>' + String(x).replace(/[&<>"]/g, function (c) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
                    }) + '</li>';
                }).join('') + '</ul>';
            };
            box.innerHTML = '<p><strong>Kategori bisnis:</strong> ' + String(intent.business_category_label || '').replace(/[&<>"]/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
            }) + ' &nbsp; <strong>Niat:</strong> ' + String(intent.intent_type || '').replace(/[&<>"]/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
            }) + '</p><p>' + String(intent.user_question || '').replace(/[&<>"]/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
            }) + '</p>' + list('Wajib ada di LP:', intent.required_elements) + list('Yang diinginkan pengguna:', intent.user_wants);
            var hidden = field('keyword_intent');
            if (hidden) { hidden.value = JSON.stringify(intent); }
        };
        var kwEl = field('keyword');
        var lastKeyword = '';
        var intelFields = ['market', 'semantic_keywords', 'entities', 'lp_outline', 'support_outline'];
        if (kwEl) {
            // Overwrite only fields this script filled automatically (or empty
            // fields); manual edits are preserved unless the keyword changes.
            var applyIntel = function (data) {
                intelFields.forEach(function (name) {
                    var el = field(name);
                    if (!el || data[name] === undefined || data[name] === '') { return; }
                    var auto = el.getAttribute('data-lpseo-auto');
                    if (el.value.trim() === '' || auto === null || el.value === auto) {
                        el.value = data[name];
                        el.setAttribute('data-lpseo-auto', data[name]);
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            };
            var runIntel = function () {
                var keyword = kwEl.value.trim();
                if (keyword.length < 3 || keyword === lastKeyword) { return; }
                lastKeyword = keyword;
                var data = new FormData();
                data.append('action', 'lpseo_keyword_intel');
                data.append('_ajax_nonce', cfg.nonce || '');
                data.append('keyword', keyword);
                ['market', 'type', 'language', 'framework', 'business_category'].forEach(function (k) {
                    var el = field(k);
                    if (el) { data.append(k, el.value); }
                });
                fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res || !res.success || !res.data) { return; }
                        applyIntel(res.data);
                        renderIntent(res.data.keyword_intent);
                        var warning = document.querySelector('.lpseo-duplicate-warning');
                        if (warning) {
                            var dup = res.data.duplicate;
                            warning.textContent = (dup && dup.id)
                                ? ((dup.type === 'keyword' ? 'Keyword dan kota ini sudah dipakai: ' : 'URL lokasi ini sudah dipakai: ') +
                                    dup.title + ' (#' + dup.id + '). Pilih keyword/kota lain atau edit LP tersebut.')
                                : '';
                        }
                        setStatus(i18n.intel || 'Keyword, entitas, dan outline otomatis siap.');
                    })
                    .catch(function () { /* non-blocking: the Generate button still works */ });
            };
            kwEl.addEventListener('change', runIntel);
            kwEl.addEventListener('blur', runIntel);
            kwEl.addEventListener('input', function () {
                if (kwEl.value.trim() === '') { lastKeyword = ''; }
            });
        }
    });
})();
