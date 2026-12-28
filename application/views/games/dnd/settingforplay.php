<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pre-Game Settings Component for AI D&D Adventure
 * ตำแหน่ง: application/views/games/dnd/settingforplay.php
 * ให้ Host กำหนด: 1) เนื้อเรื่อง 2) เป้าหมายหลัก 3) ระบบ AI & โมเดล (พร้อมตรวจ Local AI / Gemini Quota)
 */
?>
<style>
    .dnd-pregame-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(168, 85, 247, 0.25);
        border-radius: 20px;
        padding: 1.35rem;
        backdrop-filter: blur(16px);
        color: #e2e8f0;
        position: relative;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.35);
    }
    .dnd-pregame-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #9333ea, #ec4899, #6366f1);
    }
    .dnd-input-dark {
        background: rgba(15, 23, 42, 0.75) !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        color: #fff !important;
        border-radius: 10px !important;
        font-size: 0.88rem;
    }
    .ai-provider-pills {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 6px;
    }
    .btn-ai-pill {
        border: 1.5px solid rgba(255, 255, 255, 0.14);
        background: rgba(15, 23, 42, 0.7);
        color: #cbd5e1;
        border-radius: 10px;
        padding: 0.45rem 0.35rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        text-align: center;
    }
    .btn-ai-pill.active[data-provider="gemini"] {
        background: rgba(99, 102, 241, 0.3);
        border-color: #818cf8;
        color: #fff;
    }
    .btn-ai-pill.active[data-provider="ollama"] {
        background: rgba(16, 185, 129, 0.28);
        border-color: #34d399;
        color: #fff;
    }
    .btn-ai-pill.active[data-provider="opencode"] {
        background: rgba(245, 158, 11, 0.28);
        border-color: #fbbf24;
        color: #fff;
    }
    .btn-ai-pill.active[data-provider="offline"] {
        background: rgba(148, 163, 184, 0.25);
        border-color: #94a3b8;
        color: #fff;
    }
    .btn-ai-pill:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
</style>

<div class="dnd-pregame-card">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-white border-opacity-10">
        <h5 class="mb-0 text-white fw-bold" style="font-size: 1.02rem;">
            <i class="fas fa-dragon text-warning me-2"></i>ตั้งค่าเนื้อเรื่อง D&amp;D
        </h5>
        <span class="badge bg-purple bg-opacity-25 text-light border border-light border-opacity-25" id="dndSettingRoleBadge">Host ตั้งค่า</span>
    </div>

    <div class="mb-3">
        <label class="form-label small text-info fw-bold">1. เลือกฉาก / เนื้อเรื่อง</label>
        <select id="dndStoryPreset" class="form-select dnd-input-dark mb-2" onchange="pushDndLobbySettings()">
            <option value="dungeon">🏰 ดันเจี้ยนต้องสาปใต้ปราสาท</option>
            <option value="vampire">🦇 คฤหาสน์แวมไพร์คืนพระจันทร์แดง</option>
            <option value="island">🏝️ เกาะร้างปริศนาและสัตว์ประหลาด</option>
            <option value="scifi">🚀 สถานีอวกาศร้างที่ AI คลุ้มคลั่ง</option>
        </select>
        <input type="text" id="dndStoryCustom" class="form-control dnd-input-dark" placeholder="หรือพิมพ์ฉากที่อยากเล่นเอง..." onchange="pushDndLobbySettings()">
    </div>

    <div class="mb-3">
        <label class="form-label small text-warning fw-bold">2. เป้าหมายหลัก (Win Goal)</label>
        <select id="dndGoalPreset" class="form-select dnd-input-dark mb-2" onchange="pushDndLobbySettings()">
            <option value="boss">🐉 ปราบบอสใหญ่ของเรื่อง</option>
            <option value="artifact">💎 ตามหาอัญมณีโบราณ 3 ชิ้น</option>
            <option value="escape">🏃 หนีออกจากพื้นที่อันตรายให้รอด</option>
            <option value="rescue">🛡️ ช่วยเหลือตัวประกันให้ปลอดภัย</option>
        </select>
        <input type="text" id="dndGoalCustom" class="form-control dnd-input-dark" placeholder="หรือพิมพ์เป้าหมายเอง..." onchange="pushDndLobbySettings()">
    </div>

    <div class="mb-2 pt-2 border-top border-white border-opacity-10">
        <label class="form-label small text-success fw-bold mb-2">3. เลือกระบบ AI และโมเดล (หัวห้อง)</label>
        <div class="ai-provider-pills mb-2">
            <button type="button" class="btn-ai-pill active" data-provider="gemini" onclick="selectDndAiProvider('gemini')">☁️ Gemini</button>
            <button type="button" class="btn-ai-pill" data-provider="ollama" onclick="selectDndAiProvider('ollama')">💻 Local AI</button>
            <button type="button" class="btn-ai-pill" data-provider="opencode" onclick="selectDndAiProvider('opencode')">⚡ OpenCode</button>
            <button type="button" class="btn-ai-pill" data-provider="offline" onclick="selectDndAiProvider('offline')">🎲 Offline</button>
        </div>

        <select id="dndAiModelSelect" class="form-select dnd-input-dark mb-2" onchange="pushDndLobbySettings()">
            <option value="gemini-3.5-flash-lite">gemini-3.5-flash-lite</option>
        </select>

        <div id="dndAiStatusBadge" class="small px-2 py-1 rounded-2" style="background: rgba(15,23,42,0.7); border: 1px solid rgba(255,255,255,0.1); color: #94a3b8;">
            <i class="fas fa-circle-info me-1"></i> กำลังโหลดสถานะ AI...
        </div>
    </div>
