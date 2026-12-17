{if in_array('auto_deploy', $manager->permissions) && in_array('auto_deploy_run', $manager->permissions) && $settings->deploy_build_channel && $settings->deploy_build_channel != 'local' && $settings->deploy_show_header_button|default:1}
    <div class="admin_switches admin_switches_deploy">
        <button type="button" class="btn_admin fn_ad_run_update" title="{$settings->deploy_last_time|escape}">
            {$btr->auto_deploy_header_update|escape} · {$settings->deploy_build_channel|escape}
            <span class="fn_ad_status"></span>
        </button>
    </div>
{/if}
