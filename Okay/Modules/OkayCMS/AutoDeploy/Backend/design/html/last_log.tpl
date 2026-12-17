{if in_array('auto_deploy', $manager->permissions)}
<button type="button" class="btn fn_ad_open">{$btr->auto_deploy_logs|escape}</button>
<div id="last_deploy_log" style="display:none;width:900px;max-width:95vw" data-session="{$smarty.session.id|escape}"
    data-initial="{$settings->deploy_status|escape}"
    data-success="{$btr->auto_deploy_success|escape}"
    data-failed="{$btr->auto_deploy_failed|escape}"
    data-running="{$btr->auto_deploy_running|escape}"
    data-busy="{$btr->auto_deploy_busy|escape}"
    data-conflict="{$btr->auto_deploy_conflict|escape}"
    data-denied="{$btr->auto_deploy_denied|escape}">
    <strong class="fn_ad_status"></strong>
    <div class="ad_tabs"></div>
    <pre style="max-height:60vh;overflow:auto;white-space:pre-wrap"></pre>
    {include file='deploy_conflicts.tpl'}
    {if in_array('auto_deploy_run', $manager->permissions)}
        <button type="button" class="btn fn_ad_remove">{$btr->auto_deploy_remove|escape}</button>
    {/if}
</div>
{literal}
<style>.ad_tabs .active{font-weight:bold;background:#cef}.ad_tabs button{margin:3px;border:0;padding:6px}</style>
<script>
$(function () {
    var box = $('#last_deploy_log'), log = box.find('pre'), tabs = box.find('.ad_tabs');
    var active = '', offset = 0, token = '', running = false, generation = 0;
    function status(key) {
        $('.fn_ad_status').text(box.attr('data-' + key) || '');
    }
    function request(action, data) {
        data.session_id = box.attr('data-session');
        return $.post('index.php?controller=OkayCMS.AutoDeploy.AutoDeployAdmin@' + action, data, null, 'json');
    }
    function select(id) {
        generation++;
        active = id;
        offset = 0;
        log.empty();
        box.find('.fn_ad_force').hide();
        load();
    }
    function load() {
        var seq = ++generation;
        request('getLog', {id: active, offset: offset}).done(function (data) {
            if (seq !== generation) { return; }
            if (!data.ids) { status('failed'); return; }
            if (running && data.ids.length && active !== data.ids[0]) { select(data.ids[0]); return; }
            if (active !== data.id) { log.empty(); }
            active = data.id;
            offset = data.offset;
            tabs.empty();
            data.ids.forEach(function (id) {
                $('<button type="button" class="ad_tab">').text(id).toggleClass('active', id === active)
                    .on('click', function () { if (!running) { select(id); } }).appendTo(tabs);
            });
            log.append(document.createTextNode(data.text));
            if (running || data.text) { log.scrollTop(log[0].scrollHeight); }
            var match = log.text().match(/^CONFIRM ([a-f0-9]{40,64})$/m);
            token = match ? match[1] : '';
            box.find('.fn_ad_force').toggle(!!token && !running && active === data.ids[0] && data.status === 'conflict');
            if (data.more || running || (data.status === 'running' && box.is(':visible'))) {
                setTimeout(function () { if (seq === generation) { load(); } }, data.more ? 0 : 1000);
            }
        }).fail(function () { status('failed'); });
    }
    function openLog() {
        if (!box.is(':visible')) { $.fancybox.open({src: '#last_deploy_log', type: 'inline'}); }
        select('');
    }
    function run(confirmToken) {
        if (running) { return; }
        running = true;
        status('running');
        openLog();
        request('updateProject', {update: 1, confirm: confirmToken}).done(function (result) {
            running = false;
            status(result.status || 'failed');
            select(result.id || '');
        }).fail(function () { running = false; status('failed'); });
    }
    status(box.attr('data-initial'));
    $(document).on('click', '.fn_ad_open', openLog);
    $(document).on('click', '.fn_ad_run_update', function (e) { e.preventDefault(); run(''); });
    box.find('.fn_ad_force').on('click', function () {
        if (token && window.confirm($(this).attr('data-confirm'))) { run(token); }
    });
    box.find('.fn_ad_remove').on('click', function () {
        if (!running && active) { request('closeLog', {id: active}).done(function () { select(''); }); }
    });
});
</script>
{/literal}
{/if}