</div>

<script>
let dndAiCatalog = {
    provider: 'gemini',
    gemini_model: 'gemini-3.5-flash-lite',
    gemini_models: ['gemini-3.5-flash-lite'],
    ollama_model: 'qwen3:4b',
    ollama_models: ['qwen3:4b'],
    opencode_model: 'opencode/big-pickle',
    opencode_models: ['opencode/big-pickle']
};
let selectedAiProvider = 'gemini';

function renderDndModelDropdown(provider, preferredModel) {
    const sel = $('#dndAiModelSelect');
    if (provider === 'offline') {
        sel.html('<option value="offline">Offline Story Engine (ไม่ใช้ Token)</option>').prop('disabled', true);
        return;
    }
    const list = (provider === 'ollama')
        ? (dndAiCatalog.ollama_models || ['qwen3:4b'])
        : ((provider === 'opencode')
            ? (dndAiCatalog.opencode_models || ['opencode/big-pickle'])
            : (dndAiCatalog.gemini_models || ['gemini-3.5-flash-lite']));

    const defModel = preferredModel || (provider === 'ollama' ? dndAiCatalog.ollama_model : (provider === 'opencode' ? dndAiCatalog.opencode_model : dndAiCatalog.gemini_model));
    let html = '';
    list.forEach(m => {
        const selected = (m === defModel) ? 'selected' : '';
        html += `<option value="${escapeHtml(m)}" ${selected}>${escapeHtml(m)}</option>`;
    });
    sel.html(html);
    if (typeof isHost !== 'undefined') {
        sel.prop('disabled', !isHost);
    }
}

function setAiPillActive(provider) {
    selectedAiProvider = provider;
    $('.btn-ai-pill').removeClass('active');
    $(`.btn-ai-pill[data-provider="${provider}"]`).addClass('active');
}

