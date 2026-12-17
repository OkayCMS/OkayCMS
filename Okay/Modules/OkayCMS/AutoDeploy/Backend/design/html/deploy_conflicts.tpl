{if in_array('auto_deploy_force', $manager->permissions) && in_array('auto_deploy_run', $manager->permissions)}
    <button type="button" class="btn btn-warning fn_ad_force" style="display:none"
        data-confirm="{$btr->auto_deploy_confirm|escape}">{$btr->auto_deploy_replace|escape}</button>
{/if}
