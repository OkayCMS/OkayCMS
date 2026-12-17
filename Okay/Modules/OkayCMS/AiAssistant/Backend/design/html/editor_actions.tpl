{if in_array('ai_assistant_generate',$manager->permissions) || in_array('ai_assistant_translate',$manager->permissions)}
{if $controller_selected == 'ProductAdmin' || $controller_selected == 'CategoryAdmin' || $controller_selected == 'BrandAdmin'}
<link rel="stylesheet" href="{$rootUrl|escape}/Okay/Modules/OkayCMS/AiAssistant/Backend/design/css/assistant.css">
<dialog id="aa-preview" class="aa" data-session="{$smarty.session.id|escape}" data-language="{$lang_id|escape}" data-title="{$btr->ai_assistant_title|escape}" data-changed="{$btr->ai_assistant_changed|escape}"
    data-working="{$btr->ai_assistant_working|escape}"
    data-ok="{$btr->ai_assistant_ok|escape}"
    data-key="{$btr->ai_assistant_key|escape}"
    data-denied="{$btr->ai_assistant_denied|escape}"
    data-invalid="{$btr->ai_assistant_invalid|escape}"
    data-busy="{$btr->ai_assistant_busy|escape}"
    data-incomplete="{$btr->ai_assistant_incomplete|escape}"
    data-model="{$btr->ai_assistant_model|escape}"
    data-limit="{$btr->ai_assistant_limit|escape}"
    data-quota="{$btr->ai_assistant_quota|escape}"
    data-timeout="{$btr->ai_assistant_timeout|escape}"
    data-empty="{$btr->ai_assistant_empty|escape}"
    data-network="{$btr->ai_assistant_network|escape}"
    data-confirm="{$btr->ai_assistant_confirm|escape}"
    data-unsaved="{$btr->ai_assistant_unsaved|escape}">
    <h4>{$btr->ai_assistant_title|escape} · {$current_language->name|escape}</h4>
    <p>{$btr->ai_assistant_notice|escape}</p>
    <select class="form-control" data-action aria-label="{$btr->ai_assistant_title|escape}">
        {if in_array('ai_assistant_generate',$manager->permissions)}
        <option value="create">{$btr->ai_assistant_create|escape}</option>
        <option value="improve">{$btr->ai_assistant_improve|escape}</option>
        <option value="rewrite">{$btr->ai_assistant_rewrite|escape}</option>
        <option value="shorten">{$btr->ai_assistant_shorten|escape}</option>
        <option value="expand">{$btr->ai_assistant_expand|escape}</option>
        <option value="correct">{$btr->ai_assistant_correct|escape}</option>
        <option value="seo">{$btr->ai_assistant_seo|escape}</option>
        <option value="custom">{$btr->ai_assistant_custom|escape}</option>
        {/if}
        {if in_array('ai_assistant_translate',$manager->permissions)}<option value="translate">{$btr->ai_assistant_translate|escape}</option>{/if}
    </select>
    <label hidden data-custom>{$btr->ai_assistant_custom|escape}<textarea class="form-control" maxlength="2000"></textarea></label>
    <div hidden data-translation>
        <label>{$btr->ai_assistant_from|escape}<select class="form-control">{foreach $languages as $item}{if $item->id != $lang_id}<option value="{$item->id|escape}">{$item->name|escape}</option>{/if}{/foreach}</select></label>
        <textarea class="form-control" placeholder="{$btr->ai_assistant_paste|escape}"></textarea>
    </div>
    <details><summary>{$btr->ai_assistant_source|escape}</summary><pre data-original></pre></details>
    <div hidden data-conflict>{$btr->ai_assistant_current|escape}<pre></pre></div>
    <strong>{$btr->ai_assistant_result|escape} <output></output></strong>
    <pre data-result></pre>
    <p role="status"></p>
    <div class="aa-buttons">
    <button type="button" class="btn btn-primary" data-run>{$btr->ai_assistant_run|escape}</button>
    <button type="button" class="btn btn-secondary" data-stop>{$btr->ai_assistant_stop|escape}</button>
    <button type="button" class="btn btn-secondary" data-repeat>{$btr->ai_assistant_repeat|escape}</button>
    <button type="button" class="btn btn-primary" data-apply>{$btr->ai_assistant_apply|escape}</button>
    <button type="button" class="btn btn-secondary" data-cancel>{$btr->ai_assistant_cancel|escape}</button>
    </div>
</dialog>
<script src="{$rootUrl|escape}/Okay/Modules/OkayCMS/AiAssistant/Backend/design/js/assistant.js"></script>
{/if}
{/if}
