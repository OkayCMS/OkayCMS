(function () {
    'use strict';
    const box = document.getElementById('aa-preview');
    if (!box || box.dataset.ready) return;
    box.dataset.ready = '1';
    const labels = box.dataset;
    const el = key => box.querySelector('[data-' + key + ']');
    const status = box.querySelector('[role=status]');
    const action = el('action');
    const translate = () => action.value === 'translate';
    let ctx, controller, snapshot, finalText;
    const draft = Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-');

    function context(form, entity) {
        const value = name => form.elements.namedItem(name)?.value || '';
        const data = {[entity]: value('name')};
        for (const name of ['annotation','description','meta_title','meta_description','meta_keywords']) {
            const node = form.elements.namedItem(name);
            data[name] = (node?.id && window.tinymce?.get(node.id))?.getContent?.() ?? value(name);
        }
        if (entity === 'category') data.categoryId = value('parent_id');
        if (entity !== 'product') return data;
        const brand = form.elements.brand_id;
        data.brand = Number(brand?.value) ? brand.selectedOptions[0]?.textContent.trim() || '' : '';
        const category = form.querySelector('input[name="categories[]"]:checked');
        data.category = category?.dataset.cat_name || '';
        data.categoryId = category?.value || '';
        const names = new Map();
        const features = [];
        for (const input of form.querySelectorAll('input[name^="features_values_text["]')) {
            const label = input.closest('.feature_row')?.querySelector('.feature_name span')?.title;
            if (label) names.set(input.dataset.id, label);
            if (input.value.trim()) features.push([names.get(input.dataset.id),input.value].filter(Boolean).join(': '));
        }
        data.features = features.slice(0,30).join('\n');
        const rows = Array.from(form.querySelectorAll('[name="variants[name][]"]')).filter(node => !node.disabled);
        data.variants = rows.slice(0,10).map(node => node.value).filter(Boolean).join('\n');
        if (rows.length !== 1) return data;
        const row = rows[0]?.closest('.variants_list_item');
        const variant = key => (row || form).querySelector('[name="variants[' + key + '][]"]');
        data.sku = variant('sku')?.value || '';
        data.price = variant('price')?.value || '';
        data.currency = variant('currency_id')?.selectedOptions[0]?.textContent.trim() || '';
        return data;
    }

    function reset() {
        el('custom').hidden = action.value !== 'custom';
        el('translation').hidden = !translate();
        el('run').hidden = false;
        el('stop').hidden = el('repeat').hidden = el('apply').hidden = el('conflict').hidden = true;
        finalText = '';
        status.textContent = el('result').textContent = box.querySelector('output').textContent = '';
    }

    function open(target) {
        if (box.open || controller) return;
        ctx = target;
        action.selectedIndex = 0;
        box.querySelectorAll('textarea').forEach(node => node.value = '');
        el('original').textContent = ctx.getContent();
        reset();
        box.showModal();
    }

    // Only rebuild the small allowed HTML subset. No provider node enters the live document.
    function clean(html) {
        const template = document.createElement('template');
        template.innerHTML = html;
        function copy(node, parent) {
            if (node.nodeType === 3) return parent.append(document.createTextNode(node.data));
            if (node.nodeType !== 1) return;
            let dest = parent;
            if (/^(P|BR|UL|OL|LI|STRONG|B|I|EM|A|U|H[2-6]|BLOCKQUOTE)$/.test(node.tagName)) {
                dest = document.createElement(node.tagName.toLowerCase());
                const link = node.getAttribute('href') || '';
                if (node.tagName === 'A' && /^(https?:\/\/|\/(?!\/)|#)/i.test(link)) dest.setAttribute('href', link);
                parent.append(dest);
            }
            for (const child of node.childNodes) copy(child, dest);
        }
        const output = document.createElement('div');
        for (const node of template.content.childNodes) copy(node, output);
        return output.innerHTML;
    }

    async function read(response, signal, requestId) {
        if (!response.ok || !response.headers.get('content-type')?.includes('text/event-stream')) {
            const error = await response.json().catch(() => ({}));
            throw Error(error.error || 'network');
        }
        const reader = response.body.getReader(), decoder = new TextDecoder();
        let buffer = '', result = '';
        while (!signal.aborted) {
            const part = await reader.read();
            if (part.done) break;
            buffer += decoder.decode(part.value, {stream:true});
            const frames = buffer.split(/\r?\n\r?\n/);
            buffer = frames.pop();
            for (const frame of frames) {
                const match = /^event: (\w+)\r?\ndata: (.+)$/.exec(frame);
                if (!match) throw Error('incomplete');
                const packet = JSON.parse(match[2]);
                if (packet.requestId !== requestId) throw Error('incomplete');
                const value = packet.value;
                if (match[1] === 'error') throw Error(value);
                if (match[1] === 'delta') el('result').append(document.createTextNode(value));
                if (match[1] === 'done') result = value;
            }
        }
        if (!result || signal.aborted || buffer.trim()) throw Error('incomplete');
        return ctx.editor ? clean(result) : result;
    }

    async function generate() {
        if (controller) return;
        reset();
        snapshot = ctx.getContent();
        el('original').textContent = snapshot;
        const payload = {
            requestId:Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join(''),
            draft, entity:ctx.entity, entityId:Number(ctx.entityId) || null, field:ctx.field, action:action.value,
            source:translate() ? el('translation').querySelector('textarea').value : snapshot,
            sourceLanguageId:translate() ? el('translation').querySelector('select').value : null,
            instruction:action.value === 'custom' ? el('custom').querySelector('textarea').value : '',
            form:translate() ? {} : context(ctx.form, ctx.entity)
        };
        const data = new FormData();
        data.set('session_id', labels.session);
        data.set('contentLanguageId', ctx.contentLanguageId);
        data.set('payload', JSON.stringify(payload));
        controller = new AbortController();
        const signal = controller.signal;
        box.querySelectorAll('select,textarea').forEach(input => input.disabled = true);
        el('run').hidden = true;
        el('stop').hidden = false;
        status.textContent = labels.working;
        try {
            const route = translate() ? 'AiTranslateAdmin' : 'AiGenerateAdmin';
            const response = await fetch('index.php?controller=OkayCMS.AiAssistant.' + route, {method:'POST', body:data, signal});
            finalText = await read(response, signal, payload.requestId);
            el('result').textContent = finalText;
            box.querySelector('output').textContent = Array.from(finalText).length;
            status.textContent = '';
            el('apply').hidden = false;
        } catch (error) {
            status.textContent = signal.aborted ? labels.incomplete : labels[error.message] || labels.network;
        } finally {
            controller = null;
            el('stop').hidden = true;
            el('repeat').hidden = false;
            box.querySelectorAll('select,textarea').forEach(input => input.disabled = false);
        }
    }

    box.addEventListener('close', () => controller?.abort());
    box.addEventListener('input', reset);
    el('cancel').onclick = () => box.close();
    el('stop').onclick = () => controller?.abort();
    el('run').onclick = el('repeat').onclick = generate;
    el('apply').onclick = () => {
        if (!finalText || controller) return;
        if (ctx.getContent() !== snapshot || ctx.form.elements.lang_id.value !== ctx.contentLanguageId) {
            el('conflict').hidden = false;
            el('conflict').querySelector('pre').textContent = ctx.getContent();
            status.textContent = labels.changed;
            el('apply').hidden = true;
            return;
        }
        ctx.setContent(finalText);
        box.close();
    };
    document.addEventListener('click', event => {
        const btn = event.target.closest('[data-aa-field]');
        if (btn?.form) open(OkayEditorActions.field(btn.form.elements.namedItem(btn.dataset.aaField)));
    });
    OkayEditorActions.register({
        id:'ai_assistant', label:labels.title, order:20,
        supports:target => ['annotation','description'].includes(target.field),
        run:open
    });
})();
