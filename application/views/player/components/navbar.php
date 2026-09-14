<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dynamic Unified Navbar Component
 * 
 * พารามิเตอร์ที่รองรับ:
 * - $nav_mode   : 'hub' (หน้าเลือกเกม) | 'lobby' (ห้องล็อบบี้) | 'in_game' (ขณะเล่นเกม) (default: 'hub')
 * - $game       : array ข้อมูลเกม (ถ้ามี)
 * - $game_name  : string ชื่อเกม เช่น 'OX (Tic Tac Toe)'
 * - $room_id    : string รหัสห้อง
 * - $leave_url  : string ลิงก์ออกจากห้องเกม (default: base_url('player'))
 */

$nav_mode   = isset($nav_mode) ? $nav_mode : 'hub';
$game_title = isset($game_name) ? $game_name : (isset($game['name']) ? $game['name'] : 'BOARD GAME');
$username   = $this->session->userdata('username');
?>

<style>
    /* Global Viewport Lock - ป้องกันหน้าจอเลื่อนแนวนอน และแก้ปัญหาจอกับ Navbar ไม่เท่ากันบนทุกอุปกรณ์ */
    html, body {
        width: 100% !important;
        max-width: 100vw !important;
        overflow-x: hidden !important;
        box-sizing: border-box !important;
    }

    .player-navbar {
        background: rgba(22, 27, 46, 0.94);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        padding: 0.55rem 1.25rem;
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100% !important;
        max-width: 100vw !important;
        box-sizing: border-box !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
        overflow-x: clip;
    }
    .player-navbar .brand {
        font-size: 1.25rem;
        font-weight: 700;
        background: linear-gradient(135deg, #818cf8 0%, #c084fc 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: transform 0.2s;
        white-space: nowrap;
        min-width: 0;
    }
    .player-navbar .brand:hover {
        transform: scale(1.02);
    }
    .player-navbar .brand-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .player-navbar .user-badge {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        color: #e0e0e0;
        font-family: inherit;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        transition: all 0.2s;
        user-select: none;
        outline: none;
        touch-action: manipulation;
        min-width: 0;
    }
    .player-navbar .user-badge:hover,
    .player-navbar .user-badge:active {
        background: rgba(129, 140, 248, 0.25);
        border-color: rgba(129, 140, 248, 0.5);
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(129, 140, 248, 0.25);
    }
    .player-navbar .btn-logout {
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.3);
        color: #f87171;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.82rem;
        text-decoration: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        touch-action: manipulation;
        white-space: nowrap;
    }
    .player-navbar .btn-logout:hover,
    .player-navbar .btn-logout:active {
        background: rgba(239, 68, 68, 0.3);
        color: #fff;
    }
    .player-navbar .btn-back {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #e0e0e0;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.82rem;
        text-decoration: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        touch-action: manipulation;
        white-space: nowrap;
    }
    .player-navbar .btn-back:hover,
    .player-navbar .btn-back:active {
        background: rgba(255, 255, 255, 0.18);
        color: #fff;
    }
    .player-navbar .btn-leave {
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.35);
        color: #f87171;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.82rem;
        text-decoration: none;
        transition: all 0.2s;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        touch-action: manipulation;
        white-space: nowrap;
    }
    .player-navbar .btn-leave:hover,
    .player-navbar .btn-leave:active {
        background: rgba(239, 68, 68, 0.35);
        color: #fff;
    }
    .player-navbar .widget-btn {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #e0e0e0;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        position: relative;
        touch-action: manipulation;
        white-space: nowrap;
    }
    .player-navbar .widget-btn:hover,
    .player-navbar .widget-btn:active {
        background: rgba(255, 255, 255, 0.14);
        color: #fff;
    }
    .player-navbar .online-dot {
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        display: inline-block;
        box-shadow: 0 0 6px #10b981;
        flex-shrink: 0;
    }
    .player-navbar .widget-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background: #ef4444;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        border-radius: 10px;
        padding: 1px 5px;
        min-width: 16px;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    .player-navbar .room-badge {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(129, 140, 248, 0.3);
        color: #c7d2fe;
        border-radius: 12px;
        padding: 0.3rem 0.65rem;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
    .player-navbar .btn-admin-panel {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #fff;
        padding: 0.35rem 0.8rem;
        border-radius: 20px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        box-shadow: 0 0 10px rgba(245, 158, 11, 0.35);
        transition: all 0.2s;
        touch-action: manipulation;
        white-space: nowrap;
    }
    .player-navbar .btn-admin-panel:hover {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 0 15px rgba(245, 158, 11, 0.5);
    }
    .player-navbar .brand .credit,
    .credit {
        font-size: 9.5px;
        font-weight: 500;
        background: transparent !important;
        -webkit-background-clip: unset !important;
        -webkit-text-fill-color: #c084fc !important;
        color: #c084fc !important;
        align-self: flex-start;
        margin-top: 1px;
        margin-left: 4px;
        opacity: 0.85;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    /* Tablet & Medium Screen Responsive Styles (< 992px) */
    @media (max-width: 991px) {
        .player-navbar {
            padding: 0.45rem 0.75rem;
        }
        .player-navbar .brand {
            font-size: 1.05rem;
            max-width: 130px;
        }
        .player-navbar .brand .credit {
            display: none !important;
        }
        .player-navbar .widget-online-text {
            display: none !important;
        }
        .player-navbar .btn-admin-text {
            display: none !important;
        }
        .player-navbar .btn-logout span {
            display: none !important;
        }
        .player-navbar .btn-logout i {
            margin: 0 !important;
        }
        .player-navbar .user-badge {
            max-width: 105px;
            padding: 0.32rem 0.55rem;
            font-size: 0.78rem;
        }
        .player-navbar .user-badge #navbar-username-text {
            display: inline-block;
            max-width: 55px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }
        .player-navbar .widget-btn {
            padding: 0.32rem 0.55rem;
            font-size: 0.78rem;
        }
        .player-navbar .btn-logout,
        .player-navbar .btn-leave,
        .player-navbar .btn-back {
            padding: 0.32rem 0.6rem;
            font-size: 0.78rem;
        }
    }

    /* Mobile First Responsive Styles (< 576px) */
    @media (max-width: 576px) {
        .player-navbar {
            padding: 0.35rem 0.45rem;
        }
        .player-navbar .brand {
            font-size: 0.95rem;
            max-width: 105px;
        }
        .player-navbar .brand-icon {
            font-size: 1rem;
        }
        .player-navbar .btn-back span,
        .player-navbar .btn-leave span {
            display: none !important;
        }
        .player-navbar .btn-back i,
        .player-navbar .btn-leave i {
            margin: 0 !important;
        }
        .player-navbar .btn-back,
        .player-navbar .btn-leave {
            padding: 0.28rem 0.5rem;
        }
        .player-navbar .user-badge {
            max-width: 80px;
            padding: 0.28rem 0.45rem;
        }
        .player-navbar .user-badge #navbar-username-text {
            max-width: 42px;
        }
        .player-navbar .user-badge .edit-icon {
            display: none !important;
        }
        .player-navbar .btn-admin-panel {
            padding: 0.28rem 0.45rem;
            font-size: 0.75rem;
        }
        .player-navbar .widget-btn {
            padding: 0.28rem 0.45rem;
            font-size: 0.76rem;
        }
    }
