const assert = require('assert');
global.window = {};
require('../../backend/design/js/editor_actions.js');
const api = window.OkayEditorActions;
const form = {dataset: {editorEntity: 'brand'}, elements: {namedItem: n => n === 'lang_id' ? {value: '3'} : null}};
const events = [];
const field = {form, id: 'fn_editor', name: 'annotation', dispatchEvent: e => events.push(e.type)};
global.document = {querySelectorAll: () => [field, {...field, name: 'description'}]};
const configs = [];
const tiny = {init: config => configs.push(config)};
const options = {selector: 'textarea', toolbar1: 'OpenAiButton', setup: () => events.push('original')};
api.init(tiny, options);
assert.strictEqual(configs.shift(), options);
api.register({id: 'broken', label: 'Fail', supports() { throw Error(); }, run() {}});
api.register({id: 'words', label: 'Words', order: 40, run: ctx => ctx.setContent(ctx.getContent() + '!')});
api.register({id: 'words', label: 'Duplicate', run() {}});
api.register({id: 'spell', label: 'Spell', order: 10, supports: ctx => ctx.field === 'annotation', run() {}});
api.init(tiny, options);
assert.strictEqual(configs[0].toolbar1, 'OpenAiButton | okay_action_spell okay_action_words');
assert.strictEqual(configs[1].toolbar1, 'OpenAiButton | okay_action_words');
const buttons = {};
const editor = {
    ui: {registry: {addButton: (id, btn) => buttons[id] = btn}},
    undoManager: {transact: cb => { events.push('undo'); cb(); }},
    getContent: () => 'text', setContent: text => editor.text = text,
    save: () => field.value = editor.text, fire: type => events.push(type)
};
configs[0].setup(editor);
buttons.okay_action_words.onAction();
assert.strictEqual(field.value, 'text!');
assert.deepStrictEqual(events, ['original','undo','change','input','change']);
assert.strictEqual(api.field(field).entityId, null);
assert.strictEqual(api.field(field).contentLanguageId, '3');
api.field(field).setContent('updated');
assert.strictEqual(field.value, 'updated');
assert.deepStrictEqual(events.slice(-2), ['input','change']);
