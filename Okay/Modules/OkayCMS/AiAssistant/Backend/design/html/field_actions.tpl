{if in_array('ai_assistant_generate',$manager->permissions) || in_array('ai_assistant_translate',$manager->permissions)}
<button type="button" class="btn btn_mini btn-secondary" data-aa-field="{$field|escape}">{$btr->ai_assistant_title|escape}</button>
{/if}
