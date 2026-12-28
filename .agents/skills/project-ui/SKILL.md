---
name: project-ui
description: Shared UI components, required script/style dependencies, and responsive layout standards for all player and game pages.
---

# Project UI & Component Standards

## Shared UI Components (Mandatory)
Every player-facing page (Hub, Lobby, and ALL in-game views including theme variants) MUST use these shared components:

1. **Shared Head Partial (`application/views/player/components/game_head.php`)**:
   - Standardizes `<meta>`, `<title>`, Google Fonts `Sarabun`, Font Awesome `6.5.0`, Bootstrap `5.3.3` CSS + JS Bundle, and jQuery `3.7.0`.
   - Load inside `<head>`: `$this->load->view('player/components/game_head', ['title' => $title]);`

2. **Unified Navbar (`application/views/player/components/navbar.php`)**:
   - Hub (`player_layout.php`): `$this->load->view('player/components/navbar', ['nav_mode' => 'hub']);`
   - Lobby (`lobby.php`): `$this->load->view('player/components/navbar', ['nav_mode' => 'lobby', 'game' => $game, 'game_key' => $game_key, 'room_id' => $room_id, 'user_stats' => $user_stats]);`
   - In-Game (`games/{game_key}/game.php`):
     ```php
     $this->load->view('player/components/navbar', [
         'nav_mode'   => 'in_game',
         'game_name'  => 'Game Display Name',
         'room_id'    => $room_id,
         'leave_url'  => base_url('{game_key}/leave/' . $room_id),
     ]);
     ```
   - Never hardcode a custom `<header>` or `<nav>` in a game view instead of `player/components/navbar`.

3. **Shared Footer, Hybrid Realtime & Global Widget (`application/views/player/components/game_footer.php` -> `firebase_realtime.php` + `global_widget.php`)**:
   - MUST be loaded before `</body>` on Hub, Lobby, and EVERY in-game page:
     ```php
     <?php $this->load->view('player/components/game_footer'); ?>
     ```
   - Why it is mandatory: loads `window.BoardGameRealtime` (Firebase JS SDK WebSocket `onValue` + automatic polling fallback) and `global_widget.php` (`#onlineFriendsModal`, `#editProfileModal`, `openEditProfileModal(event)`, presence heartbeat, live invites, friend chat, and `.big-popup` iziToast styles).

4. **Flash Notification (`application/views/theme/notify.php`)**:
   - Use `$this->load->view('theme/notify');` for CodeIgniter flashdata (`result`, `message`) instead of duplicating inline iziToast scripts.

5. **Lobby Rules Panel (`application/views/game_rules.php`)**:
   - Auto-rendered in `player/lobby.php`. Add every new game's rules to `$game_rules_registry` using its `{game_key}`.

## Required Dependencies & Load Order
Include these on every player/game page:
- **Google Fonts**: `Sarabun` (`300;400;500;600;700`)
- **Font Awesome**: `6.5.0`
- **Bootstrap 5**: CSS + JS Bundle (standardize on `5.3.3` across all views)
- **jQuery**: `3.7.0` — MUST be loaded **before** `global_widget.php` and game scripts because `global_widget.php` relies on `$`.
- **iziToast**: Included via `global_widget.php` (do not duplicate `.big-popup` CSS in game views).

## Visual & Responsive Standards
- **Theme**: Dark glassmorphism base (`linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%)`), light text `#e0e0e0` / `#ffffff`.
- **Viewport Lock**: Keep `max-width: 100vw; overflow-x: hidden;` (handled by `navbar.php`) so game boards never cause horizontal scrollbars.
- **Breakpoints**: Ensure clean layout on Desktop (`>= 992px`), Tablet (`< 992px`), and Mobile (`< 576px`).

## Cross-Device Playability Standards (Mobile + Tablet + Desktop/PC)
Every game and player page MUST be equally playable, readable, and ergonomic on **both Mobile Phones and Desktop/PC (plus Tablet)**:

### Mobile / Phone (`< 576px`, Touch)
- **Viewport & Safe Area**: Use `viewport-fit=cover`, `min-height: 100dvh`, and `padding-bottom: env(safe-area-inset-bottom)` for notched phones.
- **No Fixed Wide Popups**: Never set `min-width: 500px` on popups/modals; use `min-width: min(92vw, 500px)` and `max-width: 94vw`.
- **Touch Ergonomics**: Apply `touch-action: manipulation; -webkit-tap-highlight-color: transparent;` on all interactive buttons/cells/cards, and guard hover-only lift animations under `@media (hover: none)`.
- **iOS Auto-Zoom Prevention**: Keep `input, select, textarea` at `font-size: 16px` on `<= 576px` screens.
- **Touch Alternatives for Right-Click**: Any game mechanic relying on right-click (e.g., Minesweeper flag) MUST provide an explicit on-screen tap-mode toggle (`Reveal` / `Flag`) in addition to long-press.

### Desktop / PC (`>= 992px`, Mouse & Keyboard) & Tablet (`576px–991px`)
- **Full Mouse & Hover Support**: Support left-click primary actions, right-click (`contextmenu`) secondary actions where applicable, and crisp `:hover` visual feedback on pointer devices (`@media (hover: hover)`).
- **Balanced Wide-Screen Layout**: Keep boards and HUDs centered inside `max-width` containers so they never stretch awkwardly on ultrawide desktop monitors, and utilize multi-column grids on Lobby/Hub.
- **Navbar Protection**: Never override `.player-navbar` padding or flex-wrap with `!important` in game views—preserve single-row responsive behavior across both PC and Mobile.
