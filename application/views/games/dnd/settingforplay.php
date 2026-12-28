<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pre-Game Settings Component for AI D&D Adventure
 * ตำแหน่ง: application/views/games/dnd/settingforplay.php
 * ให้ Host กำหนด 1) เนื้อเรื่อง/ฉาก และ 2) เป้าหมายหลักของภารกิจ ก่อนกดเริ่มเกม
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

    <div class="mb-2">
        <label class="form-label small text-warning fw-bold">2. เป้าหมายหลัก (Win Goal)</label>
        <select id="dndGoalPreset" class="form-select dnd-input-dark mb-2" onchange="pushDndLobbySettings()">
            <option value="boss">🐉 ปราบบอสใหญ่ของเรื่อง</option>
            <option value="artifact">💎 ตามหาอัญมณีโบราณ 3 ชิ้น</option>
            <option value="escape">🏃 หนีออกจากพื้นที่อันตรายให้รอด</option>
            <option value="rescue">🛡️ ช่วยเหลือตัวประกันให้ปลอดภัย</option>
        </select>
        <input type="text" id="dndGoalCustom" class="form-control dnd-input-dark" placeholder="หรือพิมพ์เป้าหมายเอง..." onchange="pushDndLobbySettings()">
    </div>

    <div class="small text-muted mt-3">
        <i class="fas fa-robot text-info me-1"></i> ส่วนที่เหลือ AI Dungeon Master จะดำเนินเรื่องตามผลทอยเต๋า d20 ของทุกคน (รองรับ 1–15 คน)
    </div>
</div>

<script>
window.getPreGameSettings = function() {
    return {
        story_preset: $('#dndStoryPreset').val() || 'dungeon',
        story_custom: ($('#dndStoryCustom').val() || '').trim(),
        goal_preset:  $('#dndGoalPreset').val() || 'boss',
        goal_custom:  ($('#dndGoalCustom').val() || '').trim()
    };
};

function pushDndLobbySettings() {
    if (typeof isHost !== 'undefined' && !isHost) return;
    $.post('<?= base_url('player/update_lobby_settings/') ?>' + CURRENT_ROOM_ID, {
        settings: window.getPreGameSettings()
    });
}

window.syncPreGameSettingsFromLobby = function(lobby, hostFlag) {
    $('#dndSettingRoleBadge').text(hostFlag ? '👑 คุณเป็น Host' : '👀 ดูการตั้งค่า');
    $('#dndStoryPreset, #dndStoryCustom, #dndGoalPreset, #dndGoalCustom').prop('disabled', !hostFlag);

    if (!hostFlag && lobby && lobby.settings) {
        if (lobby.settings.story_preset) $('#dndStoryPreset').val(lobby.settings.story_preset);
        if (lobby.settings.story_custom !== undefined) $('#dndStoryCustom').val(lobby.settings.story_custom);
        if (lobby.settings.goal_preset) $('#dndGoalPreset').val(lobby.settings.goal_preset);
        if (lobby.settings.goal_custom !== undefined) $('#dndGoalCustom').val(lobby.settings.goal_custom);
    }
};
</script>
