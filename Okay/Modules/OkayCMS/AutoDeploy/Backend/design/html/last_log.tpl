<a href="#last_deploy_log" class="fn_fancybox_button">Лог последней сборки проекта</a>
<div style="display:none;">
    <div id="last_deploy_log" class="ad_log_box">
        <div class="fn_ad_tabs ad_tabs"></div>
        <pre class="fn_ad_log_text ad_log"></pre>
    </div>
</div>
<div style="display:none;">
    <div id="deploy_conflicts_dynamic"></div>
</div>
<style>
{literal}
    .ad_log_box{width:1100px;max-width:100%}
    .ad_tabs{display:flex;gap:2px;overflow-x:auto;overflow-y:hidden;scrollbar-width:thin}
    .ad_tab{display:flex;align-items:center;gap:8px;flex:none;padding:7px 10px 7px 14px;font-size:13px;white-space:nowrap;cursor:pointer;color:#607d8b;background:#f3f5f6;border:1px solid #d9dee2;border-bottom:0;border-radius:6px 6px 0 0}
    .ad_tab.active{color:#263238;font-weight:600;background:#fff}
    .ad_tab_close{width:18px;height:18px;font-style:normal;font-size:16px;line-height:17px;text-align:center;border-radius:50%;color:#90a4ae}
    .ad_tab_close:hover{color:#263238;background:#e0e4e7}
    .ad_log{height:calc(100vh - 190px);min-height:300px;margin:0;padding:12px;overflow:auto;font-family:monospace;font-size:12px;line-height:1.45;white-space:pre-wrap;word-break:break-word;background:#fff;border:1px solid #d9dee2;border-radius:0 0 6px 6px}
{/literal}
</style>
<script>
    window.adSessionId = '{$smarty.session.id}';
</script>
<script>
{literal}
    (function () {
        var url = 'index.php?controller=OkayCMS.AutoDeploy.AutoDeployAdmin@',
            entries = [],
            active = null,
            follow = false,
            loading = false,
            timer = null;

        function render() {
            var $tabs = $('.fn_ad_tabs').empty(), $log = $('.fn_ad_log_text'), current = null;

            $.each(entries, function (i, entry) {
                if (entry.id === active) { current = entry; }
                $('<span class="ad_tab">').toggleClass('active', entry.id === active).data('id', entry.id)
                    .text(entry.id).append($('<i class="ad_tab_close">').text('×')).appendTo($tabs);
            });

            $log.text(current ? current.text.replace(/\x1b\[[0-9;]*m/g, '') : '');
            if (follow) { $log.scrollTop($log[0].scrollHeight); }
        }

        function load(done) {
            if (loading) { return; }
            loading = true;
            $.post(url + 'getLog', {session_id: window.adSessionId}, function (data) {
                loading = false;
                entries = (data && data.entries) || [];
                if (follow || !entries.some(function (e) { return e.id === active; })) {
                    active = entries.length ? entries[0].id : null;
                }
                render();
                if (done) { done(); }
            }, 'json').fail(function () { loading = false; });
        }

        $(document).off('click.adFancybox').on('click.adFancybox', '.fn_fancybox_button', function (e) {
            e.preventDefault();
            var src = $(this).attr('href');
            if (src === '#last_deploy_log') {
                follow = false;
                load();
            }
            $.fancybox.open({src: src, type: 'inline', touch: false});
        });

        $(document).on('click', '.ad_tab', function () {
            follow = false;
            active = $(this).data('id');
            render();
        });

        $(document).on('click', '.ad_tab_close', function (e) {
            e.stopPropagation();
            var id = $(this).closest('.ad_tab').data('id');
            $.post(url + 'closeLog', {id: id, session_id: window.adSessionId});
            entries = entries.filter(function (entry) { return entry.id !== id; });
            if (!entries.length) { $.fancybox.close(true); }
            if (active === id) { active = entries.length ? entries[0].id : null; }
            render();
        });

        window.adRunUpdate = function (done) {
            if (window.adRunning) { return; }
            window.adRunning = true;
            follow = true;
            active = null;
            entries = [];
            render();
            $.fancybox.open({src: '#last_deploy_log', type: 'inline', touch: false});
            timer = setInterval(load, 1000);

            function finish(data) {
                clearInterval(timer);
                window.adRunning = false;
                loading = false;
                load(function () {
                    follow = false;
                    if (data && data.dialog) {
                        $.fancybox.close(true);
                        $('#deploy_conflicts_dynamic').html(data.dialog);
                        $.fancybox.open({src: '#deploy_conflicts_dynamic', type: 'inline', touch: false});
                    } else if (data) {
                        $('.fn_ad_open_conflicts').closest('.alert').remove();
                    }
                });
                if (done) { done(); }
            }

            $.post(url + 'updateProject', {update: 1, ajax: 1, session_id: window.adSessionId}, finish, 'json')
                .fail(function () { finish(null); });
        };

        $(document).on('click', '.fn_ad_run_update', function (e) {
            e.preventDefault();
            window.adRunUpdate();
        });

        $(document).on('click', '.fn_ad_take_repo', function () {
            var $btn = $(this),
                $box = $btn.closest('.fn_ad_conflicts_box'),
                $res = $box.find('.fn_ad_result');

            $btn.prop('disabled', true);
            $res.text('...');

            $.post(url + 'takeRepositoryVersion', {
                keep_copies: $box.find('.fn_ad_keep_copies').is(':checked') ? 1 : 0,
                session_id: window.adSessionId
            }, function (data) {
                $btn.prop('disabled', false);
                if (!data || data.error || !data.ok) { $res.text((data && data.error) || 'не удалось'); return; }
                $.fancybox.close(true);
                window.adRunUpdate();
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                $res.text('ошибка запроса');
            });
        });
    })();
{/literal}
</script>
