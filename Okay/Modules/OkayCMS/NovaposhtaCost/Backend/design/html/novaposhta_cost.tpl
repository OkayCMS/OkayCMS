{$meta_title = $btr->settings_np scope=global}

<style>
    @media (min-width: 1200px) and (max-width: 1400px) {
        .col-xxl-6{
            width: 100%;
        }
    }
</style>

{*Название страницы*}
<div class="row">
    <div class="col-lg-12 col-md-12">
        <div class="heading_page">{$btr->settings_np|escape}</div>
    </div>
</div>

{*Вывод успешных сообщений*}
{if $message_success}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="alert alert--center alert--icon alert--success">
                <div class="alert__content">
                    <div class="alert__title">
                        {if $message_success == 'saved'}
                        {$btr->general_settings_saved|escape}
                        {/if}
                    </div>
                </div>
                {if $smarty.get.return}
                <a class="alert__button" href="{$smarty.get.return}">
                    {include file='svg_icon.tpl' svgId='return'}
                    <span>{$btr->general_back|escape}</span>
                </a>
                {/if}
            </div>
        </div>
    </div>
{/if}

<div class="row d_flex">
    <div class="col-lg-12 col-md-12">
        <div class="alert alert--icon">
            <div class="alert__content">
                <div class="alert__title">{$btr->alert_description|escape}</div>
                <p>{$btr->settings_np__description|escape}</p>
            </div>
        </div>
    </div>
</div>

{if $settings->np_api_key_error}
    <div class="row d_flex">
        <div class="col-lg-12 col-md-12">
            <div class="alert alert--center alert--icon alert--error">
                <div class="alert__content">
                    <div class="alert__title">
                        {$btr->np_api_key_error|escape}
                    </div>
                    <p>{$settings->np_api_key_error|escape}</p>
                </div>
            </div>
        </div>
    </div>
{/if}

{if !$uah_currency}
    <div class="row d_flex">
        <div class="col-lg-12 col-md-12">
            <div class="alert alert--center alert--icon alert--error">
                <div class="alert__content">
                    <div class="alert__title">
                        {$btr->np_uah_currency_not_exists|escape}
                    </div>
                    <p>{$btr->np_uah_currency_not_exists_text|escape}</p>
                </div>
            </div>
        </div>
    </div>
{/if}