function selectDndAiProvider(provider) {
    if (typeof isHost !== 'undefined' && !isHost) return;
    setAiPillActive(provider);
    renderDndModelDropdown(provider);

    const badge = $('#dndAiStatusBadge');
    badge.css({ color: '#38bdf8', borderColor: 'rgba(56,189,248,0.4)' }).html('<i class="fas fa-spinner fa-spin me-1"></i> กำลังตรวจสอบการเชื่อมต่อ...');

    $.get('<?= base_url('dnd/check_ai_status') ?>', { provider: provider }, function(res) {
        if (provider === 'ollama' || provider === 'opencode') {
            const label = (provider === 'opencode') ? 'OpenCode' : 'Local AI';
            if (!res || !res.ok) {
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: label + ' ไม่สามารถเชื่อมต่อได้',
                        message: 'ระบบบังคับสลับไปใช้ Gemini AI อัตโนมัติ',
                        position: 'topRight',
                        timeout: 4000
                    });
                }
                setAiPillActive('gemini');
                renderDndModelDropdown('gemini');
                checkGeminiAfterFallback(label);
                pushDndLobbySettings();
                return;
            }
            if (provider === 'ollama' && Array.isArray(res.live_models) && res.live_models.length > 0) {
                dndAiCatalog.ollama_models = res.live_models;
                renderDndModelDropdown('ollama', dndAiCatalog.ollama_model);
            }
            badge.css({ color: '#34d399', borderColor: 'rgba(52,211,153,0.4)' }).html('<i class="fas fa-check-circle me-1"></i> ' + escapeHtml(res.message));
            pushDndLobbySettings();
        } else if (provider === 'gemini') {
            showGeminiStatus(res);
            pushDndLobbySettings();
        } else {
            badge.css({ color: '#cbd5e1', borderColor: 'rgba(148,163,184,0.4)' }).html('<i class="fas fa-dice me-1"></i> ' + escapeHtml(res.message));
            pushDndLobbySettings();
        }
    }, 'json');
}

function checkGeminiAfterFallback(label = 'Local AI') {
    $.get('<?= base_url('dnd/check_ai_status') ?>', { provider: 'gemini' }, function(gres) {
        showGeminiStatus(gres, '❌ ' + label + ' เชื่อมต่อไม่ได้ → บังคับใช้ Gemini: ');
    }, 'json');
}

function showGeminiStatus(res, prefix = '') {
    const badge = $('#dndAiStatusBadge');
    if (res && res.ok) {
        badge.css({ color: '#a5b4fc', borderColor: 'rgba(129,140,248,0.4)' }).html('<i class="fas fa-check-circle me-1"></i> ' + escapeHtml(prefix + res.message));
    } else {
        const msg = (res && res.message) ? res.message : 'Gemini ไม่พร้อมใช้งาน';
        badge.css({ color: '#fbbf24', borderColor: 'rgba(245,158,11,0.5)' }).html('<i class="fas fa-exclamation-triangle me-1"></i> ' + escapeHtml(prefix + msg));
        if (res && res.code === 'gemini_quota_exceeded' && typeof iziToast !== 'undefined') {
            iziToast.warning({ title: 'Gemini หมดโควตา', message: msg, position: 'topRight', timeout: 4000 });
        }
    }
}

window.getPreGameSettings = function() {
    return {
        story_preset: $('#dndStoryPreset').val() || 'dungeon',
        story_custom: ($('#dndStoryCustom').val() || '').trim(),
        goal_preset:  $('#dndGoalPreset').val() || 'boss',
        goal_custom:  ($('#dndGoalCustom').val() || '').trim(),
        ai_provider:  selectedAiProvider,
        ai_model:     $('#dndAiModelSelect').val() || ''
    };
};

