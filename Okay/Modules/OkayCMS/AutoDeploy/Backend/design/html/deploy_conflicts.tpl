<div class="fn_ad_conflicts_box ad_dialog">
    <style>
    {literal}
        .ad_dialog{min-width:480px;max-width:680px;color:#263238}
        .ad_title{margin:0 0 6px;font-size:18px;font-weight:600;line-height:1.3;color:#263238}
        .ad_title--next{margin-top:22px;padding-top:18px;border-top:1px solid #e6e9ec}
        .ad_text{margin:0 0 12px;line-height:1.5;color:#607d8b}
        .ad_note{margin:0 0 12px;padding:8px 12px;border-radius:4px;background:#fff8e1;color:#8a6d1d;line-height:1.4}
        .ad_details{margin:0 0 10px}
        .ad_details summary{cursor:pointer;font-weight:600;padding:4px 0}
        .ad_commits{max-height:170px;overflow:auto;margin:6px 0 0;padding:0;list-style:none;font-size:13px;border:1px solid #eceff1;border-radius:4px}
        .ad_commits li{padding:5px 10px;line-height:1.35;border-bottom:1px solid #f3f5f6;word-break:break-word}
        .ad_commits li:last-child{border-bottom:0}
        .ad_hash{display:inline-block;margin-right:8px;font-family:monospace;color:#90a4ae}
        .ad_files{margin:0 0 14px;padding:0;list-style:none;max-height:240px;overflow:auto}
        .ad_files li{display:flex;align-items:center;padding:6px 0;border-bottom:1px solid #f3f5f6}
        .ad_check{display:flex;align-items:center;margin:0;cursor:pointer;font-weight:400}
        .ad_check .okay_ckeckbox{flex:none;margin:0 10px 0 0}
        .ad_check .okay_ckeckbox::before{margin-right:0}
        .ad_path{flex:1;min-width:0;word-break:break-all;font-family:monospace;font-size:13px}
        .ad_actions{display:flex;flex-direction:column;align-items:flex-start;gap:12px;margin-top:18px;padding-top:16px;border-top:1px solid #e6e9ec}
        .ad_buttons{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px}
        @media (max-width:600px){.ad_dialog{min-width:0}}
    {/literal}
    </style>
    {if $adDiverged.diverged}
        <h5 class="ad_title">Сервер разошёлся с origin/{$adDiverged.branch|escape}</h5>
        <p class="ad_text">На сервере есть коммиты, которых нет в репозитории.</p>

        {if $adDiverged.all_same}
            <p class="ad_note">Все {$adDiverged.same} коммитов уже есть в репозитории под другими хэшами: похоже, историю переписали.</p>
        {/if}

        {if $adDiverged.local}
            <details class="ad_details"{if !$adDiverged.all_same} open{/if}>
                <summary>Только на сервере: {$adDiverged.local|@count}</summary>
                <ul class="ad_commits">
                    {foreach $adDiverged.local as $adCommit}<li><span class="ad_hash">{$adCommit.hash|escape}</span>{$adCommit.subject|escape}</li>{/foreach}
                </ul>
            </details>
        {/if}

        {if $adDiverged.remote}
            <details class="ad_details"{if !$adDiverged.all_same} open{/if}>
                <summary>Только в репозитории: {$adDiverged.remote|@count}</summary>
                <ul class="ad_commits">
                    {foreach $adDiverged.remote as $adCommit}<li><span class="ad_hash">{$adCommit.hash|escape}</span>{$adCommit.subject|escape}</li>{/foreach}
                </ul>
            </details>
        {/if}
    {/if}

    {if $adConflicts.untracked || $adConflicts.modified}
        <h5 class="ad_title{if $adDiverged.diverged} ad_title--next{/if}">Файлы мешают обновлению</h5>
        <p class="ad_text">Обновление хочет записать эти файлы, но на сервере они отличаются от версии в обновлении. Git сам их не затирает.</p>

        <ul class="ad_files">
            {foreach $adConflicts.untracked as $adFile}
                <li><span class="ad_path">{$adFile|escape}</span></li>
            {/foreach}
            {foreach $adConflicts.modified as $adFile}
                <li><span class="ad_path">{$adFile|escape}</span></li>
            {/foreach}
        </ul>
    {/if}

    <div class="ad_actions">
        <span class="ad_text">Сервер будет приведён к состоянию репозитория, а обновление запустится заново.</span>
        {if ($adDiverged.diverged && $adDiverged.local) || $adConflicts.untracked || $adConflicts.modified}
            <label class="ad_check"><input type="checkbox" class="hidden_check fn_ad_keep_copies"><span class="okay_ckeckbox"></span><span>Сохранить копии{if $adDiverged.diverged && $adDiverged.local} коммитов сервера (ветка autodeploy-backup){/if}{if $adDiverged.diverged && $adDiverged.local && ($adConflicts.untracked || $adConflicts.modified)} и{/if}{if $adConflicts.untracked || $adConflicts.modified} файлов (tmp/conflicts_…){/if}</span></label>
        {/if}
        <div class="ad_buttons">
            <button type="button" class="btn btn_small btn_blue fn_ad_take_repo">Взять версию из репозитория</button>
            <span class="fn_ad_result text_muted"></span>
        </div>
    </div>
</div>
