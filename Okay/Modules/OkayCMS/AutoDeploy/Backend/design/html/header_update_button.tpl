{if $settings->deploy_build_channel && $settings->deploy_build_channel != 'local' && $settings->deploy_show_header_button|default:1}
    <div class="admin_switches admin_switches_deploy">
        <div class="box_adswitch">
            <a class="btn_admin fn_ad_header_update hint-bottom-middle-t-info-s-small-mobile hint-anim"
               href="javascript:;"
               data-hint="{$btr->auto_deploy_header_update|default:'Обновить проект'|escape} ({$settings->deploy_build_channel|escape}){if $settings->deploy_last_time} — {$btr->auto_deploy_header_last|default:'последнее'|escape}: {$settings->deploy_last_time|escape}{/if}"
               data-running="{$btr->auto_deploy_header_running|default:'Обновление…'|escape}">
                {include file='svg_icon.tpl' svgId='refresh_icon'}
                <span class="fn_ad_header_label hidden-md-down">{$btr->auto_deploy_header_update|default:'Обновить проект'|escape}</span>
            </a>
        </div>
    </div>

    <script>
        $(document).on('click', '.fn_ad_header_update', function (e) {
            e.preventDefault();
            if (window.adRunning) { return; }

            var $label = $(this).find('.fn_ad_header_label');
            var idle = $label.text();
            $label.text($(this).data('running'));

            window.adRunUpdate(function () {
                $label.text(idle);
            });
        });
    </script>
{/if}
