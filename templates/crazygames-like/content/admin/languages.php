<div class="gamemonetize-main-headself">
    <i class="fa fa-language"></i>
</div>
<div class="general-box _yt10 _yb10 _0e4" style="padding:20px;">
    <h2 style="margin-top:0;color:#fff;">Website Languages</h2>
    <p class="color-grey">Translate the public menu and interface labels. English remains the fallback for every empty label.</p>
    <div style="padding:12px 14px;margin:15px 0;background:#26384b;border-left:4px solid #45d483;color:#d9fbe8;">
        <strong>Database compatibility:</strong> {{LANGUAGE_MANAGER_STATUS}}<br>
        <span style="color:#b8c5d6;">Translations are stored separately with utf8mb4, so Arabic, Hindi, Japanese, Romanian and other Unicode text do not depend on old CMS table collations.</span>
    </div>
    <form id="language-manager-form" autocomplete="off">
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:15px;">
            <label style="flex:1;min-width:220px;color:#fff;">Language name
                <input class="_text-input" type="text" name="language_name" value="{{LANGUAGE_MANAGER_NAME}}" placeholder="Spanish" style="width:100%;margin-top:6px;">
            </label>
            <label style="width:220px;color:#fff;">Language code
                <input class="_text-input" type="text" name="language_code" value="{{LANGUAGE_MANAGER_CODE}}" placeholder="es" maxlength="24" style="width:100%;margin-top:6px;">
            </label>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
            <button type="button" id="language-ai-translate" class="btn-p btn-p1"><i class="fa fa-magic"></i> Translate public menu with AI</button>
            <select id="language-load" class="_p4s8" style="min-width:240px;">
                <option value="">New language / English source</option>
                {{LANGUAGE_MANAGER_OPTIONS}}
            </select>
        </div>
        <div style="overflow:auto;border:1px solid rgba(255,255,255,.1);border-radius:8px;">
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr style="background:#252d3b;color:#fff;"><th style="padding:10px;text-align:left;">Key</th><th style="padding:10px;text-align:left;">English</th><th style="padding:10px;text-align:left;">Translation</th></tr></thead>
                <tbody>{{LANGUAGE_MANAGER_ROWS}}</tbody>
            </table>
        </div>
        <div id="language-manager-message" style="margin-top:14px;color:#b8c5d6;"></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
            <button type="button" data-language-save="save" class="btn-p">Save draft</button>
            <button type="button" data-language-save="save_activate" class="btn-p btn-p1">Save and activate</button>
        </div>
    </form>
</div>
<script>
(function () {
    var form = document.getElementById('language-manager-form');
    var message = document.getElementById('language-manager-message');
    var load = document.getElementById('language-load');
    var saved = {{LANGUAGE_MANAGER_JSON}};
    if (!form || !message) return;

    function setMessage(text, ok) {
        message.textContent = text || '';
        message.style.color = ok ? '#8ff0bd' : '#ffb7c0';
    }
    function applyTranslations(values) {
        Object.keys(values || {}).forEach(function (key) {
            var input = form.querySelector('[name="translations[' + CSS.escape(key) + ']"]');
            if (input) input.value = values[key] || '';
        });
    }
    function send(action, button) {
        var body = new FormData(form);
        body.set('language_action', action);
        button.disabled = true;
        setMessage(action === 'ai_translate' ? 'Translating with the configured AI provider...' : 'Saving...', true);
        fetch(Ajaxrequest() + '?t=admin&a=languages', {method:'POST', credentials:'same-origin', body:body})
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (Number(data.status) !== 200) throw new Error(data.error_message || 'The request failed.');
                if (data.translations) applyTranslations(data.translations);
                setMessage(data.success_message || 'Done.', true);
                if (action === 'save_activate') window.setTimeout(function () { location.reload(); }, 700);
            })
            .catch(function (error) { setMessage(error.message, false); })
            .finally(function () { button.disabled = false; });
    }
    document.querySelectorAll('[data-language-save]').forEach(function (button) {
        button.addEventListener('click', function () { send(button.getAttribute('data-language-save'), button); });
    });
    document.getElementById('language-ai-translate').addEventListener('click', function () { send('ai_translate', this); });
    load.addEventListener('change', function () {
        var item = saved[this.value] || null;
        if (!item) {
            form.language_name.value = '';
            form.language_code.value = '';
            applyTranslations(Object.keys(saved.__english || {}).reduce(function (out, key) { out[key] = ''; return out; }, {}));
            return;
        }
        form.language_name.value = item.name || '';
        form.language_code.value = item.code || '';
        applyTranslations(item.translations || {});
    });
})();
</script>