// กระตุ้นทดสอบ AI จริง 1 ครั้งก่อนกดเริ่มเกม (ถ้า Token หมดจะติดแจ้งให้เปลี่ยนโมเดล)
window.beforeHostStartGame = function() {
    const prov = selectedAiProvider || 'gemini';
    const mod  = $('#dndAiModelSelect').val() || '';
    if (prov === 'offline') {
        return Promise.resolve(true);
    }

    const badge = $('#dndAiStatusBadge');
    badge.css({ color: '#38bdf8', borderColor: 'rgba(56,189,248,0.5)' }).html(
        '<i class="fas fa-spinner fa-spin me-1"></i> กำลังกระตุ้นตรวจสอบ Token ของ ' + escapeHtml(mod || prov) + '...'
    );

    return new Promise(function(resolve) {
        $.post('<?= base_url('dnd/preflight_check') ?>', { provider: prov, model: mod }, function(res) {
            if (res && res.ok) {
                badge.css({ color: '#34d399', borderColor: 'rgba(52,211,153,0.4)' }).html(
                    '<i class="fas fa-check-circle me-1"></i> ' + escapeHtml(res.message)
                );
                resolve(true);
            } else {
                const msg = (res && res.message) ? res.message : 'โมเดลนี้ไม่สามารถใช้งานได้ กรุณาเปลี่ยนโมเดล';
                badge.css({ color: '#f87171', borderColor: 'rgba(239,68,68,0.6)' }).html(
                    '<i class="fas fa-ban me-1"></i> ' + escapeHtml(msg)
                );
                if (typeof iziToast !== 'undefined') {
                    iziToast.error({
                        title: (res && res.code === 'quota_exceeded') ? 'Token / โควตาหมด!' : 'ไม่สามารถเริ่มเกมได้',
                        message: msg,
                        position: 'center',
                        timeout: 5500
                    });
                } else {
                    alert(msg);
                }
                resolve(false);
            }
        }, 'json').fail(function() {
            resolve(false);
        });
    });
};

function pushDndLobbySettings() {
    if (typeof isHost !== 'undefined' && !isHost) return;
    $.post('<?= base_url('player/update_lobby_settings/') ?>' + CURRENT_ROOM_ID, {
        settings: window.getPreGameSettings()
    });
}

window.syncPreGameSettingsFromLobby = function(lobby, hostFlag) {
    $('#dndSettingRoleBadge').text(hostFlag ? '👑 คุณเป็น Host' : '👀 ดูการตั้งค่า');
    $('#dndStoryPreset, #dndStoryCustom, #dndGoalPreset, #dndGoalCustom, .btn-ai-pill').prop('disabled', !hostFlag);
    if (selectedAiProvider !== 'offline') {
        $('#dndAiModelSelect').prop('disabled', !hostFlag);
    }

    if (!hostFlag && lobby && lobby.settings) {
        if (lobby.settings.story_preset) $('#dndStoryPreset').val(lobby.settings.story_preset);
        if (lobby.settings.story_custom !== undefined) $('#dndStoryCustom').val(lobby.settings.story_custom);
        if (lobby.settings.goal_preset) $('#dndGoalPreset').val(lobby.settings.goal_preset);
        if (lobby.settings.goal_custom !== undefined) $('#dndGoalCustom').val(lobby.settings.goal_custom);
        if (lobby.settings.ai_provider) {
            setAiPillActive(lobby.settings.ai_provider);
            renderDndModelDropdown(lobby.settings.ai_provider, lobby.settings.ai_model || '');
        }
    }
};

$(document).ready(function() {
    $.get('<?= base_url('dnd/ai_options') ?>', function(opt) {
        if (opt) {
            dndAiCatalog = opt;
            const initProv = opt.provider || 'gemini';
            setAiPillActive(initProv);
            renderDndModelDropdown(initProv);
            $.get('<?= base_url('dnd/check_ai_status') ?>', { provider: initProv }, function(st) {
                if ((initProv === 'ollama' || initProv === 'opencode') && (!st || !st.ok)) {
                    setAiPillActive('gemini');
                    renderDndModelDropdown('gemini');
                    checkGeminiAfterFallback(initProv === 'opencode' ? 'OpenCode' : 'Local AI');
                } else if (initProv === 'gemini') {
                    showGeminiStatus(st);
                } else if (st) {
                    $('#dndAiStatusBadge').html('<i class="fas fa-check-circle me-1"></i> ' + escapeHtml(st.message));
                }
            }, 'json');
        }
    }, 'json');
});
</script>
