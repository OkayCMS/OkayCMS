{$meta_title = $btr->ai_assistant_title scope=global}
<link rel="stylesheet" href="{$rootUrl|escape}/Okay/Modules/OkayCMS/AiAssistant/Backend/design/css/assistant.css">
<form id="aa-settings" class="aa boxed" method="post" autocomplete="off" data-session="{$smarty.session.id|escape}" data-language="{$lang_id|escape}" data-changed="{$btr->ai_assistant_changed|escape}"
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
<h1>{$btr->ai_assistant_title|escape}</h1>
<p>{$btr->ai_assistant_notice|escape}</p>
<fieldset>
<legend>{$btr->ai_assistant_connection|escape}</legend>
<p data-connection>{if $aa_key}{$btr->ai_assistant_stored|escape} ••••••••{else}{$btr->ai_assistant_missing|escape}{/if}</p>
<input class="form-control" type="password" name="new_key" autocomplete="new-password" placeholder="OpenAI API key">
<div class="aa-buttons"><button type="button" class="btn btn-secondary" data-op="replace">{$btr->ai_assistant_replace|escape}</button> <button type="button" class="btn btn-secondary" data-op="delete">{$btr->ai_assistant_delete|escape}</button> <button type="button" class="btn btn-secondary" data-op="refresh">{$btr->ai_assistant_refresh|escape}</button></div>
</fieldset>
<fieldset>
<legend>{$btr->ai_assistant_models|escape}</legend>
<small>{$aa_date|escape} {if $aa_stale}{$btr->ai_assistant_stale|escape}{/if}</small>
{if $aa.open_ai_model && $aa_models && !in_array($aa.open_ai_model,$aa_models)}<p>{$btr->ai_assistant_unlisted|escape}</p>{/if}
{if !$aa.open_ai_model && in_array('gpt-6.2-sol',$aa_models)}<p>{$btr->ai_assistant_suggest|escape} · gpt-6.2-sol</p>{/if}
<input class="form-control" name="open_ai_model" list="aa-models" value="{$aa.open_ai_model|escape}" maxlength="191">
<datalist id="aa-models">{foreach $aa_profiles as $model=>$profile}<option value="{$model|escape}" data-profile="{$profile|escape}"></option>{/foreach}</datalist>
<button type="button" class="btn btn-secondary" data-op="probe">{$btr->ai_assistant_probe|escape}</button>
<label>{$btr->ai_assistant_tokens|escape}<input type="number" class="form-control" name="open_ai_max_tokens" min="16" max="16384" value="{$aa.open_ai_max_tokens|escape}"></label>
<details><summary>{$btr->ai_assistant_advanced|escape}</summary>
<label data-profile-for="chat text">temperature<input class="form-control" name="open_ai_temperature" type="number" step="any" min="0" max="2" value="{$aa.open_ai_temperature|escape}"></label>
<label data-profile-for="chat">frequency_penalty<input class="form-control" name="open_ai_frequency_penalty" type="number" step="any" min="-2" max="2" value="{$aa.open_ai_frequency_penalty|escape}"></label>
<label data-profile-for="chat">presence_penalty<input class="form-control" name="open_ai_presence_penalty" type="number" step="any" min="-2" max="2" value="{$aa.open_ai_presence_penalty|escape}"></label>
<label data-profile-for="reasoning">reasoning.effort<select class="form-control" name="ai_assistant_effort"><option value="">{$btr->ai_assistant_auto|escape}</option><option {if $aa.ai_assistant_effort == 'low'}selected{/if}>low</option><option {if $aa.ai_assistant_effort == 'medium'}selected{/if}>medium</option><option {if $aa.ai_assistant_effort == 'high'}selected{/if}>high</option></select></label>
<label data-profile-for="reasoning">text.verbosity<select class="form-control" name="ai_assistant_verbosity"><option value="">{$btr->ai_assistant_auto|escape}</option><option {if $aa.ai_assistant_verbosity == 'low'}selected{/if}>low</option><option {if $aa.ai_assistant_verbosity == 'medium'}selected{/if}>medium</option><option {if $aa.ai_assistant_verbosity == 'high'}selected{/if}>high</option></select></label>
</details>
</fieldset>
<fieldset><legend>{$btr->ai_assistant_sources|escape}</legend><p>{$btr->ai_assistant_required|escape}</p>
<div class="aa-grid">
<label><input name="sources[]" type="checkbox" value="product" {if in_array('product',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_product|escape}</label>
<label><input name="sources[]" type="checkbox" value="category" {if in_array('category',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_category|escape}</label>
<label><input name="sources[]" type="checkbox" value="brand" {if in_array('brand',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_brand|escape}</label>
<label><input name="sources[]" type="checkbox" value="category_path" {if in_array('category_path',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_category_path|escape}</label>
<label><input name="sources[]" type="checkbox" value="features" {if in_array('features',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_features|escape}</label>
<label><input name="sources[]" type="checkbox" value="variants" {if in_array('variants',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_variants|escape}</label>
<label><input name="sources[]" type="checkbox" value="sku" {if in_array('sku',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_sku|escape}</label>
<label><input name="sources[]" type="checkbox" value="price" {if in_array('price',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_price|escape}</label>
<label><input name="sources[]" type="checkbox" value="currency" {if in_array('currency',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_currency|escape}</label>
<label><input name="sources[]" type="checkbox" value="annotation" {if in_array('annotation',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_annotation|escape}</label>
<label><input name="sources[]" type="checkbox" value="description" {if in_array('description',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_description|escape}</label>
<label><input name="sources[]" type="checkbox" value="meta_title" {if in_array('meta_title',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_meta_title|escape}</label>
<label><input name="sources[]" type="checkbox" value="meta_description" {if in_array('meta_description',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_meta_description|escape}</label>
<label><input name="sources[]" type="checkbox" value="meta_keywords" {if in_array('meta_keywords',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_meta_keywords|escape}</label>
<label><input name="sources[]" type="checkbox" value="shop_name" {if in_array('shop_name',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_shop_name|escape}</label>
<label><input name="sources[]" type="checkbox" value="language" {if in_array('language',$aa.ai_assistant_sources)}checked{/if}> {$btr->ai_assistant_language|escape}</label>
</div></fieldset>
<fieldset><legend>{$btr->ai_assistant_templates|escape} · {$current_language->name|escape}</legend>
<label>{$btr->ai_assistant_system|escape}<textarea class="form-control" rows="3" name="ai_system_message" data-default="{$aa_defaults.ai_system_message|escape}">{$aa.ai_system_message|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_system_message">{$btr->ai_assistant_restore|escape}</button>
<details><summary>{$btr->ai_assistant_product|escape}</summary>
<small>{literal}{$product} {$category} {$brand} {$category_path} {$features} {$variants} {$sku} {$price} {$currency} {$annotation} {$description} {$meta_title} {$meta_description} {$meta_keywords} {$shop_name} {$language}{/literal}</small>
<label>{$btr->ai_assistant_annotation|escape}<textarea class="form-control" rows="3" name="ai_product_annotation_template" data-default="{$aa_defaults.ai_product_annotation_template|escape}">{$aa.ai_product_annotation_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_product_annotation_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_description|escape}<textarea class="form-control" rows="3" name="ai_product_description_template" data-default="{$aa_defaults.ai_product_description_template|escape}">{$aa.ai_product_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_product_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_title|escape}<textarea class="form-control" rows="3" name="ai_product_title_template" data-default="{$aa_defaults.ai_product_title_template|escape}">{$aa.ai_product_title_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_product_title_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_description|escape}<textarea class="form-control" rows="3" name="ai_product_meta_description_template" data-default="{$aa_defaults.ai_product_meta_description_template|escape}">{$aa.ai_product_meta_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_product_meta_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_keywords|escape}<textarea class="form-control" rows="3" name="ai_product_keywords_template" data-default="{$aa_defaults.ai_product_keywords_template|escape}">{$aa.ai_product_keywords_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_product_keywords_template">{$btr->ai_assistant_restore|escape}</button>
</details>
<details><summary>{$btr->ai_assistant_category|escape}</summary>
<small>{literal}{$category} {$category_path} {$annotation} {$description} {$meta_title} {$meta_description} {$meta_keywords} {$shop_name} {$language}{/literal}</small>
<label>{$btr->ai_assistant_annotation|escape}<textarea class="form-control" rows="3" name="ai_category_annotation_template" data-default="{$aa_defaults.ai_category_annotation_template|escape}">{$aa.ai_category_annotation_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_category_annotation_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_description|escape}<textarea class="form-control" rows="3" name="ai_category_description_template" data-default="{$aa_defaults.ai_category_description_template|escape}">{$aa.ai_category_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_category_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_title|escape}<textarea class="form-control" rows="3" name="ai_category_title_template" data-default="{$aa_defaults.ai_category_title_template|escape}">{$aa.ai_category_title_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_category_title_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_description|escape}<textarea class="form-control" rows="3" name="ai_category_meta_description_template" data-default="{$aa_defaults.ai_category_meta_description_template|escape}">{$aa.ai_category_meta_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_category_meta_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_keywords|escape}<textarea class="form-control" rows="3" name="ai_category_keywords_template" data-default="{$aa_defaults.ai_category_keywords_template|escape}">{$aa.ai_category_keywords_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_category_keywords_template">{$btr->ai_assistant_restore|escape}</button>
</details>
<details><summary>{$btr->ai_assistant_brand|escape}</summary>
<small>{literal}{$brand} {$annotation} {$description} {$meta_title} {$meta_description} {$meta_keywords} {$shop_name} {$language}{/literal}</small>
<label>{$btr->ai_assistant_annotation|escape}<textarea class="form-control" rows="3" name="ai_brand_annotation_template" data-default="{$aa_defaults.ai_brand_annotation_template|escape}">{$aa.ai_brand_annotation_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_brand_annotation_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_description|escape}<textarea class="form-control" rows="3" name="ai_brand_description_template" data-default="{$aa_defaults.ai_brand_description_template|escape}">{$aa.ai_brand_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_brand_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_title|escape}<textarea class="form-control" rows="3" name="ai_brand_title_template" data-default="{$aa_defaults.ai_brand_title_template|escape}">{$aa.ai_brand_title_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_brand_title_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_description|escape}<textarea class="form-control" rows="3" name="ai_brand_meta_description_template" data-default="{$aa_defaults.ai_brand_meta_description_template|escape}">{$aa.ai_brand_meta_description_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_brand_meta_description_template">{$btr->ai_assistant_restore|escape}</button>
<label>{$btr->ai_assistant_meta_keywords|escape}<textarea class="form-control" rows="3" name="ai_brand_keywords_template" data-default="{$aa_defaults.ai_brand_keywords_template|escape}">{$aa.ai_brand_keywords_template|escape}</textarea></label>
<button type="button" class="btn btn-link" data-reset="ai_brand_keywords_template">{$btr->ai_assistant_restore|escape}</button>
</details>
</fieldset>
<footer><button type="button" class="btn btn-primary" data-op="save">{$btr->ai_assistant_save|escape}</button> <span role="status"></span></footer>
</form>
<script src="{$rootUrl|escape}/Okay/Modules/OkayCMS/AiAssistant/Backend/design/js/settings.js"></script>
