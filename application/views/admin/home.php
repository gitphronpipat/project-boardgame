<?php $now = time(); ?>
<style>
    .text-muted {
        --bs-text-opacity: 1 !important;
        color: #ffffff !important;
    }
    .admin-stat-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        padding: 1.2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .admin-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
    }
    .admin-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    .admin-nav-tabs .nav-link {
        color: #9ca3af;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 0.8rem 1.4rem;
        font-weight: 500;
        transition: all 0.2s;
        border-radius: 0;
    }
    .admin-nav-tabs .nav-link:hover {
        color: #c7d2fe;
    }
    .admin-nav-tabs .nav-link.active {
        color: #818cf8;
        background: transparent;
        border-bottom: 2px solid #818cf8;
        font-weight: 600;
    }
    .table-dark-custom {
        --bs-table-bg: transparent;
        --bs-table-color: #e0e0e0;
        --bs-table-border-color: rgba(255, 255, 255, 0.08);
        border-collapse: separate;
        border-spacing: 0;
    }
    .table-dark-custom thead th {
        background: rgba(255, 255, 255, 0.04);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        color: #a5b4fc;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 12px 16px;
    }
    .table-dark-custom tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .table-dark-custom tbody tr:hover td {
        background: rgba(255, 255, 255, 0.03);
    }
    .modal-dark .modal-content {
        background: rgba(26, 26, 46, 0.98);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 20px;
        color: #e0e0e0;
    }
    .modal-dark .modal-header {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .modal-dark .modal-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }
    .form-control-dark {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #fff;
        border-radius: 10px;
        padding: 10px 14px;
    }
    .form-control-dark:focus {
        background: rgba(255, 255, 255, 0.1);
        border-color: #818cf8;
        color: #fff;
        box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.25);
    }
</style>