{*Главная форма страницы*}
<form method="post" enctype="multipart/form-data">
    <input type=hidden name="session_id" value="{$smarty.session.id}">

    <div class="row row--xxl">
        <div class="col-lg-6 col-md-12 pr-0">
            <div class="boxed fn_toggle_wrap">
                <div class="heading_box">
                    {$btr->settings_np_options|escape}
                </div>
                {*Параметры элемента*}
                <div class="toggle_body_wrap on fn_card" >
                    <div class="row">
                        <div class="col-xxl-6 col-lg-6 col-md-12">
                            <div class="heading_label">
                                <a href="https://my.novaposhta.ua/settings/index#apikeys" target="_blank">{$btr->settings_np_key}</a>
                                <i class="fn_tooltips" title='{$btr->tooltip_settings_np_api}'>
                                    {include file='svg_icon.tpl' svgId='icon_tooltips'}
                                </i>
                            </div>
                            <div class="mb-1">
                                <input type="text" name="newpost_key" value="{$settings->newpost_key|escape}" class="form-control">
                            </div>
                        </div>
                        <div class="col-xxl-6 col-lg-6 col-md-12">
                            <div class="heading_label heading_label--required">
                                <span>{$btr->settings_np_city}</span>
                                <i class="fn_tooltips" title='{$btr->tooltip_settings_np_city}'>
                                    {include file='svg_icon.tpl' svgId='icon_tooltips'}
                                </i>
                            </div>
                            <div class="mb-1">
                                <input type="text" class="fn_newpost_city_name form-control" name="newpost_city_name" value="{$settings->newpost_city|newpost_city}">
                                <input type="hidden" name="newpost_city" value="{$settings->newpost_city|escape}">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12">
                            <div class="heading_label heading_label--required">
                                <span>{$btr->settings_np_weight}</span>
                                <i class="fn_tooltips" title='{$btr->tooltip_settings_np_weight}'>
                                    {include file='svg_icon.tpl' svgId='icon_tooltips'}
                                </i>
                            </div>
                            <div class="mb-1">
                                <input type="number" name="newpost_weight" value="{$settings->newpost_weight|escape}" required min="0.1" max="1000" step="0.1" class="form-control">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12">
                            <div class="heading_label">{$btr->settings_np_volume}
                                <i class="fn_tooltips" title='{$btr->tooltip_settings_np_volume}'>
                                    {include file='svg_icon.tpl' svgId='icon_tooltips'}
                                </i>
                            </div>
                            <div class="mb-1">
                                <input type="number" name="newpost_volume" value="{$settings->newpost_volume|escape}" min="0.001" max="1000" step="any" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12 col-md-12 mt-1">
                            <div class="activity_of_switch_item">
                                <div class="okay_switch okay_switch--nowrap clearfix">
                                    <label class="switch switch-default mr-1">
                                        <input class="switch-input" name="newpost_use_volume" value='1' type="checkbox" {if $settings->newpost_use_volume}checked=""{/if}/>
                                        <span class="switch-label"></span>
                                        <span class="switch-handle"></span>
                                    </label>
                                    <label class="switch_label mr-0">{$btr->settings_np_include_volume}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-12 col-md-12 mt-2">
                            <div class="activity_of_switch_item">
                                <div class="okay_switch okay_switch--nowrap clearfix">
                                    <label class="switch switch-default mr-1">
                                        <input class="switch-input" name="newpost_use_assessed_value" value='1' type="checkbox" {if $settings->newpost_use_assessed_value}checked=""{/if}/>
                                        <span class="switch-label"></span>
                                        <span class="switch-handle"></span>
                                    </label>
                                    <label class="switch_label mr-0">{$btr->settings_np_include_assessed}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 mt-2">
                            <div class="heading_label">{$btr->np_popular_cities_count|escape}</div>
                            <div class="mb-1">
                                <input type="number" name="np_popular_cities_count" value="{$settings->np_popular_cities_count|default:5|escape}" min="0" max="15" step="1" class="form-control">
                            </div>
                            <small class="text-muted">{$btr->np_popular_cities_count_description}</small>
                        </div>
                        <div class="col-lg-12 col-md-12 mt-1">
                            <div class="heading_box">
                                {$btr->np_delivery_types_head|escape}
                            </div>
                            <div class="variants_wrapper fn_card">
                                <div class="okay_list variants_list scrollbar-variant">
                                    <div class="okay_list_body sortable delivery_types_list_add">
                                        {foreach $deliveryTypes as $key => $deliveryType}
                                            <div class="okay_list_body_item variants_list_item delivery_types_list_item">
                                                <div class="okay_list_row ">
                                                    <div class="okay_list_boding variants_item_drag">
                                                        <div class="heading_label"></div>
                                                        <div class="move_zone">
                                                            {include file='svg_icon.tpl' svgId='drag_vertical'}
                                                        </div>
                                                    </div>
                                                    <div class="okay_list_boding">
                                                        <div class="heading_label">{$btr->general_option_name|escape}</div>
                                                        <input name="delivery_types[id][{$key}]" type="hidden" value="{$deliveryType->id|escape}" />
                                                        <input class="variant_input" name="delivery_types[name][{$key}]" type="text" value="{$deliveryType->name|escape}" />
                                                    </div>
                                                    <div class="okay_list_boding">
                                                        {foreach $warehousesTypesDTO as $warehouseKey => $warehouseTypesDTO}
                                                            <div>
                                                                <input id="delivery_type_{$key}_{$warehouseKey}" type="checkbox" name="delivery_types[warehouses_type_refs][{$key}][]" value="{$warehouseTypesDTO->getTypeRef()|escape}"{if in_array($warehouseTypesDTO->getTypeRef(), $deliveryType->warehouses_type_refs)} checked{/if}>
                                                                <label for="delivery_type_{$key}_{$warehouseKey}">
                                                                    {if $manager->lang == 'ru'}
                                                                        {$warehouseTypesDTO->getNameRu()|escape}
                                                                    {else}
                                                                        {$warehouseTypesDTO->getName()|escape}
                                                                    {/if}
                                                                    {if isset($countWarehousesByTypes[$warehouseTypesDTO->getTypeRef()])}
                                                                        ({$countWarehousesByTypes[$warehouseTypesDTO->getTypeRef()]})
                                                                    {else}
                                                                        (0)
                                                                    {/if}
                                                                </label>
                                                            </div>
                                                        {/foreach}
                                                    </div>
                                                    <div class="okay_list_boding okay_list_close remove_variant">
                                                        <button data-hint="{$btr->np_delete_delivery_type|escape}" type="button" class="btn_close fn_remove_delivery_type hint-bottom-right-t-info-s-small-mobile  hint-anim">
                                                            {include file='svg_icon.tpl' svgId='delete'}
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        {/foreach}
                                        <div class="okay_list_body_item variants_list_item delivery_types_list_item fn_new_delivery_type hidden">
                                            <div class="okay_list_row ">
                                                <div class="okay_list_boding variants_item_drag">
                                                    <div class="heading_label"></div>
                                                    <div class="move_zone">
                                                        {include file='svg_icon.tpl' svgId='drag_vertical'}
                                                    </div>
                                                </div>
                                                <div class="okay_list_boding">
                                                    <div class="heading_label">{$btr->general_option_name|escape}</div>
                                                    <input name="" class="fn_field_id" type="hidden" value="" />
                                                    <input class="variant_input fn_field_name" name="" type="text" value="" />
                                                </div>
                                                <div class="okay_list_boding">
                                                    {foreach $warehousesTypesDTO as $key => $warehouseTypesDTO}
                                                        <div>
                                                            <input type="checkbox" class="fn_type_checkbox" name="" value="{$warehouseTypesDTO->getTypeRef()|escape}" data-key="{$key}">
                                                            <label class="fn_type_label">
                                                                {if $manager->lang == 'ru'}
                                                                    {$warehouseTypesDTO->getNameRu()|escape}
                                                                {else}
                                                                    {$warehouseTypesDTO->getName()|escape}
                                                                {/if}
                                                                {if isset($countWarehousesByTypes[$warehouseTypesDTO->getTypeRef()])}
                                                                    ({$countWarehousesByTypes[$warehouseTypesDTO->getTypeRef()]})
                                                                {else}
                                                                    (0)
                                                                {/if}
                                                            </label>
                                                        </div>
                                                    {/foreach}
                                                </div>
                                                <div class="okay_list_boding okay_list_close remove_variant">
                                                    <button data-hint="{$btr->np_delete_delivery_type|escape}" type="button" class="btn_close fn_remove_delivery_type hint-bottom-right-t-info-s-small-mobile  hint-anim">
                                                        {include file='svg_icon.tpl' svgId='delete'}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box_btn_heading mt-1">
                                    <button type="button" class="btn btn_mini btn-secondary fn_add_delivery_type">
                                        {include file='svg_icon.tpl' svgId='plus'}
                                        <span>{$btr->np_add_delivery_type|escape}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-12 col-md-12 mt-1">
                            <button type="submit" class="btn btn_small btn_blue float-md-right">
                                {include file='svg_icon.tpl' svgId='checked'}
                                <span>{$btr->general_apply|escape}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-md-12">
            <div class="boxed">
                <div class="heading_box">
                    {$btr->np_warehouses_data_info}
                </div>
                <div class="">

                    {if $settings->np_last_update_warehouses_date}
                    <div class="text_green text_600">
                        <div class="mb-1">
                            {$btr->settings_np_update_date}
                            <strong class="fn_np_last_update">{$last_update_date|date} {$last_update_date|time}</strong>
                        </div>
                    </div>
                    {/if}

                    <div class="mt-2 mb-2 fn_np_cron_status" data-url="/backend/index.php?controller=OkayCMS.NovaposhtaCost.NovaposhtaCostAdmin@getCronProgress">
                        <div class="fn_np_cron_progress" style="display: none;">
                            <p class="mb-0 fn_np_cron_progress_title"></p>
                            <progress class="progress progress-xs progress-info fn_np_cron_progress_bar" max="100"></progress>
                            <div class="fn_np_cron_progress_detail"></div>
                        </div>
                    </div>

                    <div class="mt-2 mb-2">
                        <p class="mt-2 mb-2">{$btr->settings_np_update_label}</p>
                        <div class="flex_np_update">
                            <div class="flex_np_update__btn">
                                <button type="button" class="btn btn_small btn-warning fn_np_start_update"
                                        data-url="/backend/index.php?controller=OkayCMS.NovaposhtaCost.NovaposhtaCostAdmin@startUpdate"
                                        data-text="{$btr->np_update_cache_now|escape}"
                                        data-busy_text="{$btr->np_update_cache_running|escape}">
                                    {$btr->np_update_cache_now|escape}
                                </button>
                            </div>
                        </div>
                        <div class="mt-1 fn_np_start_message" style="display: none;"></div>
                    </div>

                    <div class="mt-2 mb-2">
                        <div class="heading_label">{$btr->np_auto_update_title|escape}</div>
                        <div class="mt-1" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0 15px;">
                            <div style="flex: 0 0 130px;">
                                <div class="heading_label" style="white-space: nowrap;">{$btr->np_auto_update_days|escape}</div>
                                <div class="mb-1">
                                    <input type="number" name="np_auto_update_days" value="{$settings->np_auto_update_days|default:1|escape}" min="1" max="31" step="1" class="form-control fn_np_days">
                                </div>
                            </div>
                            <div style="flex: 0 0 150px;">
                                <div class="heading_label" style="white-space: nowrap;">{$btr->np_auto_update_time|escape}</div>
                                <div class="mb-1">
                                    <input type="time" name="np_auto_update_time" value="{$settings->np_auto_update_time|default:'00:00'|escape}" step="60" class="form-control fn_np_time" autocomplete="off">
                                </div>
                            </div>
                            <div style="flex: 1 1 240px; min-width: 0;">
                                <div class="heading_label" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{$btr->np_php_path_title|escape}</div>
                                <div class="mb-1">
                                    <input type="text" name="np_php_path" value="{$np_php_path|escape}" class="form-control fn_np_php" placeholder="{$np_php_detected|escape}" data-auto="{$np_php_auto|escape}" data-script="{$np_run_script|escape}" autocomplete="off" spellcheck="false">
                                </div>
                            </div>
                        </div>
                        <p class="mt-1 mb-0">{$btr->np_php_path_note}</p>
                        <p class="mt-1 mb-0">{$btr->np_auto_update_note}</p>
                    </div>

                    <div class="alert alert--icon alert--warning mt-2 mb-0">
                        <div class="alert__content" style="line-height: 1.4">
                            <div class="alert__title">{$btr->np_cron_update_cache_title}</div>
                            {$btr->np_cron_update_cache_1}
                            <div class="mt-1 mb-1"><a href="" class="fn_clipboard fn_np_cron_command hint-bottom-middle-t-info-s-small-mobile" data-command="{$np_run_command|escape}" data-hint="Click to copy" data-hint-copied="✔ Copied to clipboard" style="word-break: break-all;">{$np_cron_command|escape}</a></div>
                            {$btr->np_cron_update_cache_2}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12 col-md-12">
            <div class="boxed fn_toggle_wrap">
                <div class="toggle_body_wrap on fn_card">
                    <div class="heading_box">{$btr->payment_np_cash_on_delivery_type}</div>
                    <div class="okay_list products_list fn_sort_list">
                        {*Шапка таблицы*}
                        <div class="okay_list_head">
                            <div class="okay_list_boding okay_list_drag"></div>
                            <div class="okay_list_heading okay_list_photo">{$btr->general_photo|escape}</div>
                            <div class="okay_list_heading okay_list_brands_name">{$btr->payment_np_payment_method_name|escape}</div>
                            <div class="okay_list_heading okay_list_close"></div>
                            <div class="okay_list_heading okay_list_setting"></div>
                            <div class="okay_list_heading okay_list_status" style="width: 200px;">{$btr->payment_np_cash_on_delivery|escape}</div>
                        </div>
                        <div class="okay_list_body sort_extended">
                            {foreach $payment_methods as $payment_method}
                                <div class="fn_step-1 fn_row okay_list_body_item fn_sort_item">
                                    <div class="okay_list_row ">
                                        <div class="okay_list_boding okay_list_drag"></div>
                                        <div class="okay_list_boding okay_list_photo">
                                            {if $payment_method->image}
                                                <img src="{$payment_method->image|resize:55:55:false:$config->resized_payments_dir}" alt="" /></a>
                                            {else}
                                                <img height="55" width="55" src="design/images/no_image.png"/>
                                            {/if}
                                        </div>
                                        <div class="okay_list_boding okay_list_brands_name">
                                            {$payment_method->name|escape}
                                        </div>
                                        <div class="okay_list_boding okay_list_close"></div>
                                        <div class="okay_list_setting"></div>

                                        <div class="okay_list_boding okay_list_status" style="width: 200px;">
                                            <label class="switch switch-default ">
                                                <input class="switch-input fn_ajax_action {if $payment_method->novaposhta_cost__cash_on_delivery}fn_active_class{/if}" data-controller="payment" data-action="novaposhta_cost__cash_on_delivery" data-id="{$payment_method->id}" name="novaposhta_cost__cash_on_delivery" value="1" type="checkbox"  {if $payment_method->novaposhta_cost__cash_on_delivery}checked=""{/if}/>
                                                <span class="switch-label"></span>
                                                <span class="switch-handle"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            {/foreach}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="{$rootUrl}/backend/design/js/autocomplete/jquery.autocomplete-min.js"></script>
{literal}
<script>
    sclipboard();

    (function () {
        function npNormalizeTime(value) {
            var digits = String(value).replace(/\D/g, '').slice(0, 4);
            if (!digits.length) {
                return '00:00';
            }
            var h, m;
            if (digits.length <= 2) {
                h = parseInt(digits, 10);
                m = 0;
            } else if (digits.length === 3) {
                h = parseInt(digits.charAt(0), 10);
                m = parseInt(digits.slice(1), 10);
            } else {
                h = parseInt(digits.slice(0, 2), 10);
                m = parseInt(digits.slice(2), 10);
            }
            h = Math.min(h, 23);
            m = Math.min(m, 59);
            return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
        }

        function npQuote(value) {
            return /^[\w@%+=:,.\/\\-]+$/.test(value) ? value : "'" + value.replace(/'/g, "'\\''") + "'";
        }

        function npRunCommand() {
            var $php = $('.fn_np_php');
            var custom = $.trim($php.val()).replace(/[\x00-\x1F\x7F]/g, '');
            return (custom ? npQuote(custom) : $php.data('auto')) + ' ' + $php.data('script');
        }

        function npUpdateCronLine() {
            var $line = $('.fn_np_cron_command');
            var parts = npNormalizeTime($('.fn_np_time').val()).split(':');
            var days = Math.min(Math.max(parseInt($('.fn_np_days').val(), 10) || 1, 1), 31);
            var command = npRunCommand();
            $line.data('command', command).attr('data-command', command);
            $line.text(parseInt(parts[1], 10) + ' ' + parseInt(parts[0], 10) + ' ' + (days > 1 ? '*/' + days : '*') + ' * * ' + command);
        }
        $(document).on('input change blur', '.fn_np_time, .fn_np_days, .fn_np_php', npUpdateCronLine);

        $(document).on('click', '.fn_np_time', function () {
            try {
                this.showPicker();
            } catch (e) {}
        });

        $(document).on('submit', 'form', function () {
            $(this).find('.fn_np_time').each(function () {
                this.value = npNormalizeTime(this.value);
            });
        });
    })();

    $( ".fn_newpost_city_name" ).devbridgeAutocomplete( {
        serviceUrl: okay.router['OkayCMS_NovaposhtaCost_find_city'],
        minChars: 1,
        maxHeight: 320,
        noCache: true,
        onSelect: function(suggestion) {
            $('[name="newpost_city"]').val(suggestion.data.ref)
        },
        formatResult: function(suggestion, currentValue) {
            var reEscape = new RegExp( '(\\' + ['/', '.', '*', '+', '?', '|', '(', ')', '[', ']', '{', '}', '\\'].join( '|\\' ) + ')', 'g' );
            var pattern = '(' + currentValue.replace( reEscape, '\\$1' ) + ')';
            return "<span>" + suggestion.value.replace( new RegExp( pattern, 'gi' ), '<strong>$1<\/strong>' ) + "<\/span>";
        }
    } );

    (function () {
        const $block = $('.fn_np_cron_status');
        const $box = $block.find('.fn_np_cron_progress');
        const $title = $block.find('.fn_np_cron_progress_title');
        const $bar = $block.find('.fn_np_cron_progress_bar');
        const $detail = $block.find('.fn_np_cron_progress_detail');

        function poll() {
            $.ajax({
                url: $block.data('url'),
                dataType: 'json',
                cache: false,
                success: function (data) {
                    npSetBusy(starting || !!(data && data.busy));
                    if (!data || data.kind === 'none' || !data.title) {
                        $box.hide();
                        return;
                    }
                    if (data.kind === 'done') {
                        if (data.updated_text) {
                            $('.fn_np_last_update').text(data.updated_text);
                        }
                        $box.hide();
                        return;
                    }
                    $title.text(data.title);
                    $detail.text(data.detail || '');
                    $detail.toggleClass('alert alert--error', data.kind === 'error' || data.kind === 'stalled');
                    if (data.kind === 'running' || data.kind === 'stalled' || data.kind === 'starting') {
                        if (data.percent === null || typeof data.percent === 'undefined') {
                            $bar.removeAttr('value');
                        } else {
                            $bar.attr('value', data.percent);
                        }
                        $bar.show();
                    } else {
                        $bar.hide();
                    }
                    $box.show();
                }
            });
        }

        const $startBtn = $('.fn_np_start_update');
        const $startMsg = $('.fn_np_start_message');
        function npSetBusy(busy) {
            $startBtn.prop('disabled', busy).text(busy ? $startBtn.data('busy_text') : $startBtn.data('text'));
        }

        let starting = false;
        $startBtn.on('click', function () {
            starting = true;
            npSetBusy(true);
            $startMsg.hide();
            $.ajax({
                url: $startBtn.data('url'),
                dataType: 'json',
                cache: false,
                success: function (data) {
                    $startMsg.text(data.message).toggleClass('text_warning', data.error).show();
                },
                complete: function () {
                    starting = false;
                    poll();
                }
            });
        });

        poll();
        setInterval(poll, 3000);
    })();

    $(document).on('click', '.fn_remove_delivery_type', function () {
        $(this).closest('.delivery_types_list_item').fadeOut(200).remove();
    });

    // Додавання типу доставки
    let delivery_type = $('.fn_new_delivery_type').clone(false).removeClass('hidden');
    let lastDeliveryTypeIndex = {/literal}{$deliveryTypes|count}{literal};
    $(".fn_new_delivery_type").remove();
    $(document).on('click', '.fn_add_delivery_type', function () {
        let delivery_type_clone = delivery_type.clone(true);
        delivery_type_clone.removeClass('hidden').removeClass('fn_new_delivery_type');
        delivery_type_clone.find('.fn_field_id').prop('name', 'delivery_types[id][' + lastDeliveryTypeIndex + ']')
        delivery_type_clone.find('.fn_field_name').prop('name', 'delivery_types[name][' + lastDeliveryTypeIndex + ']')
        delivery_type_clone.find('.fn_type_checkbox').each(function () {

            let parent = $(this).parent();
            let key = $(this).data('key');
            $(this).prop(
                'name',
                'delivery_types[warehouses_type_refs][' + lastDeliveryTypeIndex + '][]'
            ).prop(
                'id',
                'delivery_type_' + lastDeliveryTypeIndex + '_' + key
            );
            parent.find('.fn_type_label').prop(
                'for',
                'delivery_type_' + lastDeliveryTypeIndex + '_' + key
            );
        });

        $(".delivery_types_list_add").append(delivery_type_clone);
        lastDeliveryTypeIndex++;
        return false;
    });

</script>
{/literal}
