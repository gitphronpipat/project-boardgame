---
name: project-checks
description: Pre-edit and post-edit verification checklist for CodeIgniter 3 + Firebase board games.
---

# Project Verification Checklist

Run these checks whenever adding a new game or modifying shared player/game files:

## 1. PHP Syntax Check
- Run `php -l <file>` on every modified or newly created PHP controller, model, config, and view.

## 2. Shared Component Wiring Check
- Confirm every `application/views/games/*/game.php` (and any alternate theme view) loads:
  1. `player/components/navbar` with `nav_mode => 'in_game'` and valid `leave_url`.
  2. `player/components/game_footer` (which loads `player/global_widget`) before `</body>`.
  3. jQuery `3.7.0` and Bootstrap `5.3.3` JS Bundle.
- Without `game_footer` (`global_widget`) + jQuery, Navbar buttons (`Online Friends`, `Edit Profile`) fail silently or throw `openEditProfileModal is not defined`.

## 3. Registry & Routing Parity
For every game in `application/views/menugame.php` with `'status' => 'ready'`:
- Entry exists in `application/views/game_rules.php` under the same `{game_key}`.
- Routes exist in `application/config/routes.php` (`index`, `room`, `get_state`, actions, `rematch`, `leave`).
- Controller exists at `application/controllers/{Game}.php` with auth guard in `__construct()`.
- Model exists at `application/models/{Game}_model.php` for game logic and initial state.
- View exists at `application/views/games/{game_key}/game.php`.

## 4. `Player.php` Lifecycle Check
Verify the `{game_key}` works end-to-end across `application/controllers/Player.php`:
- `lobby()`: detects existing room in `games/{game_key}`.
- `respond_invite()`: redirects accepted invite to `{game_key}/room/{room_id}` if started.
- `get_lobby_state()`: detects started room in `games/{game_key}`.
- `leave_lobby()`: does NOT delete lobby if `games/{game_key}/{room_id}` is active.
- `start_lobby_game()`: creates initial room or redirects cleanly with settings.
- `update_profile()`: migrates `game/{game_key}/{username}` stats when username changes.

## 5. Cross-Device Readiness Check (Mobile + PC)
- **Mobile (`<= 576px`, Touch)**: Verify zero fixed `min-width: 500px` popups remain (`min-width: min(92vw, 500px)` instead), `@media (max-width: 576px)` rules exist, `100dvh` + `safe-area-inset-bottom` are applied, and any right-click game action has an explicit mobile tap-mode toggle (e.g., `setTouchActionMode` in Minesweeper).
- **Desktop / PC (`>= 992px`, Mouse)**: Verify mouse left-click + right-click (`contextmenu`) work where applicable, `max-width` containers keep boards centered/balanced on wide screens, `:hover` feedback works on pointer devices without getting stuck on touchscreens, and `.player-navbar` is not overridden with `!important`.

## 6. Known Pitfalls
- Avoid key mismatches (e.g., `tictactoe` in `menugame.php` vs `xo` in routes/Firebase).
- Check `application/config/autoload.php` for invalid empty entries in `$autoload['libraries']`.
- Check for UTF-8 encoding corruption (mojibake) in Thai strings after editing views.
