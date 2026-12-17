(function (window) {
    'use strict';
    if (window.OkayEditorActions) return;
    const actions = new Map();

    function warn(error) {
        if (window.console && window.console.debug) window.console.debug('OkayEditorActions', error);
    }

    function register(action) {
        if (!action || !/^[a-z][a-z0-9_]*$/.test(action.id || '') ||
            typeof action.run !== 'function' || !action.label || actions.has(action.id)) {
            warn('Invalid or duplicate action');
            return;
        }
        actions.set(action.id, Object.assign({order: 100}, action));
    }

    function context(element, editor) {
        const form = element.form;
        const value = name => form.elements.namedItem(name)?.value || null;
        return {
            editor, form, entity: form.dataset.editorEntity, field: element.name,
            entityId: value('id'), contentLanguageId: value('lang_id'),
            getContent: () => editor ? editor.getContent() : element.value,
            setContent: text => {
                if (editor) {
                    editor.undoManager.transact(() => editor.setContent(text));
                    editor.save();
                    editor.fire('change');
                } else {
                    element.value = text;
                }
                ['input', 'change'].forEach(type => element.dispatchEvent(new Event(type, {bubbles: true})));
            }
        };
    }

    function init(tiny, options) {
        if (!actions.size) return tiny.init(options);
        const sorted = Array.from(actions.values()).sort((a, b) => a.order - b.order || a.id.localeCompare(b.id));
        const tasks = Array.from(document.querySelectorAll(options.selector), element => {
            const config = Object.assign({}, options, {target: element});
            delete config.selector;
            if (!element.form || !element.form.dataset.editorEntity) return tiny.init(config);
            const supported = sorted.filter(action => {
                try {
                    return !action.supports || action.supports(context(element, null));
                } catch (error) {
                    warn(error);
                    return false;
                }
            });
            if (supported.length) {
                const key = action => 'okay_action_' + action.id;
                config.toolbar1 += ' | ' + supported.map(key).join(' ');
                config.setup = editor => {
                    options.setup(editor);
                    supported.forEach(action => {
                        try {
                            editor.ui.registry.addButton(key(action), {
                                text: action.label,
                                onAction: () => {
                                    try {
                                        Promise.resolve(action.run(context(element, editor))).catch(warn);
                                    } catch (error) { warn(error); }
                                }
                            });
                        } catch (error) { warn(error); }
                    });
                };
            }
            return tiny.init(config);
        });
        return Promise.all(tasks);
    }

    window.OkayEditorActions = {register, init, field: element => context(element, null)};
})(window);
