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
            max-width: 1140px;
            margin: 1rem auto;
            padding: 0 0.85rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .dnd-card {
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid rgba(168, 85, 247, 0.25);
            border-radius: 16px;
            padding: 1rem 1.15rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
        }
        .story-vote-card {
            background: rgba(30, 41, 59, 0.82);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 0.85rem 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            height: 100%;
            text-align: left;
            color: #f1f5f9;
            width: 100%;
        }
        .story-vote-card.voted-me {
            border-color: #a855f7;
            background: rgba(147, 51, 234, 0.22);
            box-shadow: 0 0 16px rgba(168, 85, 247, 0.35);
        }
        .char-pick-card {
            background: rgba(30, 41, 59, 0.82);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            height: 100%;
            text-align: left;
            color: #f1f5f9;
            width: 100%;
        }
        .char-pick-card.picked-me {
            border-color: #34d399;
            background: rgba(16, 185, 129, 0.2);
            box-shadow: 0 0 16px rgba(52, 211, 153, 0.3);
        }
        @media (hover: hover) {
            .story-vote-card:hover, .char-pick-card:hover, .choice-btn:hover:not(:disabled) {
                border-color: #c084fc;
                transform: translateY(-2px);
            }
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
            min-width: 165px;
            flex-shrink: 0;
            background: rgba(30, 41, 59, 0.85);
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.55rem 0.75rem;
            transition: all 0.2s;
        }
        .dnd-member-pill.active-turn {
            border-color: #fbbf24;
            background: rgba(245, 158, 11, 0.16);
            box-shadow: 0 0 15px rgba(251, 191, 36, 0.35);
        }
        .dnd-member-pill.is-ko {
            opacity: 0.48;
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
        .choice-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .dnd-log-box {
            max-height: 170px;
            overflow-y: auto;
            font-size: 0.85rem;
            color: #cbd5e1;
        }
        @media (max-width: 576px) {
            .dnd-container { padding: 0 0.5rem 1rem; gap: 0.65rem; }
            .dnd-card { padding: 0.75rem 0.85rem; border-radius: 14px; }
            .story-narrative { font-size: 0.95rem; padding: 0.7rem 0.85rem; }
            .dnd-member-pill { min-width: 142px; padding: 0.45rem 0.6rem; }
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

    <!-- =====================================================
         PHASE 1: โหวตเนื้อเรื่อง + เป้าหมาย (10 เรื่อง / +5 ใหม่)
         ===================================================== -->
    <div id="phaseVotingStory" class="d-none">
        <div class="dnd-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="text-white fw-bold mb-1"><i class="fas fa-map-signs text-warning me-2"></i>ขั้นตอนที่ 1: โหวตเลือกโลกและเป้าหมายการผจญภัย</h5>
                    <div class="small text-muted">ทุกคนกดโหวตเรื่องที่ชอบได้ หรือให้ระบบสุ่มตัวเลือกใหม่ 5 เรื่องจากคลังใหญ่</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="rerollDndStories()">
                        <i class="fas fa-shuffle me-1"></i>สุ่มเพิ่มอีก 5 ตัวเลือก
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 d-none" id="btnRandomFinalizeStory" onclick="finalizeDndStory(true)">
                        <i class="fas fa-dice me-1"></i>สุ่มเลือกเรื่องให้เลย
                    </button>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold d-none" id="btnFinalizeStory" onclick="finalizeDndStory(false)">
                        <i class="fas fa-check me-1"></i>ยืนยันผลโหวต → เลือกตัวละคร
                    </button>
                </div>
            </div>

            <div class="row g-2" id="storyOptionsGrid"></div>
        </div>
    </div>

    <!-- =====================================================
         PHASE 2: เลือกตัวละคร 8 อาชีพ (ซ้ำได้ หรือสุ่ม)
         ===================================================== -->
    <div id="phaseSelectChar" class="d-none">
        <div class="dnd-card mb-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge bg-purple mb-1" style="background:#7e22ce !important;">เรื่องที่ได้รับเลือก</span>
                    <div class="text-info fw-bold">🌍 โลก: <span id="chosenWorldText">-</span></div>
                    <div class="text-warning fw-bold">🎯 เป้าหมาย: <span id="chosenGoalText">-</span></div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="chooseDndRole('', true)">
                        <i class="fas fa-dice me-1"></i>สุ่มตัวละครให้ฉัน
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-none" id="btnBackToStoryVote" onclick="rematchDnd()">
                        <i class="fas fa-rotate-left me-1"></i>สุ่มเนื้อเรื่องใหม่
                    </button>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-4 d-none" id="btnStartAdventure" onclick="startDndAdventure()">
                        <i class="fas fa-play me-1"></i>เริ่มผจญภัย (สุ่มลำดับเทิร์น)!
                    </button>
                </div>
            </div>
        </div>

        <div class="dnd-card">
            <h5 class="text-white fw-bold mb-1"><i class="fas fa-hat-wizard text-info me-2"></i>ขั้นตอนที่ 2: เลือกตัวละคร (8 ตัวเลือก — เลือกซ้ำกันได้)</h5>
            <div class="small text-muted mb-3">เลือกตัวละครที่ต้องการหรือกดสุ่ม เพื่อรับค่า HP, STR, LUCK และไอเท็มเริ่มต้น</div>
            <div class="row g-2" id="charPickerGrid">
                <?php foreach ($classes as $r_key => $cls): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <button type="button" class="char-pick-card" data-role="<?= $r_key ?>" onclick="chooseDndRole('<?= $r_key ?>', false)">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="fs-6"><?= $cls['icon'] ?> <?= htmlspecialchars($cls['name']) ?></strong>
                            <span class="badge bg-success" style="font-size:11px;">HP <?= $cls['max_hp'] ?></span>
                        </div>
                        <div class="small text-info mb-1">STR <?= $cls['str'] ?> | LUCK <?= $cls['luck'] ?> | +<?= $cls['bonus'] ?> เต๋า</div>
                        <div class="small text-warning mb-1"><i class="fas fa-backpack me-1"></i><?= htmlspecialchars($cls['item']) ?></div>
                        <div class="small text-muted mb-2"><?= htmlspecialchars($cls['desc']) ?></div>
                        <div class="char-picked-users small" id="pickedUsers_<?= $r_key ?>"></div>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- =====================================================
         PHASE 3: เล่นเกมแบบ Turn-Based สุ่มลำดับ + AI DM
         ===================================================== -->
    <div id="phasePlaying" class="d-none">
        <!-- Top Quest HUD -->
        <div class="dnd-card mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <span class="badge me-1" style="background:#7e22ce !important;">เทิร์นที่ <span id="dndRound">1</span></span>
                    <span class="badge bg-warning text-dark me-1">ถึงตา: <strong id="dndTurnPlayer">-</strong></span>
                    <span class="badge bg-secondary me-1">DC <span id="dndDc">11</span></span>
                    <span class="badge bg-info text-dark" id="dndAiBadge">AI: <?= htmlspecialchars(strtoupper($ai_provider)) ?></span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill d-none" id="btnSwitchAiModal" data-bs-toggle="modal" data-bs-target="#dndSwitchAiModal">
                        <i class="fas fa-robot me-1"></i>เปลี่ยน AI/โมเดล
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill d-none" id="btnSkipTurn" onclick="skipDndTurn()">
                        <i class="fas fa-forward me-1"></i>ข้ามเทิร์น
                    </button>
                </div>
            </div>
            <div class="small text-info mb-1"><strong>🌍 โลก:</strong> <span id="dndStoryTheme">-</span></div>
            <div class="small text-warning mb-2"><strong>🎯 เป้าหมาย:</strong> <span id="dndGoalText">-</span></div>
            <div class="d-flex justify-content-between small mb-1">
                <span>ความคืบหน้าภารกิจ</span>
                <strong id="dndProgressText">0%</strong>
            </div>
            <div class="progress" style="height: 10px; background: rgba(255,255,255,0.1); border-radius: 10px;">
                <div id="dndProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%;"></div>
            </div>
            <div id="dndAiNoticeAlert" class="alert alert-warning py-2 px-3 mt-2 mb-0 small d-none"></div>
        </div>

        <!-- Party & Turn Order State Strip -->
        <div class="dnd-party-strip mb-3" id="dndPartyStrip"></div>

        <!-- Main Story & Active Turn Actions -->
        <div class="dnd-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0 text-white fw-bold"><i class="fas fa-book-open text-warning me-2"></i>เรื่องราวจาก AI Dungeon Master</h6>
                <span class="badge bg-dark border border-secondary" id="dndTurnBadgeState">กำลังโหลด...</span>
            </div>
            <div class="story-narrative mb-3" id="dndNarrative">กำลังโหลดเนื้อเรื่อง...</div>

            <!-- Last Roll Banner -->
            <div id="dndLastRollBox" class="alert alert-info py-2 px-3 d-none mb-3 small"></div>

            <!-- Choices (Enabled for Active Turn Player) -->
            <div id="dndChoicesArea" class="row g-2 mb-3"></div>

            <!-- Custom Action Input -->
            <div class="input-group mb-3" id="dndCustomActionWrap">
                <input type="text" id="dndCustomInput" class="form-control bg-dark text-white border-secondary" placeholder="หรือพิมพ์การกระทำอิสระในตาของคุณ (เช่น เดินสำรวจ / โจมตีมังกร)...">
                <button class="btn btn-primary px-3" type="button" id="btnSubmitCustom" onclick="playDndTurn($('#dndCustomInput').val())">
                    <i class="fas fa-dice-d20 me-1"></i>ส่งคำสั่ง
                </button>
            </div>

            <!-- Status / Rematch -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-white border-opacity-10">
                <div id="dndStatusHint" class="small text-muted">รอเทิร์นของผู้เล่น...</div>
                <button type="button" class="btn btn-success fw-bold rounded-pill px-4 d-none" id="btnRematchDnd" onclick="rematchDnd()">
                    <i class="fas fa-redo me-1"></i>เล่นรอบใหม่ (สุ่มเรื่องใหม่)
                </button>
            </div>
        </div>

        <!-- Adventure Log -->
        <div class="dnd-card">
            <h6 class="text-white small fw-bold mb-2"><i class="fas fa-scroll text-info me-1"></i>บันทึกการผจญภัย</h6>
            <div class="dnd-log-box" id="dndHistoryBox"></div>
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
let isTurnSubmitting = false;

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
    const phase = room.phase || (room.status === 'playing' || room.status === 'won' || room.status === 'lost' ? 'playing' : 'voting_story');
    const isHost = (room.host === DND_USER);

    $('#phaseVotingStory').toggleClass('d-none', phase !== 'voting_story');
    $('#phaseSelectChar').toggleClass('d-none', phase !== 'selecting_character');
    $('#phasePlaying').toggleClass('d-none', phase !== 'playing');

    if (phase === 'voting_story') {
        renderVotingPhase(room, isHost);
    } else if (phase === 'selecting_character') {
        renderCharacterPhase(room, isHost);
    } else {
        renderPlayingPhase(room, isHost);
    }
}

function renderVotingPhase(room, isHost) {
    $('#btnFinalizeStory, #btnRandomFinalizeStory').toggleClass('d-none', !isHost);
    const options = Array.isArray(room.story_options) ? room.story_options : [];
    const votes   = room.story_votes || {};
    const myVote  = votes[DND_USER] || '';

    const tally = {};
    Object.keys(votes).forEach(u => {
        const sid = votes[u];
        if (!tally[sid]) tally[sid] = [];
        tally[sid].push(u);
    });

    let html = '';
    options.forEach((opt, idx) => {
        const voters = tally[opt.id] || [];
        const isMe = (myVote === opt.id);
        html += `
        <div class="col-12 col-md-6">
            <button type="button" class="story-vote-card ${isMe ? 'voted-me' : ''}" onclick="voteDndStory('${escapeHtml(opt.id)}')">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <strong class="text-white">${opt.icon || '🌍'} ${idx + 1}. ${escapeHtml(opt.world)}</strong>
                    <span class="badge ${voters.length > 0 ? 'bg-warning text-dark' : 'bg-secondary'}">${voters.length} โหวต</span>
                </div>
                <div class="small text-info mb-1">🎯 เป้าหมาย: ${escapeHtml(opt.goal)}</div>
                ${voters.length > 0 ? `<div class="small text-success">ผู้โหวต: ${voters.map(escapeHtml).join(', ')}</div>` : '<div class="small text-muted">คลิกเพื่อโหวตเรื่องนี้</div>'}
            </button>
        </div>`;
    });
    $('#storyOptionsGrid').html(html);
}

function renderCharacterPhase(room, isHost) {
    $('#chosenWorldText').text(room.story_theme || '-');
    $('#chosenGoalText').text(room.goal_objective || '-');
    $('#btnBackToStoryVote, #btnStartAdventure').toggleClass('d-none', !isHost);

    const party = room.party || {};
    const myRole = party[DND_USER] ? party[DND_USER].role : '';
    $('.char-pick-card').removeClass('picked-me');
    if (myRole) {
        $(`.char-pick-card[data-role="${myRole}"]`).addClass('picked-me');
    }

    $('.char-picked-users').empty();
    const roleUsers = {};
    Object.keys(party).forEach(u => {
        const r = party[u].role;
        if (!roleUsers[r]) roleUsers[r] = [];
        roleUsers[r].push(u + (party[u].role_selected ? ' ✅' : ''));
    });
    Object.keys(roleUsers).forEach(r => {
        $('#pickedUsers_' + r).html('<span class="badge bg-primary bg-opacity-75">เลือกแล้ว: ' + roleUsers[r].map(escapeHtml).join(', ') + '</span>');
    });
}

function renderPlayingPhase(room, isHost) {
    const turnOrder = Array.isArray(room.turn_order) && room.turn_order.length > 0 ? room.turn_order : (room.players || []);
    const turnIdx   = parseInt(room.current_turn_index || 0);
    const activePlayer = turnOrder[turnIdx] || room.host;
    const isMyTurn  = (activePlayer === DND_USER) && (room.status === 'playing');

    $('#dndRound').text(room.round || 1);
    $('#dndTurnPlayer').text(activePlayer);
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

    // Party & Turn Order Strip
    const party = room.party || {};
    let stripHtml = '';
    turnOrder.forEach((p, idx) => {
        const m = party[p] || { icon: '🎲', role_name: 'นักผจญภัย', hp: 20, max_hp: 20, str: 10, luck: 10, items: [] };
        const isTurn = (idx === turnIdx && room.status === 'playing');
        const isKo   = (parseInt(m.hp) <= 0);
        const hpPct  = Math.max(0, Math.min(100, Math.round((m.hp / Math.max(1, m.max_hp)) * 100)));
        stripHtml += `
        <div class="dnd-member-pill ${isTurn ? 'active-turn' : ''} ${isKo ? 'is-ko' : ''}">
            <div class="d-flex justify-content-between align-items-center">
                <strong class="small text-truncate" style="max-width:105px;">${m.icon || '🎲'} ${escapeHtml(p)}</strong>
                <span class="badge ${isTurn ? 'bg-warning text-dark' : 'bg-secondary'}" style="font-size:10px;">#${idx + 1}${isTurn ? ' ตานี้' : ''}</span>
            </div>
            <div class="text-muted" style="font-size:11px;">${escapeHtml(m.role_name || '')}</div>
            <div class="progress mt-1" style="height:5px; background:rgba(255,255,255,0.12);">
                <div class="progress-bar ${hpPct > 40 ? 'bg-success' : 'bg-danger'}" style="width:${hpPct}%"></div>
            </div>
            <div style="font-size:10px;" class="text-light mt-1">HP ${m.hp}/${m.max_hp} | STR ${m.str || 10} | LUCK ${m.luck || 10}</div>
        </div>`;
    });
    $('#dndPartyStrip').html(stripHtml);

    // Last Roll Banner
    if (room.last_roll && room.last_roll.actor) {
        const lr = room.last_roll;
        let rollDesc = lr.needed_roll
            ? `ทอย d20 ได้ <strong>${lr.raw} + ${lr.bonus} = ${lr.total}</strong> (DC ${lr.dc})`
            : 'การกระทำทั่วไป (สำเร็จอัตโนมัติ ไม่ต้องทอยเต๋า)';
        $('#dndLastRollBox').removeClass('d-none').html(
            `🎲 ตาล่าสุด: <strong>${escapeHtml(lr.actor)}</strong> → "${escapeHtml(lr.action)}" | ${rollDesc}`
        );
    } else {
        $('#dndLastRollBox').addClass('d-none');
    }

    const isPlaying = (room.status === 'playing');
    $('#dndTurnBadgeState').text(isPlaying ? (isMyTurn ? '🟢 ตาของคุณ!' : '⏳ รอ ' + activePlayer) : '🏁 จบเกม');

    const choicesKey = JSON.stringify([room.choices || [], isPlaying, isMyTurn, isTurnSubmitting]);
    if (window.lastDndChoicesKey !== choicesKey) {
        window.lastDndChoicesKey = choicesKey;
        let choicesHtml = '';
        if (isPlaying && Array.isArray(room.choices)) {
            room.choices.forEach(c => {
                choicesHtml += `
                <div class="col-12 col-md-6">
                    <button type="button" class="choice-btn" ${(!isMyTurn || isTurnSubmitting) ? 'disabled' : ''} onclick="playDndTurn(${JSON.stringify(c)})">
                        <span>${escapeHtml(c)}</span>
                        <i class="fas fa-dice-d20 text-warning"></i>
                    </button>
                </div>`;
            });
        }
        $('#dndChoicesArea').html(choicesHtml);
    }
    $('#dndCustomActionWrap').toggleClass('d-none', !isPlaying);
    $('#dndCustomInput, #btnSubmitCustom').prop('disabled', !isMyTurn || isTurnSubmitting);

    $('#btnSwitchAiModal').toggleClass('d-none', !isHost);
    $('#btnSkipTurn').toggleClass('d-none', !(isPlaying && isHost));
    $('#btnRematchDnd').toggleClass('d-none', !(!isPlaying && isHost));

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
        $('#dndStatusHint').html(isMyTurn
            ? '<span class="text-success fw-bold">ถึงตาของคุณแล้ว! กดเลือกตัวเลือกหรือพิมพ์การกระทำได้เลย</span>'
            : `กำลังรอ <strong>${escapeHtml(activePlayer)}</strong> ตัดสินใจ...`);
    }

    let histHtml = '';
    if (Array.isArray(room.history)) {
        room.history.slice().reverse().forEach(h => {
            const actorTag = h.actor ? `<span class="badge bg-primary me-1">${escapeHtml(h.actor)}</span>` : '';
            histHtml += `<div class="mb-2 pb-1 border-bottom border-white border-opacity-10"><span class="badge bg-secondary me-1">รอบ ${h.round}</span>${actorTag}${escapeHtml(h.text)}</div>`;
        });
    }
    $('#dndHistoryBox').html(histHtml);
}

