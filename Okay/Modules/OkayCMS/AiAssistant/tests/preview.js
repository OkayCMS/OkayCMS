// Node 18+; DOM and fetch doubles, no API calls.
const assert = require('node:assert/strict');
const nodes = {};
const element = key => nodes[key] ||= {
    dataset:{}, value:'', textContent:'', hidden:false,
    querySelector:element, querySelectorAll:()=>[], addEventListener(){},
    append(){}, showModal(){this.open=true;}, close(){this.open=false;}
};
global.window = {};
global.document = {
    getElementById:element, createTextNode:value=>value,
    addEventListener:(type,cb)=>{document[type]=cb;}
};
const target = {value:'before'};
const form = {
    elements:{lang_id:{value:'3'}, namedItem:name=>name==='meta_title'?target:{value:'Name'}},
    querySelector:()=>null, querySelectorAll:()=>[]
};
global.OkayEditorActions = {
    register(){}, field:()=>({
        entity:'brand', field:'meta_title', form, contentLanguageId:'3',
        getContent:()=>target.value, setContent:value=>target.value=value
    })
};
let truncated = false;
global.fetch = async (url, {body})=>{
    const {requestId} = JSON.parse(body.get('payload'));
    const frames = truncated ? ['start','delta'] : ['start','delta','done'];
    return new Response(frames.map(event=>'event: '+event+'\ndata: '+JSON.stringify({requestId,value:'Текст'})+'\n\n').join(''),
        {headers:{'Content-Type':'text/event-stream'}});
};
require('../Backend/design/js/assistant.js');
(async ()=>{
    document.click({target:{closest:()=>({form,dataset:{aaField:'meta_title'}})}});
    const button = name=>element('[data-'+name+']');
    button('action').value='create';
    await button('run').onclick();
    assert.equal(target.value,'before');
    target.value='manual';
    button('apply').onclick();
    assert.equal(target.value,'manual');
    assert.equal(button('conflict').hidden,false);
    truncated=true;
    await button('repeat').onclick();
    assert.equal(button('apply').hidden,true);
    truncated=false;
    await button('repeat').onclick();
    button('apply').onclick();
    assert.equal(target.value,'Текст');
    console.log('PASS: preview, conflict, incomplete stream, retry and apply');
})().catch(e=>{console.error(e);process.exitCode=1;});
