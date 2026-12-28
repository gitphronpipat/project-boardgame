<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$room_id  = isset($room_id) ? $room_id : '';
$username = isset($username) ? $username : '';
$classes  = isset($classes) ? $classes : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<?php $this->load->view('player/components/game_head', ['title' => $title]); ?>
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: radial-gradient(circle at top, #1e1035 0%, #0f172a 60%, #090d16 100%);
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        .dnd-container {
            width: 100%;
            max-width: 1120px;
            margin: 1rem auto;
            padding: 0 0.85rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .dnd-card {
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(168, 85, 247, 0.25);
            border-radius: 16px;
            padding: 1rem 1.15rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
        }
        .dnd-party-strip {
            display: flex;
            gap: 0.6rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 4px;
            scrollbar-width: thin;
        }
        .dnd-member-pill {
            min-width: 150px;
            flex-shrink: 0;
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.55rem 0.75rem;
        }
        .dnd-member-pill.is-me {
            border-color: #a855f7;
            box-shadow: 0 0 12px rgba(168, 85, 247, 0.3);
        }
        .dnd-member-pill.is-ko {
            opacity: 0.5;
            border-color: #ef4444;
        }
        .story-narrative {
            font-size: 1.05rem;
            line-height: 1.7;
            color: #f8fafc;
            background: rgba(147, 51, 234, 0.1);
            border-left: 4px solid #a855f7;
            padding: 0.9rem 1rem;
            border-radius: 10px;
        }
        .choice-btn {
            text-align: left;
            background: rgba(30, 41, 59, 0.9);
            border: 1px solid rgba(129, 140, 248, 0.3);
            color: #f1f5f9;
            padding: 0.7rem 0.9rem;
            border-radius: 12px;
            width: 100%;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        @media (hover: hover) {
            .choice-btn:hover:not(:disabled) {
                background: rgba(147, 51, 234, 0.28);
                border-color: #c084fc;
                transform: translateY(-1px);
            }
        }
        .dnd-log-box {
            max-height: 165px;
            overflow-y: auto;
            font-size: 0.85rem;
            color: #cbd5e1;
        }
        @media (max-width: 576px) {
            .dnd-container { padding: 0 0.5rem 1rem; gap: 0.65rem; }
            .dnd-card { padding: 0.75rem 0.85rem; border-radius: 14px; }
            .story-narrative { font-size: 0.95rem; padding: 0.7rem 0.85rem; }
            .dnd-member-pill { min-width: 132px; padding: 0.45rem 0.6rem; }
        }
    </style>
</head>
<body>

<?php $this->load->view('player/components/navbar', [
    'nav_mode'   => 'in_game',
    'game_name'  => 'AI D&D Adventure',
    'room_id'    => $room_id,
    'leave_url'  => base_url('dnd/leave/' . $room_id),
    'user_stats' => isset($user_stats) ? $user_stats : null,
]); ?>

<div class="dnd-container">
    <!-- Top Quest HUD -->
    <div class="dnd-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <span class="badge bg-purple bg-opacity-75 me-1" style="background:#7e22ce !important;">รอบที่ <span id="dndRound">1</span></span>
                <span class="badge bg-warning text-dark me-1">DC <span id="dndDc">11</span></span>
                <span class="badge bg-info text-dark" id="dndAiBadge">AI: <?= htmlspecialchars(strtoupper($ai_provider)) ?></span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-info rounded-pill d-none" id="btnSwitchAiModal" data-bs-toggle="modal" data-bs-target="#dndSwitchAiModal">
                    <i class="fas fa-robot me-1"></i>เปลี่ยน AI/โมเดล
                </button>
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill" data-bs-toggle="modal" data-bs-target="#dndRoleModal">
                    <i class="fas fa-user-shield me-1"></i>เปลี่ยนบทบาท
                </button>
            </div>
        </div>
        <div class="small text-info mb-1"><strong>ฉาก:</strong> <span id="dndStoryTheme">-</span></div>
        <div class="small text-warning mb-2"><strong>เป้าหมาย:</strong> <span id="dndGoalText">-</span></div>
        <div class="d-flex justify-content-between small mb-1">
            <span>ความคืบหน้าภารกิจ</span>
            <strong id="dndProgressText">0%</strong>
        </div>
        <div class="progress" style="height: 10px; background: rgba(255,255,255,0.1); border-radius: 10px;">
            <div id="dndProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%;"></div>
        </div>
        <div id="dndAiNoticeAlert" class="alert alert-warning py-2 px-3 mt-2 mb-0 small d-none"></div>
    </div>

    <!-- Party Strip (1-15 Players) -->
    <div class="dnd-party-strip" id="dndPartyStrip"></div>

    <!-- Main Story & Choices -->
    <div class="dnd-card">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 text-white fw-bold"><i class="fas fa-book-open text-warning me-2"></i>เหตุการณ์ปัจจุบัน (DM)</h6>
            <span class="small text-muted" id="dndReadyCounter">ส่งการกระทำแล้ว 0/1 คน</span>
        </div>
        <div class="story-narrative mb-3" id="dndNarrative">กำลังโหลดเนื้อเรื่อง...</div>

        <!-- My Action / Roll Status -->
        <div id="dndMyRollBox" class="alert alert-success py-2 px-3 d-none mb-3 small"></div>

        <!-- Choices -->
        <div id="dndChoicesArea" class="row g-2 mb-3"></div>

        <!-- Custom Action Input -->
        <div class="input-group mb-3" id="dndCustomActionWrap">
            <input type="text" id="dndCustomInput" class="form-control bg-dark text-white border-secondary" placeholder="หรือพิมพ์การกระทำอิสระของคุณเอง (เช่น ลอบเข้าไปเปิดหีบสมบัติ)...">
            <button class="btn btn-primary px-3" type="button" id="btnSubmitCustom" onclick="submitDndAction($('#dndCustomInput').val())">
                <i class="fas fa-dice-d20 me-1"></i>ทอยเต๋า
            </button>
        </div>

        <!-- Host Controls -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-white border-opacity-10">
            <div id="dndStatusHint" class="small text-muted">เลือกตัวเลือกหรือพิมพ์การกระทำเพื่อทอยเต๋า d20</div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-warning fw-bold rounded-pill px-4 d-none" id="btnResolveRound" onclick="resolveDndRound()">
                    <i class="fas fa-wand-magic-sparkles me-1"></i>ให้ AI ดำเนินเรื่องรอบนี้
                </button>
                <button type="button" class="btn btn-success fw-bold rounded-pill px-4 d-none" id="btnRematchDnd" onclick="rematchDnd()">
                    <i class="fas fa-redo me-1"></i>ผจญภัยรอบใหม่
                </button>
            </div>
        </div>
    </div>

    <!-- Adventure Log -->
    <div class="dnd-card">
        <h6 class="text-white small fw-bold mb-2"><i class="fas fa-scroll text-info me-1"></i>บันทึกการผจญภัย</h6>
        <div class="dnd-log-box" id="dndHistoryBox"></div>
    </div>
</div>

<!-- Role Picker Modal -->
<div class="modal fade modal-dark" id="dndRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-hat-wizard text-warning me-2"></i>เลือกบทบาทของคุณ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <?php foreach ($classes as $r_key => $cls): ?>
                    <div class="col-12 col-sm-6">
                        <button type="button" class="btn btn-outline-light w-100 text-start p-2 h-100" onclick="chooseDndRole('<?= $r_key ?>')">
                            <div class="fw-bold"><?= $cls['icon'] ?> <?= htmlspecialchars($cls['name']) ?></div>
                            <div class="small text-info">HP <?= $cls['max_hp'] ?> | <?= $cls['stat'] ?> +<?= $cls['bonus'] ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($cls['desc']) ?></div>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Switch AI / Model Modal (Host Only) -->
<div class="modal fade modal-dark" id="dndSwitchAiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-robot text-info me-2"></i>เปลี่ยนระบบ AI / โมเดลกลางเกม</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small text-white fw-bold">เลือกผู้ให้บริการ AI</label>
                    <select id="switchAiProvider" class="form-select bg-dark text-white border-secondary" onchange="populateSwitchAiModels()">
                        <option value="gemini">☁️ Gemini AI (Cloud)</option>
                        <option value="ollama">💻 Local AI (Ollama)</option>
                        <option value="opencode">⚡ OpenCode (ทางอ้อม)</option>
                        <option value="offline">🎲 Offline Story (ไม่ใช้ Token)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-white fw-bold">เลือกโมเดล</label>
                    <select id="switchAiModel" class="form-select bg-dark text-white border-secondary"></select>
                </div>
                <div id="switchAiFeedback" class="alert d-none small mb-0"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
                <button type="button" class="btn btn-info btn-sm fw-bold" id="btnConfirmSwitchAi" onclick="confirmSwitchAi()">
                    <i class="fas fa-check me-1"></i>ตรวจสอบ Token &amp; เปลี่ยนทันที
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const DND_ROOM_ID = '<?= $room_id ?>';
const DND_USER    = '<?= $username ?>';
let dndWatcher = null;
let hasShownEndPopup = false;

function fetchDndState() {
    $.get('<?= base_url('dnd/get_state/') ?>' + DND_ROOM_ID, function(room) {
        if (!room || room.status === 'closed') {
            if (dndWatcher) dndWatcher.stop();
            window.location.href = '<?= base_url('player') ?>';
            return;
        }
        renderDndRoom(room);
    }, 'json');
}

function renderDndRoom(room) {
    $('#dndRound').text(room.round || 1);
    $('#dndDc').text(room.current_dc || 11);
    $('#dndStoryTheme').text(room.story_theme || '-');
    $('#dndGoalText').text(room.goal_objective || '-');
    $('#dndNarrative').text(room.narrative || '');

    const prov = (room.last_provider && room.last_provider !== 'system' ? room.last_provider : (room.active_ai_provider || 'gemini')).toUpperCase();
    const mod  = room.ai_model || room.active_ai_model || '';
    $('#dndAiBadge').text('AI: ' + prov + (mod && prov !== 'OFFLINE' ? ' (' + mod + ')' : ''));

    if (room.last_ai_notice) {
        $('#dndAiNoticeAlert').removeClass('d-none').html('<i class="fas fa-exclamation-triangle me-1"></i> ' + escapeHtml(room.last_ai_notice));
    } else {
        $('#dndAiNoticeAlert').addClass('d-none');
    }

    const prog = Math.min(100, Math.max(0, parseInt(room.quest_progress || 0)));
    $('#dndProgressText').text(prog + '%');
    $('#dndProgressBar').css('width', prog + '%');

    const party = room.party || {};
    const actions = room.round_actions || {};
    const players = room.players || Object.keys(party);

    let readyCount = 0;
    let stripHtml = '';
    players.forEach(p => {
        const m = party[p] || { icon: '🎲', role_name: 'นักผจญภัย', hp: 20, max_hp: 20, items: [] };
        const acted = actions[p];
        if (acted) readyCount++;
        const isMe = (p === DND_USER);
        const isKo = (parseInt(m.hp) <= 0);
        const hpPct = Math.max(0, Math.min(100, Math.round((m.hp / Math.max(1, m.max_hp)) * 100)));
        stripHtml += `
        <div class="dnd-member-pill ${isMe ? 'is-me' : ''} ${isKo ? 'is-ko' : ''}">
            <div class="d-flex justify-content-between align-items-center">
                <strong class="small text-truncate" style="max-width:95px;">${m.icon || '🎲'} ${escapeHtml(p)}</strong>
                ${acted ? '<span class="badge bg-success" style="font-size:10px;">🎲 ' + acted.roll.total + '</span>' : '<span class="badge bg-secondary" style="font-size:10px;">รอ</span>'}
            </div>
            <div class="text-muted" style="font-size:11px;">${escapeHtml(m.role_name || '')}</div>
            <div class="progress mt-1" style="height:5px; background:rgba(255,255,255,0.12);">
                <div class="progress-bar ${hpPct > 40 ? 'bg-success' : 'bg-danger'}" style="width:${hpPct}%"></div>
            </div>
            <div style="font-size:10px;" class="text-light mt-1">HP ${m.hp}/${m.max_hp}</div>
        </div>`;
    });
    $('#dndPartyStrip').html(stripHtml);
    $('#dndReadyCounter').text(`ส่งการกระทำแล้ว ${readyCount}/${players.length} คน`);

    const myAction = actions[DND_USER];
    if (myAction) {
        const r = myAction.roll || {};
        $('#dndMyRollBox').removeClass('d-none').html(
            `🎲 คุณเลือก: <strong>${escapeHtml(myAction.action)}</strong> | ผลทอย d20: <strong>${r.raw} + ${r.bonus} = ${r.total}</strong> (DC ${room.current_dc})`
        );
    } else {
        $('#dndMyRollBox').addClass('d-none');
    }

    const isPlaying = (room.status === 'playing');
    const isHost = (room.host === DND_USER);

    let choicesHtml = '';
    if (isPlaying && Array.isArray(room.choices)) {
        room.choices.forEach(c => {
            choicesHtml += `
            <div class="col-12 col-md-6">
                <button type="button" class="choice-btn" onclick="submitDndAction(${JSON.stringify(c)})">
                    <span>${escapeHtml(c)}</span>
                    <i class="fas fa-dice-d20 text-warning"></i>
                </button>
            </div>`;
        });
    }
    $('#dndChoicesArea').html(choicesHtml);
    $('#dndCustomActionWrap').toggleClass('d-none', !isPlaying);

    $('#btnResolveRound').toggleClass('d-none', !(isPlaying && isHost));
    $('#btnRematchDnd').toggleClass('d-none', !(!isPlaying && isHost));
    $('#btnSwitchAiModal').toggleClass('d-none', !isHost);

    if (!isPlaying) {
        $('#dndStatusHint').html(room.status === 'won'
            ? '<span class="text-success fw-bold">🎉 ภารกิจสำเร็จ 100%! ปาร์ตี้คว้าชัยชนะ!</span>'
            : '<span class="text-danger fw-bold">💀 ปาร์ตี้พ่ายแพ้ในการผจญภัยรอบนี้</span>');
        if (!hasShownEndPopup && typeof iziToast !== 'undefined') {
            hasShownEndPopup = true;
            iziToast.show({
                theme: 'dark',
                class: 'big-popup ' + (room.status === 'won' ? 'big-popup-win' : 'big-popup-lose'),
                icon: room.status === 'won' ? 'fas fa-trophy' : 'fas fa-skull-crossbones',
                title: room.status === 'won' ? 'ภารกิจสำเร็จ!' : 'ปาร์ตี้พ่ายแพ้!',
                message: room.status === 'won' ? 'ปาร์ตี้บรรลุเป้าหมาย 100% แล้ว!' : 'สมาชิกปาร์ตี้หมดพลังชีวิตทั้งหมด',
                position: 'center',
                timeout: 4500
            });
        }
    } else {
        hasShownEndPopup = false;
        $('#dndStatusHint').text(isHost ? 'เมื่อเพื่อนทอยเต๋าครบแล้ว กดปุ่มให้ AI ดำเนินเรื่องรอบนี้ได้เลย' : 'เลือกการกระทำแล้วรอ Host กดดำเนินเรื่องรอบนี้');
    }

    let histHtml = '';
    if (Array.isArray(room.history)) {
        room.history.slice().reverse().forEach(h => {
            histHtml += `<div class="mb-2 pb-1 border-bottom border-white border-opacity-10"><span class="badge bg-secondary me-1">รอบ ${h.round}</span>${escapeHtml(h.text)}</div>`;
        });
    }
    $('#dndHistoryBox').html(histHtml);
}

function chooseDndRole(roleKey) {
    $.post('<?= base_url('dnd/choose_role/') ?>' + DND_ROOM_ID, { role: roleKey }, function(res) {
        if (res && res.status === 'ok') {
            $('#dndRoleModal').modal('hide');
            fetchDndState();
        }
    }, 'json');
}

function submitDndAction(actionText) {
    actionText = (actionText || '').trim();
    if (!actionText) return;
    $.post('<?= base_url('dnd/submit_action/') ?>' + DND_ROOM_ID, { action: actionText }, function(res) {
        if (res && res.status === 'ok') {
            $('#dndCustomInput').val('');
            fetchDndState();
        } else if (typeof iziToast !== 'undefined') {
            iziToast.warning({ title: 'แจ้งเตือน', message: (res && res.message) ? res.message : 'ส่งไม่สำเร็จ', position: 'topRight' });
        }
    }, 'json');
}

function resolveDndRound() {
    const btn = $('#btnResolveRound');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>AI กำลังแต่งเนื้อเรื่อง...');
    $.post('<?= base_url('dnd/resolve_round/') ?>' + DND_ROOM_ID, {}, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-wand-magic-sparkles me-1"></i>ให้ AI ดำเนินเรื่องรอบนี้');
        fetchDndState();
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-wand-magic-sparkles me-1"></i>ให้ AI ดำเนินเรื่องรอบนี้');
    });
}

function rematchDnd() {
    $.post('<?= base_url('dnd/rematch/') ?>' + DND_ROOM_ID, {}, function() {
        fetchDndState();
    }, 'json');
}

let inGameAiCatalog = null;
$('#dndSwitchAiModal').on('show.bs.modal', function() {
    $('#switchAiFeedback').addClass('d-none');
    $.get('<?= base_url('dnd/ai_options') ?>', function(opt) {
        if (opt) {
            inGameAiCatalog = opt;
            populateSwitchAiModels();
        }
    }, 'json');
});

function populateSwitchAiModels() {
    const prov = $('#switchAiProvider').val();
    const sel  = $('#switchAiModel');
    if (prov === 'offline') {
        sel.html('<option value="offline">Offline Story (ไม่ใช้ Token)</option>').prop('disabled', true);
        return;
    }
    sel.prop('disabled', false);
    const list = inGameAiCatalog
        ? (prov === 'ollama' ? inGameAiCatalog.ollama_models : (prov === 'opencode' ? inGameAiCatalog.opencode_models : inGameAiCatalog.gemini_models))
        : [];
    let html = '';
    (list || []).forEach(m => { html += `<option value="${escapeHtml(m)}">${escapeHtml(m)}</option>`; });
    sel.html(html);
}

function confirmSwitchAi() {
    const btn = $('#btnConfirmSwitchAi');
    const fb  = $('#switchAiFeedback');
    const prov = $('#switchAiProvider').val();
    const mod  = $('#switchAiModel').val();

    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังตรวจ...');
    fb.removeClass('d-none alert-success alert-danger').addClass('alert-info').text('กำลังตรวจสอบ Token และการเชื่อมต่อ...');

    $.post('<?= base_url('dnd/switch_ai/') ?>' + DND_ROOM_ID, { provider: prov, model: mod }, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>ตรวจสอบ Token &amp; เปลี่ยนทันที');
        if (res && res.ok) {
            fb.removeClass('alert-info').addClass('alert-success').text(res.message);
            fetchDndState();
            setTimeout(() => { $('#dndSwitchAiModal').modal('hide'); }, 800);
        } else {
            fb.removeClass('alert-info').addClass('alert-danger').text((res && res.message) ? res.message : 'ไม่สามารถเปลี่ยนโมเดลได้');
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>ตรวจสอบ Token &amp; เปลี่ยนทันที');
        fb.removeClass('alert-info').addClass('alert-danger').text('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
    });
}

$(document).ready(function() {
    fetchDndState();
    if (window.BoardGameRealtime) {
        dndWatcher = window.BoardGameRealtime.watch('games/dnd/' + DND_ROOM_ID, fetchDndState, {
            fallbackMs: 15000,
            fastPollMs: 1500,
            debounceMs: 60
        });
    } else {
        setInterval(fetchDndState, 1500);
    }
});
</script>

<?php $this->load->view('player/components/game_footer'); ?>
</body>
</html>