</style>

<nav class="player-navbar d-flex justify-content-between align-items-center">

    <!-- ฝั่งซ้าย: โลโก้ & ปุ่มนำทางตามสถานะ -->
    <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0">
        <?php if ($nav_mode === 'in_game'): ?>
            <a class="brand" href="<?= base_url('player') ?>" title="<?= htmlspecialchars($game_title) ?>">
                <i class="fas fa-gamepad brand-icon"></i>
                <span class="brand-text"><?= htmlspecialchars($game_title) ?></span>
                <sup class="credit">by 4GR;waveza4G</sup>
            </a>
            <a href="<?= isset($leave_url) ? $leave_url : base_url('player') ?>" class="btn-leave" onclick="return confirm('คุณแน่ใจว่าต้องการออกจากเกมหรือไม่?')">
                <i class="fas fa-arrow-left me-1"></i><span>ออก</span>
            </a>
            <?php if (!empty($room_id)): ?>
                <span class="room-badge d-none d-lg-inline-flex">
                    <i class="fas fa-door-open text-primary"></i>ห้อง: <strong><?= htmlspecialchars($room_id) ?></strong>
                </span>
            <?php endif; ?>

        <?php elseif ($nav_mode === 'lobby'): ?>
            <a class="brand" href="<?= !empty($room_id) ? base_url('player/leave_lobby/' . $room_id) : base_url('player') ?>">
                <i class="fas fa-gamepad brand-icon"></i>
                <span class="brand-text">BOARD GAME</span>
				<sup class="credit">by 4GR;waveza4G</sup>
            </a>
            <a href="<?= !empty($room_id) ? base_url('player/leave_lobby/' . $room_id) : base_url('player') ?>" class="btn-back">
                <i class="fas fa-arrow-left me-1"></i><span>กลับ</span>
            </a>
            <span class="room-badge d-none d-lg-inline-flex">
                <i class="fas fa-hourglass-half text-warning"></i>ล็อบบี้: <strong><?= htmlspecialchars($game_title) ?></strong>
            </span>

        <?php else: /* 'hub' โหมดหน้าเลือกเกมปกติ */ ?>
            <a class="brand" href="<?= base_url('player') ?>">
                <i class="fas fa-gamepad brand-icon"></i>
                <span class="brand-text">BOARD GAME</span>
				<sup class="credit">by 4GR;waveza4G</sup>
            </a>
        <?php endif; ?>
    </div>

    <!-- ฝั่งขวา: วิดเจ็ตออนไลน์, คำเชิญ, ข้อความแชท, ข้อมูลผู้ใช้, ปุ่มแอดมิน -->
    <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
        <!-- ปุ่มพิเศษสำหรับ Admin: ไปหน้าจัดการข้อมูลระบบ -->
        <?php if ($this->session->userdata('role') === 'admin'): ?>
            <a href="<?= base_url('home') ?>" class="btn-admin-panel" title="ไปหน้าจัดการข้อมูลระบบ">
                <i class="fas fa-screwdriver-wrench"></i><span class="btn-admin-text ms-1">จัดการ</span>
            </a>
        <?php endif; ?>

        <!-- ปุ่มเปิด Modal เพื่อนออนไลน์ & แสดงจำนวนแชทที่ยังไม่ได้อ่าน -->
        <button class="widget-btn" data-bs-toggle="modal" data-bs-target="#onlineFriendsModal" title="ดูเพื่อนออนไลน์และข้อความแชท">
            <span class="online-dot"></span>
            <span class="widget-online-text">ออนไลน์ </span>
            <strong id="navbar-online-count" class="text-success">0</strong>
            <span class="widget-badge" id="navbar-chat-badge" style="display:none; background:#ef4444;" title="ข้อความแชทใหม่">0</span>
        </button>

        <!-- ข้อมูลผู้ใช้ปัจจุบัน (คลิกเพื่อแก้ไขชื่อผู้ใช้และรหัสผ่าน) -->
        <div class="d-flex align-items-center">
            <button type="button" class="user-badge" id="navbar-user-profile-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal" title="คลิกเพื่อแก้ไขชื่อผู้ใช้และรหัสผ่าน" onclick="openEditProfileModal(event)">
                <?php if ($this->session->userdata('role') === 'admin'): ?>
                    <span class="badge bg-warning text-dark me-1" style="font-size:9px;"><i class="fas fa-crown"></i></span>
                <?php else: ?>
                    <i class="fa-solid fa-circle-user me-1"></i>
                <?php endif; ?>
                <span id="navbar-username-text"><?= htmlspecialchars($username) ?></span>
                <i class="fas fa-pen-to-square ms-1 opacity-50 edit-icon" style="font-size:10px;" title="แก้ไขชื่อผู้ใช้ / รหัสผ่าน"></i>
            </button>
        </div>

        <!-- ปุ่มออกจากระบบ (สำหรับโหมด Hub และ Lobby) -->
        <?php if ($nav_mode !== 'in_game'): ?>
            <a href="<?= base_url('auth/logout') ?>" class="btn-logout" title="ออกจากระบบ">
                <i class="fas fa-sign-out-alt me-1"></i><span>ออก</span>
            </a>
        <?php endif; ?>
    </div>
</nav>
