(function () {
    'use strict';
    const form = document.querySelector('#aa-settings');
    const model = form.elements.open_ai_model;
    const output = form.querySelector('[role=status]');
    const labels = form.dataset;
    const buttons = form.querySelectorAll('[data-op]');
    function profile() {
        const option = Array.from(model.list.options).find(item => item.value === model.value);
        for (const row of form.querySelectorAll('[data-profile-for]')) {
            row.hidden = !row.dataset.profileFor.split(' ').includes(option?.dataset.profile || 'custom');
            row.querySelector('input,select').disabled = row.hidden;
        }
    }
    profile();
    model.addEventListener('input', profile);
    form.addEventListener('submit', e => e.preventDefault());
    form.addEventListener('click', async event => {
        const {op, reset} = event.target.dataset;
        if (reset && confirm(labels.confirm)) {
            const field = form.elements.namedItem(reset);
            field.value = field.dataset.default;
        }
        if (!op || (['delete','probe','replace'].includes(op) && !confirm(labels.confirm))) return;
        if (op === 'save' && !form.reportValidity()) return;
        const data = op === 'save' ? new FormData(form) : new FormData();
        data.delete('new_key');
        if (op === 'replace') data.set('new_key', form.elements.new_key.value);
        if (op === 'probe') data.set('open_ai_model', model.value);
        data.set('session_id', labels.session);
        data.set('contentLanguageId', labels.language);
        data.set('op', op);
        output.textContent = labels.working;
        buttons.forEach(btn => btn.disabled = true);
        try {
            const response = await fetch('index.php?controller=OkayCMS.AiAssistant.AiAssistantAdmin', {method:'POST', body:data});
            const result = await response.json();
            output.textContent = result.ok ? labels.ok : labels[result.error] || labels.invalid;
            if (result.ok && op !== 'probe') {
                if (op === 'save') location.reload();
                else {
                    form.elements.new_key.value = '';
                    if (op === 'refresh') {
                        model.list.replaceChildren();
                        for (const item of result.models) {
                            const option = new Option(item.id, item.id);
                            option.dataset.profile = item.profile;
                            model.list.append(option);
                        }
                        profile();
                    }
                    if (op !== 'refresh') model.list.replaceChildren();
                    form.querySelector('[data-connection]').textContent = result.summary;
                    profile();
                }
            }
        } catch (_) {
            output.textContent = labels.network;
        } finally {
            buttons.forEach(btn => btn.disabled = false);
        }
    });
})();