function voteDndStory(storyId) {
    $.post('<?= base_url('dnd/vote_story/') ?>' + DND_ROOM_ID, { story_id: storyId }, function() {
        fetchDndState();
    }, 'json');
}

function rerollDndStories() {
    $.post('<?= base_url('dnd/reroll_stories/') ?>' + DND_ROOM_ID, {}, function() {
        fetchDndState();
    }, 'json');
}

function finalizeDndStory(isRandom) {
    $.post('<?= base_url('dnd/finalize_story/') ?>' + DND_ROOM_ID, { random: isRandom ? '1' : '0' }, function() {
        fetchDndState();
    }, 'json');
}

function chooseDndRole(roleKey, isRandom) {
    $.post('<?= base_url('dnd/choose_role/') ?>' + DND_ROOM_ID, { role: roleKey, random: isRandom ? '1' : '0' }, function() {
        fetchDndState();
    }, 'json');
}

function startDndAdventure() {
    $.post('<?= base_url('dnd/start_adventure/') ?>' + DND_ROOM_ID, {}, function() {
        fetchDndState();
    }, 'json');
}

function playDndTurn(actionText) {
    actionText = (actionText || '').trim();
    if (!actionText || isTurnSubmitting) return;
    isTurnSubmitting = true;
    $('#btnSubmitCustom').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>AI กำลังดำเนินเรื่อง...');
    $('.choice-btn').prop('disabled', true);

    $.post('<?= base_url('dnd/play_turn/') ?>' + DND_ROOM_ID, { action: actionText }, function(res) {
        isTurnSubmitting = false;
        $('#btnSubmitCustom').html('<i class="fas fa-dice-d20 me-1"></i>ส่งคำสั่ง');
        if (res && res.status === 'ok') {
            $('#dndCustomInput').val('');
            fetchDndState();
        } else if (typeof iziToast !== 'undefined') {
            iziToast.warning({ title: 'แจ้งเตือน', message: (res && res.message) ? res.message : 'ไม่สามารถส่งได้', position: 'topRight' });
            fetchDndState();
        }
    }, 'json').fail(function() {
        isTurnSubmitting = false;
        $('#btnSubmitCustom').html('<i class="fas fa-dice-d20 me-1"></i>ส่งคำสั่ง');
        fetchDndState();
    });
}

function skipDndTurn() {
    $.post('<?= base_url('dnd/skip_turn/') ?>' + DND_ROOM_ID, {}, function() {
        fetchDndState();
    }, 'json');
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