<div class="container-fluid px-4 py-4">

    <!-- Header & Action Buttons -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1 text-white">
                <i class="fas fa-shield-halved text-warning me-2"></i>ระบบจัดการข้อมูลส่วนกลาง (Admin Dashboard)
            </h2>
            <p class="text-muted mb-0">ดูและจัดการฐานข้อมูลทั้งหมดในระบบ: บัญชีผู้ใช้, สิทธิ์การใช้งาน, สถานะออนไลน์, ห้องเล่นเกม และประวัติการทำงาน</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('player') ?>" class="btn btn-outline-primary rounded-pill px-3">
                <i class="fas fa-gamepad me-1"></i>กลับไปหน้าเลือกเกม
            </a>
            <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-1"></i>เพิ่มผู้ใช้ใหม่
            </button>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(99, 102, 241, 0.2); color: #818cf8;">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <div class="text-muted small">ผู้ใช้ทั้งหมด</div>
                    <div class="h4 fw-bold mb-0 text-white"><?= $stats['total_users'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24;">
                    <i class="fas fa-crown"></i>
                </div>
                <div>
                    <div class="text-muted small">แอดมิน</div>
                    <div class="h4 fw-bold mb-0 text-warning"><?= $stats['admin_count'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(59, 130, 246, 0.2); color: #60a5fa;">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div>
                    <div class="text-muted small">ผู้เล่น</div>
                    <div class="h4 fw-bold mb-0 text-info"><?= $stats['player_count'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(16, 185, 129, 0.2); color: #34d399;">
                    <i class="fas fa-signal"></i>
                </div>
                <div>
                    <div class="text-muted small">ออนไลน์ขณะนี้</div>
                    <div class="h4 fw-bold mb-0 text-success"><?= $stats['online_count'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(236, 72, 153, 0.2); color: #f472b6;">
                    <i class="fas fa-door-open"></i>
                </div>
                <div>
                    <div class="text-muted small">ห้องที่เปิดอยู่</div>
                    <div class="h4 fw-bold mb-0 text-danger"><?= $stats['active_rooms'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="admin-stat-card">
                <div class="admin-stat-icon" style="background: rgba(139, 92, 246, 0.2); color: #a78bfa;">
                    <i class="fas fa-dice"></i>
                </div>
                <div>
                    <div class="text-muted small">เกมในระบบ</div>
                    <div class="h4 fw-bold mb-0 text-purple"><?= $stats['games_count'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container with Tabs -->
    <div class="page-card p-0 overflow-hidden" style="background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px;">
        <!-- Tabs Header -->
        <ul class="nav admin-nav-tabs border-bottom border-secondary border-opacity-25 px-3 pt-2" id="adminTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#tab-users" type="button" role="tab">
                    <i class="fas fa-users me-2"></i>จัดการผู้ใช้และสิทธิ์ (<?= count($users) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="presence-tab" data-bs-toggle="tab" data-bs-target="#tab-presence" type="button" role="tab">
                    <i class="fas fa-wifi me-2"></i>สถานะออนไลน์ & Presence (<?= count($presence) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="rooms-tab" data-bs-toggle="tab" data-bs-target="#tab-rooms" type="button" role="tab">
                    <i class="fas fa-door-open me-2"></i>ห้องล็อบบี้ & แมตช์เกม (<?= count($lobbies) + count($game_rooms) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="chats-tab" data-bs-toggle="tab" data-bs-target="#tab-chats" type="button" role="tab">
                    <i class="fas fa-comments me-2"></i>แชท & คำเชิญ (<?= count($chats) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="games-tab" data-bs-toggle="tab" data-bs-target="#tab-games" type="button" role="tab">
                    <i class="fas fa-dice me-2"></i>รายการเกม (<?= count($games) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="ai-tab" data-bs-toggle="tab" data-bs-target="#tab-ai" type="button" role="tab">
                    <i class="fas fa-robot me-2 text-info"></i>ตั้งค่า AI
                </button>
            </li>
        </ul>

        <!-- Tabs Content -->
        <div class="tab-content p-3 p-md-4" id="adminTabsContent">

            <!-- TAB 1: จัดการผู้ใช้และบทบาท -->
            <div class="tab-pane fade show active" id="tab-users" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-white"><i class="fas fa-table me-2 text-primary"></i>ตารางผู้ใช้ในฐานข้อมูล (Collection: <code>user</code>)</h5>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-plus me-1"></i>เพิ่มผู้ใช้
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark-custom align-middle">
                        <thead>
                            <tr>
                                <th style="width: 60px;">#</th>
                                <th>ชื่อผู้ใช้ (Username)</th>
                                <th>บทบาท (Role)</th>
                                <th>รหัสผ่านจริง (Real Pass)</th>
                                <th>Firebase Key</th>
                                <th class="text-end" style="width: 180px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($users)): foreach ($users as $i => $u): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:32px;height:32px;border-radius:50%;background:rgba(129,140,248,0.2);color:#818cf8;display:flex;align-items:center;justify-content:center;font-size:13px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <strong class="text-white"><?= htmlspecialchars($u['username']) ?></strong>
                                            <?php if ($u['username'] === $this->session->userdata('username')): ?>
                                                <span class="badge bg-secondary ms-1 small">คุณ</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (isset($u['role']) && $u['role'] === 'admin'): ?>
                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-crown me-1"></i>Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary px-2 py-1"><i class="fas fa-gamepad me-1"></i>Player</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code class="text-info"><?= htmlspecialchars(!empty($u['real_pass']) ? $u['real_pass'] : '••••••••') ?></code>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($u['id']) ?></small></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning me-1" onclick="openEditUserModal('<?= htmlspecialchars($u['id']) ?>', '<?= htmlspecialchars($u['username']) ?>', '<?= htmlspecialchars($u['role']) ?>', '<?= htmlspecialchars($u['real_pass']) ?>')">
                                        <i class="fas fa-edit me-1"></i>แก้ไข
                                    </button>
                                    <?php if ($u['username'] !== $this->session->userdata('username')): ?>
                                        <a href="<?= base_url('home/delete_user/' . $u['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('คุณแน่ใจว่าต้องการลบผู้ใช้ <?= htmlspecialchars($u['username']) ?> ใช่หรือไม่?')">
                                            <i class="fas fa-trash me-1"></i>ลบ
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูลผู้ใช้ในระบบ</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: สถานะออนไลน์ (Presence) -->
            <div class="tab-pane fade" id="tab-presence" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-white"><i class="fas fa-signal me-2 text-success"></i>สถานะเซสชัน & Presence (Collection: <code>presence</code>)</h5>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark-custom align-middle">
                        <thead>
                            <tr>
                                <th>ชื่อผู้ใช้</th>
                                <th>สถานะ (Status)</th>
                                <th>เกม / หน้าปัจจุบัน</th>
                                <th>รหัสห้อง (Room ID)</th>
                                <th>อัปเดตล่าสุด</th>
                                <th class="text-end">การทำงาน</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($presence)): foreach ($presence as $p): 
                                $p_user = isset($p['username']) ? $p['username'] : (isset($p['firebase_key']) ? $p['firebase_key'] : '-');
                                $p_status = isset($p['status']) ? $p['status'] : 'offline';
                                $p_active = isset($p['last_active']) ? (int)$p['last_active'] : 0;
                                $is_active = ($p_status !== 'offline' && ($now - $p_active <= 300));
                            ?>
                            <tr>
                                <td><strong class="text-white"><?= htmlspecialchars($p_user) ?></strong></td>
                                <td>
                                    <?php if ($is_active && $p_status === 'playing'): ?>
                                        <span class="badge bg-warning text-dark"><i class="fas fa-dice me-1"></i>กำลังเล่นเกม</span>
                                    <?php elseif ($is_active): ?>
                                        <span class="badge bg-success"><i class="fas fa-circle me-1" style="font-size:8px;"></i>ออนไลน์</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><i class="fas fa-circle me-1" style="font-size:8px;"></i>ออฟไลน์</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(!empty($p['game']) ? $p['game'] : '-') ?></td>
                                <td><code><?= htmlspecialchars(!empty($p['room_id']) ? $p['room_id'] : '-') ?></code></td>
                                <td><small class="text-muted"><?= $p_active > 0 ? date('d/m/Y H:i:s', $p_active) : '-' ?></small></td>
                                <td class="text-end">
                                    <a href="<?= base_url('home/reset_presence/' . $p_user) ?>" class="btn btn-sm btn-outline-secondary me-1" onclick="return confirm('รีเซ็ตสถานะของ <?= htmlspecialchars($p_user) ?> ให้เป็นออฟไลน์หรือไม่?')">
                                        <i class="fas fa-power-off me-1"></i>บังคับออฟไลน์
                                    </a>
                                    <a href="<?= base_url('home/delete_presence/' . $p_user) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ลบข้อมูล Presence ของ <?= htmlspecialchars($p_user) ?> ออกจากระบบหรือไม่?')">
                                        <i class="fas fa-trash me-1"></i>ลบ
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">ไม่มีข้อมูล presence</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: ห้องล็อบบี้และแมตช์เกม -->
            <div class="tab-pane fade" id="tab-rooms" role="tabpanel">
                <div class="row g-4">
                    <!-- 1. ผู้เล่นที่กำลังเล่นเกมอยู่ในขณะนี้ (ข้ามทุกเกม) -->
                    <div class="col-12">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-white mb-0"><i class="fas fa-gamepad me-2 text-warning"></i>ผู้เล่นที่กำลังเล่นเกมอยู่ในขณะนี้ (<?= count($playing_users) ?> คน)</h5>
                                <span class="badge bg-warning text-dark"><i class="fas fa-circle text-danger me-1"></i>เรียลไทม์</span>
                            </div>
                            <?php if (!empty($playing_users)): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark-custom small align-middle">
                                        <thead>
                                            <tr>
                                                <th>ผู้เล่น (User)</th>
                                                <th>เกมที่กำลังเล่น</th>
                                                <th>รหัสห้อง (Room ID)</th>
                                                <th>อัปเดตล่าสุด</th>
                                                <th class="text-end">การทำงาน</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($playing_users as $pu): 
                                                $pu_name = isset($pu['username']) ? $pu['username'] : (isset($pu['firebase_key']) ? $pu['firebase_key'] : '-');
                                                $pu_game = !empty($pu['game']) ? $pu['game'] : 'เกมกระดาน';
                                                $pu_room = !empty($pu['room_id']) ? $pu['room_id'] : '-';
                                                $pu_active = isset($pu['last_active']) ? (int)$pu['last_active'] : 0;
                                            ?>
                                            <tr>
                                                <td><strong class="text-white"><i class="fas fa-user-astronaut me-2 text-primary"></i><?= htmlspecialchars($pu_name) ?></strong></td>
                                                <td><span class="badge bg-info text-dark fs-6"><?= htmlspecialchars($pu_game) ?></span></td>
                                                <td><code><?= htmlspecialchars($pu_room) ?></code></td>
                                                <td><small class="text-muted"><?= $pu_active > 0 ? date('d/m/Y H:i:s', $pu_active) : '-' ?></small></td>
                                                <td class="text-end">
                                                    <a href="<?= base_url('home/reset_presence/' . $pu_name) ?>" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="return confirm('บังคับให้ออกจากเกมและรีเซ็ตสถานะเป็นออฟไลน์หรือไม่?')">
                                                        <i class="fas fa-power-off me-1"></i>บังคับออก
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small"><i class="fas fa-coffee me-1"></i> ขณะนี้ยังไม่มีผู้เล่นที่กำลังแข่งขันในเกมใดๆ</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 2. ห้องล็อบบี้เกม (Lobbies) -->
                    <div class="col-12 col-lg-5">
                        <div class="p-3 rounded-4 h-100" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-white mb-0"><i class="fas fa-door-open me-2 text-warning"></i>ห้องล็อบบี้รอเพื่อน (Collection: <code>lobbies</code>)</h5>
                                <a href="<?= base_url('home/clear_all_lobbies') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการล้างห้องล็อบบี้ทั้งหมด?')">
                                    <i class="fas fa-trash-can me-1"></i>ล้างทั้งหมด
                                </a>
                            </div>
                            <?php if (!empty($lobbies)): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark-custom small">
                                        <thead>
                                            <tr>
                                                <th>รหัสห้อง</th>
                                                <th>เกม</th>
                                                <th>Host</th>
                                                <th>ผู้เล่น</th>
                                                <th class="text-end">ลบ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($lobbies as $l): ?>
                                            <tr>
                                                <td><code><?= htmlspecialchars(isset($l['id']) ? $l['id'] : (isset($l['firebase_key']) ? $l['firebase_key'] : '-')) ?></code></td>
                                                <td><span class="badge bg-primary"><?= htmlspecialchars(isset($l['game_key']) ? $l['game_key'] : '-') ?></span></td>
                                                <td><strong class="text-white"><?= htmlspecialchars(isset($l['host']) ? $l['host'] : '-') ?></strong></td>
                                                <td><?= isset($l['players']) && is_array($l['players']) ? count($l['players']) : 1 ?> คน</td>
                                                <td class="text-end">
                                                    <a href="<?= base_url('home/delete_lobby/' . (isset($l['id']) ? $l['id'] : (isset($l['firebase_key']) ? $l['firebase_key'] : ''))) ?>" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('ลบห้องล็อบบี้นี้?')">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">ไม่มีห้องล็อบบี้ที่เปิดค้างอยู่</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 3. ห้องเกมที่กำลังแข่งขันทั้งหมด (All Active Game Rooms) -->
                    <div class="col-12 col-lg-7">
                        <div class="p-3 rounded-4 h-100" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <h5 class="text-white mb-3"><i class="fas fa-dice me-2 text-primary"></i>ห้องเกมที่กำลังแข่งขันทั้งหมด (ทุกเกมในระบบ)</h5>
                            <?php if (!empty($game_rooms)): ?>
                                <div class="table-responsive">
                                    <table class="table table-dark-custom small">
                                        <thead>
                                            <tr>
                                                <th>รหัสห้อง</th>
                                                <th>เกม</th>
                                                <th>ผู้เล่นในห้อง</th>
                                                <th>สถานะ</th>
                                                <th class="text-end">ลบ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($game_rooms as $r): 
                                                $r_type = isset($r['game_type']) ? $r['game_type'] : 'xo';
                                                $r_id = isset($r['room_id']) ? $r['room_id'] : (isset($r['id']) ? $r['id'] : (isset($r['firebase_key']) ? $r['firebase_key'] : ''));
                                                $r_status = isset($r['status']) ? $r['status'] : 'playing';

                                                // คำนวณผู้เล่น
                                                $p_label = '-';
                                                if (isset($r['player_x']) || isset($r['player_o'])) {
                                                    $p_label = '<span class="text-primary fw-bold">' . htmlspecialchars(isset($r['player_x']) ? $r['player_x'] : '-') . '</span> vs <span class="text-danger fw-bold">' . htmlspecialchars(isset($r['player_o']) ? $r['player_o'] : 'รอ...') . '</span>';
                                                } elseif (isset($r['players']) && is_array($r['players'])) {
                                                    $p_label = implode(', ', $r['players']);
                                                }
                                            ?>
                                            <tr>
                                                <td><code><?= htmlspecialchars($r_id) ?></code></td>
                                                <td><span class="badge bg-secondary"><?= strtoupper(htmlspecialchars($r_type)) ?></span></td>
                                                <td><?= $p_label ?></td>
                                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($r_status) ?></span></td>
                                                <td class="text-end">
                                                    <a href="<?= base_url('home/delete_room/' . $r_type . '/' . $r_id) ?>" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('ลบห้องเกมนี้?')">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">ไม่มีห้องเกมที่กำลังแข่งขันในขณะนี้</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 4. สถิติจำนวนครั้งที่ชนะในแต่ละเกม (รองรับ Dropdown เลือกเกม) -->
                    <div class="col-12">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h5 class="text-white mb-0"><i class="fas fa-trophy me-2 text-warning"></i>สถิติจำนวนครั้งที่ชนะในเกม (Leaderboard)</h5>
                                    <small class="text-muted">เลือกเกมเพื่อดูจำนวนครั้งที่ชนะของแต่ละผู้เล่น</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="text-white small mb-0"><i class="fas fa-filter me-1 text-primary"></i>เลือกเกม:</label>
                                    <select id="select_stats_game" class="form-select form-select-sm form-control-dark" style="width: auto; min-width: 200px;" onchange="loadGameWinStats(this.value)">
                                        <?php foreach ($games as $k => $g): ?>
                                            <option value="<?= $k ?>" <?= ($k === 'tictactoe' || $k === 'xo') ? 'selected' : '' ?>>
                                                <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-dark-custom small align-middle">
                                    <thead>
                                        <tr>
                                            <th style="width: 70px;" class="text-center">อันดับ</th>
                                            <th>ผู้ใช้ (Username)</th>
                                            <th>ชนะ (Wins)</th>
                                            <th>แพ้ (Losses)</th>
                                            <th>เล่นทั้งหมด (Played)</th>
                                            <th>ชนะล่าสุดเมื่อ</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stats_tbody">
                                        <?php if (!empty($xo_scores)): 
                                            $rank = 1;
                                            foreach ($xo_scores as $s): 
                                                $s_user = isset($s['username']) ? $s['username'] : (isset($s['firebase_key']) ? $s['firebase_key'] : '-');
                                                $s_wins = isset($s['wins']) ? (int)$s['wins'] : 0;
                                                $s_losses = isset($s['losses']) ? (int)$s['losses'] : 0;
                                                $s_played = isset($s['played']) ? (int)$s['played'] : ($s_wins + $s_losses);
                                                $s_last = isset($s['last_win_at']) ? (int)$s['last_win_at'] : 0;
                                                $medal = ($rank === 1) ? '🥇 ' : (($rank === 2) ? '🥈 ' : (($rank === 3) ? '🥉 ' : ''));
                                        ?>
                                        <tr>
                                            <td class="text-center"><strong><?= $medal . $rank ?></strong></td>
                                            <td><strong class="text-white"><i class="fas fa-user me-2 text-primary"></i><?= htmlspecialchars($s_user) ?></strong></td>
                                            <td><span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-trophy me-1"></i><?= $s_wins ?> ครั้ง</span></td>
                                            <td><span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-times me-1"></i><?= $s_losses ?> ครั้ง</span></td>
                                            <td><span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-gamepad me-1"></i><?= $s_played ?> เกม</span></td>
                                            <td><span class="text-muted"><?= $s_last > 0 ? date('d/m/Y H:i:s', $s_last) : '-' ?></span></td>
                                        </tr>
                                        <?php $rank++; endforeach; else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted small">ยังไม่มีบันทึกสถิติการชนะในเกมนี้</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: ข้อความและคำเชิญ -->
            <div class="tab-pane fade" id="tab-chats" role="tabpanel">
                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-white mb-0"><i class="fas fa-comments text-info me-2"></i>ห้องแชท (Chats)</h5>
                                <?php if (!empty($chats)): ?>
                                    <a href="<?= base_url('home/clear_chats') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('คุณแน่ใจว่าต้องการล้างข้อความแชททั้งหมดหรือไม่?')">
                                        <i class="fas fa-trash me-1"></i>ล้างแชททั้งหมด
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($chats)): ?>
                                <ul class="list-group list-group-flush bg-transparent small">
                                    <?php foreach ($chats as $c): 
                                        $channel_name = isset($c['firebase_key']) ? $c['firebase_key'] : 'chat';
                                        $msg_count = isset($c['messages']) ? count($c['messages']) : 0;
                                    ?>
                                    <li class="list-group-item bg-transparent text-white border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                                        <div>
                                            <span><i class="fas fa-hashtag me-2 text-muted"></i><?= htmlspecialchars($channel_name) ?></span>
                                            <span class="badge bg-secondary ms-2"><?= $msg_count ?> ข้อความ</span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" onclick="viewChatMessages('<?= htmlspecialchars($channel_name) ?>')">
                                            <i class="fas fa-eye me-1"></i>ดูข้อความ
                                        </button>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">ยังไม่มีประวัติการสนทนาในระบบ</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="text-white mb-0"><i class="fas fa-paper-plane text-primary me-2"></i>ประวัติคำเชิญ (Invitations)</h5>
                                <?php if (!empty($invites)): ?>
                                    <a href="<?= base_url('home/clear_invites') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ล้างคำเชิญทั้งหมดหรือไม่?')">
                                        <i class="fas fa-trash me-1"></i>ล้างคำเชิญ
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($invites)): ?>
                                <ul class="list-group list-group-flush bg-transparent small">
                                    <?php foreach ($invites as $inv): ?>
                                    <li class="list-group-item bg-transparent text-white border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars(isset($inv['from']) ? $inv['from'] : '') ?></strong>
                                            <span class="text-muted">ชวน</span>
                                            <strong><?= htmlspecialchars(isset($inv['to']) ? $inv['to'] : '') ?></strong>
                                            <span class="badge bg-primary ms-1"><?= htmlspecialchars(isset($inv['game_name']) ? $inv['game_name'] : '') ?></span>
                                        </div>
                                        <span class="badge bg-secondary"><?= htmlspecialchars(isset($inv['status']) ? $inv['status'] : '') ?></span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">ไม่มีคำเชิญค้างอยู่ในระบบ</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5: รายการเกมทั้งหมด -->
            <div class="tab-pane fade" id="tab-games" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="text-white mb-0"><i class="fas fa-dice text-warning me-2"></i>รายการเกมในระบบ (โหลดจาก <code>application/views/menugame.php</code>)</h5>
                        <small class="text-muted">สามารถเพิ่มเกมใหม่ๆ ได้โดยตรงที่ไฟล์ <code>views/menugame.php</code></small>
                    </div>
                </div>

                <div class="row g-3">
                    <?php foreach ($games as $key => $g): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="p-3 rounded-4 h-100" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-top: 4px solid <?= $g['color'] ?>;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span style="font-size: 2rem;"><?= $g['icon'] ?></span>
                                <div>
                                    <h6 class="text-white mb-0 fw-bold"><?= $g['name'] ?></h6>
                                    <small class="badge bg-dark border border-secondary"><?= $key ?></small>
                                </div>
                            </div>
                            <p class="text-muted small mb-3"><?= $g['desc'] ?></p>
                            <div class="d-flex justify-content-between align-items-center small">
                                <span class="text-light"><i class="fas fa-users me-1"></i><?= $g['players'] ?></span>
                                <?php if (isset($g['status']) && $g['status'] === 'ready'): ?>
                                    <span class="badge bg-success">พร้อมเล่น</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">เร็วๆ นี้</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB 6: ตั้งค่า AI Engine (Local Ollama vs Gemini Cloud) -->
            <?php $ai = isset($ai_settings) ? $ai_settings : ['provider' => 'gemini', 'gemini_model' => 'gemini-3.5-flash-lite', 'ollama_url' => 'http://localhost:11434', 'ollama_model' => 'llama3.2', 'has_env_key' => false, 'has_saved_key' => false]; ?>
            <div class="tab-pane fade" id="tab-ai" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="text-white mb-0"><i class="fas fa-robot text-info me-2"></i>ตั้งค่า AI ประจำระบบ (ใช้กับเกม AI D&amp;D และเกม AI อื่นๆ)</h5>
                        <small class="text-muted">แอดมินสามารถสลับระหว่าง Gemini Cloud, Local AI (Ollama) หรือโหมด Offline ได้ทันที</small>
                    </div>
                    <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3" id="btnTestAi" onclick="testAiConnection()">
                        <i class="fas fa-plug me-1"></i>ทดสอบการเชื่อมต่อ AI
                    </button>
                </div>

                <div id="aiTestResult" class="alert d-none mb-3"></div>

                <form action="<?= base_url('home/save_ai_settings') ?>" method="post">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label text-white fw-bold">เลือกผู้ให้บริการ AI (Active Provider)</label>
                            <div class="row g-2">
                                <div class="col-12 col-md-3">
                                    <label class="d-block p-3 rounded-3 h-100" style="background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.35); cursor: pointer;">
                                        <input type="radio" name="provider" value="gemini" <?= $ai['provider'] === 'gemini' ? 'checked' : '' ?> class="form-check-input me-2">
                                        <strong class="text-white">☁️ Gemini AI (Cloud)</strong>
                                        <div class="small text-muted mt-1">แนะนำสำหรับ Vercel &amp; มือถือ ใช้งานได้ 24 ชม.</div>
                                    </label>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="d-block p-3 rounded-3 h-100" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); cursor: pointer;">
                                        <input type="radio" name="provider" value="ollama" <?= $ai['provider'] === 'ollama' ? 'checked' : '' ?> class="form-check-input me-2">
                                        <strong class="text-white">💻 Local AI (Ollama)</strong>
                                        <div class="small text-muted mt-1">รันในการ์ดจอเครื่องตัวเอง ฟรีไม่จำกัด Token</div>
                                    </label>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="d-block p-3 rounded-3 h-100" style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.35); cursor: pointer;">
                                        <input type="radio" name="provider" value="opencode" <?= $ai['provider'] === 'opencode' ? 'checked' : '' ?> class="form-check-input me-2">
                                        <strong class="text-white">⚡ OpenCode (ทางอ้อม)</strong>
                                        <div class="small text-muted mt-1">เชื่อมผ่าน <code>ai-bridge/start-opencode.ps1</code> ใช้โมเดลฟรีฉลาดๆ</div>
                                    </label>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="d-block p-3 rounded-3 h-100" style="background: rgba(148,163,184,0.1); border: 1px solid rgba(148,163,184,0.3); cursor: pointer;">
                                        <input type="radio" name="provider" value="offline" <?= $ai['provider'] === 'offline' ? 'checked' : '' ?> class="form-check-input me-2">
                                        <strong class="text-white">🎲 Offline Engine</strong>
                                        <div class="small text-muted mt-1">ไม่เรียก AI ภายนอก ใช้ระบบสุ่มเหตุการณ์ใน PHP</div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Gemini Config -->
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 h-100" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-info mb-0"><i class="fas fa-cloud me-1"></i>ตั้งค่า Gemini AI (บันทึก List ใน Firebase)</h6>
                                    <button type="button" class="btn btn-outline-info btn-sm rounded-pill" id="btnSyncGemini" onclick="syncGeminiModels()">
                                        <i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก API Key
                                    </button>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white small">Gemini Model เริ่มต้น</label>
                                    <select name="gemini_model" id="adminGeminiSelect" class="form-select form-control-dark">
                                        <?php foreach ((isset($ai['gemini_models']) ? $ai['gemini_models'] : ['gemini-3.5-flash-lite']) as $gm): ?>
                                            <option value="<?= htmlspecialchars($gm) ?>" <?= ($ai['gemini_model'] === $gm) ? 'selected' : '' ?>><?= htmlspecialchars($gm) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white small">คลังโมเดล Gemini ที่ให้หัวห้องเลือกได้ (บรรทัดละ 1 ชื่อ)</label>
                                    <textarea name="gemini_models_list" id="adminGeminiModelsList" rows="3" class="form-control form-control-dark"><?= htmlspecialchars(implode("\n", isset($ai['gemini_models']) ? $ai['gemini_models'] : ['gemini-3.5-flash-lite'])) ?></textarea>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label text-white small">
                                        Gemini API Key (ใส่หลาย Key คั่นด้วย <code>,</code> เพื่อสลับอัตโนมัติ)
                                        <?php if (!empty($ai['has_env_key'])): ?>
                                            <span class="badge bg-success ms-1">มี Env Key แล้ว</span>
                                        <?php endif; ?>
                                        <?php if (!empty($ai['has_saved_key'])): ?>
                                            <span class="badge bg-primary ms-1">บันทึกในระบบแล้ว</span>
                                        <?php endif; ?>
                                    </label>
                                    <input type="password" name="gemini_api_key" id="adminGeminiApiKey" class="form-control form-control-dark" placeholder="เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยน Key เดิม">
                                </div>
                                <?php if (!empty($ai['has_saved_key'])): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="clear_gemini_key" value="1" id="clearGeminiKey">
                                    <label class="form-check-label small text-warning" for="clearGeminiKey">ล้าง API Key ที่บันทึกไว้ในระบบ</label>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Ollama Config -->
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 h-100" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-success mb-0"><i class="fas fa-desktop me-1"></i>ตั้งค่า Local AI (Ollama)</h6>
                                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill" id="btnSyncOllama" onclick="syncOllamaModels()">
                                        <i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก Ollama
                                    </button>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white small">Ollama Base URL</label>
                                    <input type="text" name="ollama_url" id="adminOllamaUrl" class="form-control form-control-dark" value="<?= htmlspecialchars($ai['ollama_url']) ?>" placeholder="http://localhost:11434">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white small">Local AI Model เริ่มต้น</label>
                                    <select name="ollama_model" id="adminOllamaSelect" class="form-select form-control-dark">
                                        <?php foreach ((isset($ai['ollama_models']) ? $ai['ollama_models'] : ['qwen3:4b']) as $om): ?>
                                            <option value="<?= htmlspecialchars($om) ?>" <?= ($ai['ollama_model'] === $om) ? 'selected' : '' ?>><?= htmlspecialchars($om) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label text-white small">คลังโมเดล Local AI ที่ให้หัวห้องเลือกได้ (บรรทัดละ 1 ชื่อ)</label>
                                    <textarea name="ollama_models_list" id="adminOllamaModelsList" rows="3" class="form-control form-control-dark"><?= htmlspecialchars(implode("\n", isset($ai['ollama_models']) ? $ai['ollama_models'] : ['qwen3:4b'])) ?></textarea>
                                </div>
                                <div class="small text-warning mt-2">
                                    <i class="fas fa-triangle-exclamation me-1"></i> Localhost ใช้ได้เฉพาะเครื่องตัวเอง ถ้าใช้บน Vercel ต้องต่อผ่าน Tunnel URL (เช่น Cloudflare Tunnel)
                                </div>
                            </div>
                        </div>

                        <!-- OpenCode Bridge Config -->
                        <div class="col-12">
                            <div class="p-3 rounded-3" style="background: rgba(245,158,11,0.06); border: 1px solid rgba(245,158,11,0.28);">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-warning mb-0"><i class="fas fa-bolt me-1"></i>ตั้งค่า OpenCode Bridge (เชื่อมทางอ้อมผ่าน <code>ai-bridge/start-opencode.ps1</code>)</h6>
                                    <button type="button" class="btn btn-outline-warning btn-sm rounded-pill" id="btnSyncOpencode" onclick="syncOpencodeModels()">
                                        <i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก OpenCode
                                    </button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-white small">OpenCode URL (Localhost หรือ Tunnel URL)</label>
                                        <input type="text" name="opencode_url" id="adminOpencodeUrl" class="form-control form-control-dark" value="<?= htmlspecialchars(isset($ai['opencode_url']) ? $ai['opencode_url'] : 'http://127.0.0.1:4096') ?>" placeholder="http://127.0.0.1:4096">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-white small">
                                            OpenCode Password
                                            <?php if (!empty($ai['has_opencode_pass'])): ?>
                                                <span class="badge bg-primary ms-1">บันทึกแล้ว</span>
                                            <?php endif; ?>
                                        </label>
                                        <input type="password" name="opencode_password" id="adminOpencodePass" class="form-control form-control-dark" placeholder="เว้นว่างไว้ถ้าไม่เปลี่ยน">
                                        <?php if (!empty($ai['has_opencode_pass'])): ?>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="clear_opencode_pass" value="1" id="clearOcPass">
                                            <label class="form-check-label small text-warning" for="clearOcPass">ล้าง Password เดิม</label>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-white small">โมเดล OpenCode เริ่มต้น</label>
                                        <select name="opencode_model" id="adminOpencodeSelect" class="form-select form-control-dark">
                                            <?php foreach ((isset($ai['opencode_models']) ? $ai['opencode_models'] : ['opencode/big-pickle']) as $ocm): ?>
                                                <option value="<?= htmlspecialchars($ocm) ?>" <?= (isset($ai['opencode_model']) && $ai['opencode_model'] === $ocm) ? 'selected' : '' ?>><?= htmlspecialchars($ocm) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label text-white small">คลังโมเดล OpenCode ที่ให้หัวห้องเลือกได้ (บรรทัดละ 1 ชื่อ)</label>
                                        <textarea name="opencode_models_list" id="adminOpencodeModelsList" rows="2" class="form-control form-control-dark"><?= htmlspecialchars(implode("\n", isset($ai['opencode_models']) ? $ai['opencode_models'] : ['opencode/big-pickle', 'opencode/deepseek-v4.1-flash'])) ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary rounded-pill px-4">
                                <i class="fas fa-save me-1"></i>บันทึกการตั้งค่า AI
                            </button>
                        </div>
                    </div>
                </form>

                <!-- System Error, AI & Gameplay Logs -->
                <?php
                    $lcfg = isset($log_settings) ? $log_settings : ['retention_hours' => 24, 'max_entries' => 200];
                    $ret_h = isset($lcfg['retention_hours']) ? (int)$lcfg['retention_hours'] : 24;
                    $max_e = isset($lcfg['max_entries']) ? (int)$lcfg['max_entries'] : 200;
                ?>
                <div class="mt-4 pt-3 border-top border-white border-opacity-10">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="text-white mb-0"><i class="fas fa-clipboard-list text-warning me-2"></i>System, AI &amp; Gameplay Logs (แสดงล่าสุด <?= count($system_logs) ?> / สูงสุด <?= $max_e ?>)</h6>
                            <small class="text-muted">เก็บประวัติการเล่นเกม + สาเหตุที่กด AI ไม่ได้ (ตั้งเวลาลบอัตโนมัติหรือลบเองได้)</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= base_url('home/prune_system_logs') ?>" class="btn btn-outline-warning btn-sm rounded-pill">
                                <i class="fas fa-broom me-1"></i>ลบที่หมดอายุตอนนี้
                            </a>
                            <a href="<?= base_url('home/clear_system_logs') ?>" class="btn btn-outline-danger btn-sm rounded-pill" onclick="return confirm('ต้องการล้าง System Logs ทั้งหมดหรือไม่?')">
                                <i class="fas fa-trash me-1"></i>ล้าง Log ทั้งหมด
                            </a>
                        </div>
                    </div>

                    <!-- Auto-Delete Retention Form -->
                    <form action="<?= base_url('home/save_log_settings') ?>" method="post" class="p-3 rounded-3 mb-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label class="form-label text-white small mb-1"><i class="fas fa-clock me-1 text-info"></i>เวลาลบ Log อัตโนมัติ (Retention)</label>
                                <select name="retention_hours" class="form-select form-select-sm form-control-dark">
                                    <option value="0" <?= $ret_h === 0 ? 'selected' : '' ?>>ไม่ลบอัตโนมัติ (เก็บไว้ให้แอดมินลบเอง)</option>
                                    <option value="1" <?= $ret_h === 1 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 1 ชั่วโมง</option>
                                    <option value="6" <?= $ret_h === 6 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 6 ชั่วโมง</option>
                                    <option value="24" <?= $ret_h === 24 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 24 ชั่วโมง (1 วัน)</option>
                                    <option value="72" <?= $ret_h === 72 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 3 วัน</option>
                                    <option value="168" <?= $ret_h === 168 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 7 วัน</option>
                                    <option value="720" <?= $ret_h === 720 ? 'selected' : '' ?>>ลบอัตโนมัติเมื่อเก่ากว่า 30 วัน</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label text-white small mb-1">เก็บสูงสุด (รายการ)</label>
                                <select name="max_entries" class="form-select form-select-sm form-control-dark">
                                    <?php foreach ([50, 100, 200, 500] as $cap): ?>
                                        <option value="<?= $cap ?>" <?= $max_e === $cap ? 'selected' : '' ?>><?= $cap ?> รายการ</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-4 text-end">
                                <button type="submit" class="btn btn-sm btn-primary rounded-pill w-100">
                                    <i class="fas fa-save me-1"></i>บันทึกเวลาลบอัตโนมัติ
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Client-side Filters -->
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-3">
                            <select id="logFilterCat" class="form-select form-select-sm form-control-dark" onchange="filterSystemLogs()">
                                <option value="">ทุกหมวด (AI / เกม / ระบบ)</option>
                                <option value="ai">AI (ปัญหา/การเชื่อมต่อ)</option>
                                <option value="game">เกม (ห้อง/เทิร์น/ผล)</option>
                                <option value="auth">Auth (เข้าสู่ระบบ)</option>
                                <option value="admin">Admin</option>
                                <option value="system">System</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <select id="logFilterLvl" class="form-select form-select-sm form-control-dark" onchange="filterSystemLogs()">
                                <option value="">ทุกระดับ (Level)</option>
                                <option value="ERROR">ERROR (เฉพาะที่พัง)</option>
                                <option value="WARN">WARN (แจ้งเตือน/Fallback)</option>
                                <option value="SUCCESS">SUCCESS</option>
                                <option value="INFO">INFO</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <input type="text" id="logFilterText" class="form-control form-control-sm form-control-dark" placeholder="ค้นหาข้อความ, ชื่อผู้ใช้, ห้อง, โมเดล, URL..." oninput="filterSystemLogs()">
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                        <table class="table table-dark-custom table-sm small mb-0" id="systemLogsTable">
                            <thead>
                                <tr>
                                    <th>เวลา</th>
                                    <th>หมวด</th>
                                    <th>ระดับ</th>
                                    <th>จุดเกิดเหตุ</th>
                                    <th>ผู้ใช้</th>
                                    <th>รายละเอียด &amp; สาเหตุ</th>
                                    <th class="text-end">ลบ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($system_logs)): foreach ($system_logs as $lg):
                                    $lg_id  = !empty($lg['firebase_key']) ? $lg['firebase_key'] : (isset($lg['id']) ? $lg['id'] : '');
                                    $lg_cat = strtolower(isset($lg['category']) ? (string)$lg['category'] : 'system');
                                    $lg_lvl = strtoupper(isset($lg['level']) ? (string)$lg['level'] : 'INFO');
                                    $lvl_cls = 'bg-secondary';
                                    if ($lg_lvl === 'ERROR') $lvl_cls = 'bg-danger';
                                    elseif ($lg_lvl === 'WARN') $lvl_cls = 'bg-warning text-dark';
                                    elseif ($lg_lvl === 'SUCCESS') $lvl_cls = 'bg-success';
                                    elseif ($lg_lvl === 'INFO') $lvl_cls = 'bg-info text-dark';

                                    $cat_cls = 'bg-dark border border-secondary';
                                    if ($lg_cat === 'ai') $cat_cls = 'bg-primary';
                                    elseif ($lg_cat === 'game') $cat_cls = 'bg-success';
                                    elseif ($lg_cat === 'auth') $cat_cls = 'bg-warning text-dark';

                                    $ctx_raw = isset($lg['context']) ? (string)$lg['context'] : '';
                                ?>
                                <tr class="log-row" data-cat="<?= htmlspecialchars($lg_cat) ?>" data-lvl="<?= htmlspecialchars($lg_lvl) ?>">
                                    <td class="text-nowrap"><?= isset($lg['time']) ? date('d/m H:i:s', (int)$lg['time']) : '-' ?></td>
                                    <td><span class="badge <?= $cat_cls ?>"><?= strtoupper(htmlspecialchars($lg_cat)) ?></span></td>
                                    <td><span class="badge <?= $lvl_cls ?>"><?= htmlspecialchars($lg_lvl) ?></span></td>
                                    <td><code><?= htmlspecialchars(isset($lg['source']) ? $lg['source'] : '-') ?></code></td>
                                    <td><?= htmlspecialchars(isset($lg['user']) ? $lg['user'] : '-') ?></td>
                                    <td>
                                        <div><?= htmlspecialchars(isset($lg['message']) ? $lg['message'] : '-') ?></div>
                                        <?php if ($ctx_raw !== '' && $ctx_raw !== '[]'): ?>
                                        <details class="mt-1">
                                            <summary class="text-info" style="cursor:pointer;">ดูรายละเอียดเทคนิค (Context)</summary>
                                            <pre class="mb-0 mt-1 p-2 rounded small text-light" style="background:rgba(0,0,0,0.45); white-space:pre-wrap; word-break:break-all;"><?= htmlspecialchars($ctx_raw) ?></pre>
                                        </details>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($lg_id !== ''): ?>
                                        <a href="<?= base_url('home/delete_system_log/' . urlencode($lg_id)) ?>" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('ลบ Log รายการนี้?')" title="ลบรายการนี้">
                                            <i class="fas fa-times"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr><td colspan="7" class="text-center py-3 text-muted">ยังไม่มี Log ในระบบ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal: เพิ่มผู้ใช้ใหม่ -->
<div class="modal fade modal-dark" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('home/add_user') ?>" method="post">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus text-primary me-2"></i>เพิ่มผู้ใช้ใหม่ในระบบ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-white">ชื่อผู้ใช้ (Username):</label>
                        <input type="text" name="username" class="form-control form-control-dark" required placeholder="เช่น player99">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white">รหัสผ่าน (Password):</label>
                        <input type="password" name="password" class="form-control form-control-dark" required placeholder="กำหนดรหัสผ่าน">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white">บทบาท (Role):</label>
                        <select name="role" class="form-select form-control-dark">
                            <option value="player" selected>ผู้เล่นทั่วไป (Player)</option>
                            <option value="admin">ผู้ดูแลระบบ (Admin)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i>บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: แก้ไขผู้ใช้ -->
<div class="modal fade modal-dark" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('home/edit_user') ?>" method="post">
                <input type="hidden" name="id" id="edit_user_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit text-warning me-2"></i>แก้ไขข้อมูลผู้ใช้</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-white">ชื่อผู้ใช้ (Username):</label>
                        <input type="text" name="username" id="edit_username" class="form-control form-control-dark" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white">รหัสผ่านใหม่ (เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยน):</label>
                        <input type="password" name="password" id="edit_password" class="form-control form-control-dark" placeholder="กรอกรหัสผ่านใหม่หากต้องการเปลี่ยน">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white">บทบาท (Role):</label>
                        <select name="role" id="edit_role" class="form-select form-control-dark">
                            <option value="player">ผู้เล่นทั่วไป (Player)</option>
                            <option value="admin">ผู้ดูแลระบบ (Admin)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-warning px-4"><i class="fas fa-save me-1"></i>บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: ดูข้อความแชท -->
<div class="modal fade modal-dark" id="viewChatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: rgba(26, 26, 46, 0.98); border: 1px solid rgba(255,255,255,0.15); border-radius: 20px;">
            <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <h5 class="modal-title text-white"><i class="fas fa-comments text-info me-2"></i>ข้อความในช่อง: <span id="chat_modal_channel" class="text-info"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 450px; overflow-y: auto;">
                <div id="chat_modal_body">
                    <div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> กำลังโหลดข้อความ...</div>
                </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1);">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

<script>
window.escapeHtml = window.escapeHtml || function(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};
var escapeHtml = window.escapeHtml;

function openEditUserModal(id, username, role, realpass) {
    $('#edit_user_id').val(id);
    $('#edit_username').val(username);
    $('#edit_role').val(role || 'player');
    $('#edit_password').val('');
    $('#editUserModal').modal('show');
}

function viewChatMessages(channel) {
    $('#chat_modal_channel').text(channel);
    $('#chat_modal_body').html('<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> กำลังโหลดข้อความ...</div>');
    $('#viewChatModal').modal('show');

    $.get('<?= base_url('home/get_chat_messages/') ?>' + channel, function(msgs) {
        if (!msgs || msgs.length === 0) {
            $('#chat_modal_body').html('<div class="text-center py-4 text-muted">ไม่มีข้อความในช่องนี้</div>');
            return;
        }
        let html = '<div class="d-flex flex-column gap-2">';
        msgs.forEach(function(m) {
            let sender = m.sender || 'Unknown';
            let text = m.message || '';
            let timeStr = m.time ? new Date(m.time * 1000).toLocaleString('th-TH') : '';
            html += `
            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.05); border-left: 4px solid #818cf8;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="text-info"><i class="fas fa-user me-1"></i>${escapeHtml(sender)}</strong>
                    <small class="text-muted">${timeStr}</small>
                </div>
                <div class="text-white" style="word-break: break-word;">${escapeHtml(text)}</div>
            </div>`;
        });
        html += '</div>';
    }, 'json').fail(function() {
        $('#chat_modal_body').html('<div class="text-center py-4 text-danger">เกิดข้อผิดพลาดในการโหลดข้อความ</div>');
    });
}

function loadGameWinStats(gameKey) {
    $('#stats_tbody').html('<tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> กำลังโหลดสถิติ...</td></tr>');
    $.get('<?= base_url('home/get_game_scores/') ?>' + gameKey, function(data) {
        if (!data || data.length === 0) {
            $('#stats_tbody').html('<tr><td colspan="6" class="text-center py-4 text-muted small">ยังไม่มีบันทึกสถิติการชนะในเกมนี้</td></tr>');
            return;
        }
        let html = '';
        data.forEach(function(s, idx) {
            let uName = s.username || s.firebase_key || '-';
            let wins = s.wins || 0;
            let losses = s.losses || 0;
            let played = s.played || (wins + losses);
            let lastWin = s.last_win_at ? new Date(s.last_win_at * 1000).toLocaleString('th-TH') : '-';
            let medal = (idx === 0) ? '🥇 ' : ((idx === 1) ? '🥈 ' : ((idx === 2) ? '🥉 ' : ''));
            html += `
            <tr>
                <td class="text-center"><strong>${medal}${idx + 1}</strong></td>
                <td><strong class="text-white"><i class="fas fa-user me-2 text-primary"></i>${escapeHtml(uName)}</strong></td>
                <td><span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-trophy me-1"></i>${wins} ครั้ง</span></td>
                <td><span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-times me-1"></i>${losses} ครั้ง</span></td>
                <td><span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25 fs-6 px-3 py-1"><i class="fas fa-gamepad me-1"></i>${played} เกม</span></td>
                <td><span class="text-muted">${lastWin}</span></td>
            </tr>`;
        });
        $('#stats_tbody').html(html);
    }, 'json').fail(function() {
        $('#stats_tbody').html('<tr><td colspan="6" class="text-center py-4 text-danger">เกิดข้อผิดพลาดในการโหลดสถิติ</td></tr>');
    });
}

function testAiConnection() {
    const btn = $('#btnTestAi');
    const box = $('#aiTestResult');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังทดสอบ...');
    box.removeClass('d-none alert-success alert-danger alert-warning').addClass('alert-info').html('กำลังส่งคำขอทดสอบไปยัง AI...');

    const payload = {
        provider: $('input[name="provider"]:checked').val() || 'gemini',
        gemini_model: $('#adminGeminiSelect').val() || '',
        gemini_api_key: $('#adminGeminiApiKey').val() || '',
        ollama_url: $('#adminOllamaUrl').val() || '',
        ollama_model: $('#adminOllamaSelect').val() || '',
        opencode_url: $('#adminOpencodeUrl').val() || '',
        opencode_password: $('#adminOpencodePass').val() || '',
        opencode_model: $('#adminOpencodeSelect').val() || ''
    };

    $.post('<?= base_url('home/test_ai_connection') ?>', payload, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-plug me-1"></i>ทดสอบการเชื่อมต่อ AI');
        if (res && res.ok) {
            box.removeClass('alert-info').addClass('alert-success').html(
                `<strong><i class="fas fa-check-circle me-1"></i>เชื่อมต่อสำเร็จ!</strong> Provider: <code>${res.provider}</code> | ความเร็ว: <b>${res.latency_ms} ms</b>`
            );
        } else {
            box.removeClass('alert-info').addClass('alert-warning').html(
                `<strong><i class="fas fa-exclamation-triangle me-1"></i>ไม่พร้อมใช้งาน (${res ? res.provider : '-'})</strong>: ${res && res.error ? res.error : 'ไม่สามารถเชื่อมต่อได้'} (ระบบเกมจะสลับใช้ Offline Story Engine อัตโนมัติ)`
            );
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-plug me-1"></i>ทดสอบการเชื่อมต่อ AI');
        box.removeClass('alert-info').addClass('alert-danger').html('เกิดข้อผิดพลาดในการเรียกเซิร์ฟเวอร์');
    });
}

function syncOllamaModels() {
    const btn = $('#btnSyncOllama');
    const url = $('#adminOllamaUrl').val() || '';
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังดึง...');

    $.get('<?= base_url('home/fetch_ollama_models') ?>', { url: url }, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก Ollama');
        if (res && res.ok && Array.isArray(res.models) && res.models.length > 0) {
            $('#adminOllamaModelsList').val(res.models.join('\n'));
            let opts = '';
            res.models.forEach(m => {
                opts += `<option value="${escapeHtml(m)}">${escapeHtml(m)}</option>`;
            });
            $('#adminOllamaSelect').html(opts);
            $('#aiTestResult').removeClass('d-none alert-danger alert-warning').addClass('alert-success').html(
                `<i class="fas fa-check-circle me-1"></i>พบโมเดลใน Ollama <strong>${res.models.length}</strong> ตัวแล้ว — กด "บันทึกการตั้งค่า AI" เพื่อเก็บลงฐานข้อมูล`
            );
        } else {
            $('#aiTestResult').removeClass('d-none alert-success').addClass('alert-warning').html(
                `<i class="fas fa-exclamation-triangle me-1"></i>Local AI ไม่สามารถเชื่อมต่อได้ (${res && res.error ? escapeHtml(res.error) : 'ไม่พบ Ollama'})`
            );
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก Ollama');
    });
}

function syncGeminiModels() {
    const btn = $('#btnSyncGemini');
    const apiKey = $('#adminGeminiApiKey').val() || '';
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังดึง...');
    $.post('<?= base_url('home/fetch_gemini_models') ?>', { api_key: apiKey }, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก API Key');
        if (res && res.ok && Array.isArray(res.models) && res.models.length > 0) {
            $('#adminGeminiModelsList').val(res.models.join('\n'));
            let opts = '';
            res.models.forEach(m => { opts += `<option value="${escapeHtml(m)}">${escapeHtml(m)}</option>`; });
            $('#adminGeminiSelect').html(opts);
            $('#aiTestResult').removeClass('d-none alert-danger alert-warning').addClass('alert-success').html(
                `<i class="fas fa-check-circle me-1"></i>พบโมเดลที่ Gemini Key รองรับ <strong>${res.models.length}</strong> ตัว — กด "บันทึกการตั้งค่า AI" เพื่อเก็บลง Firebase`
            );
        } else {
            $('#aiTestResult').removeClass('d-none alert-success').addClass('alert-warning').html(
                `<i class="fas fa-exclamation-triangle me-1"></i>ดึงโมเดล Gemini ไม่สำเร็จ: ${res && res.error ? escapeHtml(res.error) : 'ตรวจสอบ API Key'}`
            );
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก API Key');
    });
}

function syncOpencodeModels() {
    const btn = $('#btnSyncOpencode');
    const url = $('#adminOpencodeUrl').val() || '';
    const pass = $('#adminOpencodePass').val() || '';
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>กำลังดึง...');
    $.post('<?= base_url('home/fetch_opencode_models') ?>', { url: url, password: pass }, function(res) {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก OpenCode');
        if (res && res.ok && Array.isArray(res.models) && res.models.length > 0) {
            $('#adminOpencodeModelsList').val(res.models.join('\n'));
            let opts = '';
            res.models.forEach(m => { opts += `<option value="${escapeHtml(m)}">${escapeHtml(m)}</option>`; });
            $('#adminOpencodeSelect').html(opts);
            $('#aiTestResult').removeClass('d-none alert-danger alert-warning').addClass('alert-success').html(
                `<i class="fas fa-check-circle me-1"></i>พบโมเดลใน OpenCode <strong>${res.models.length}</strong> ตัว — กด "บันทึกการตั้งค่า AI" เพื่อเก็บลง Firebase`
            );
        } else {
            $('#aiTestResult').removeClass('d-none alert-success').addClass('alert-warning').html(
                `<i class="fas fa-exclamation-triangle me-1"></i>OpenCode ไม่สามารถเชื่อมต่อได้ (${res && res.error ? escapeHtml(res.error) : 'กรุณาเปิด start-opencode.ps1'})`
            );
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>ดึงโมเดลจาก OpenCode');
    });
}
function filterSystemLogs() {
    const cat = ($('#logFilterCat').val() || '').toLowerCase();
    const lvl = ($('#logFilterLvl').val() || '').toUpperCase();
    const q   = ($('#logFilterText').val() || '').toLowerCase().trim();
    $('#systemLogsTable tbody tr.log-row').each(function() {
        const rowCat = ($(this).data('cat') || '').toString().toLowerCase();
        const rowLvl = ($(this).data('lvl') || '').toString().toUpperCase();
        const txt    = ($(this).text() || '').toLowerCase();
        const okCat  = !cat || rowCat === cat;
        const okLvl  = !lvl || rowLvl === lvl;
        const okQ    = !q || txt.indexOf(q) !== -1;
        $(this).toggle(okCat && okLvl && okQ);
    });
}
</script>
