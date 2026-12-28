---
name: project-architecture
description: Core architecture, Firebase RTDB schema, and mandatory blueprint for adding any new board game in boardgamev.2.
---

# Project Architecture & New Game Blueprint

## Tech Stack
- **Backend**: CodeIgniter 3 (PHP) — entry `index.php`, routes `application/config/routes.php`, autoload `application/config/autoload.php`.
- **Realtime State & Storage**: Firebase Realtime Database via `application/libraries/Firebase_lib.php` (`get_all`, `get_by_key`, `update`, `set`, `delete`).
- **Frontend**: Bootstrap 5, jQuery 3.7.0, Font Awesome 6.5.0, iziToast.

## Core Entry Points
- **Game Registry**: `application/views/menugame.php` (loaded via `application/config/games.php` and `application/models/Game_model.php`, which provides `get_route_slug`, `get_firebase_key`, `get_all_firebase_keys`, `find_active_room`).
- **Player Hub & Lobby**: `application/controllers/Player.php` (`index`, `lobby`, `heartbeat`, `get_online_users`, `send_invite`, `get_invitations`, `respond_invite`, `get_lobby_state`, `leave_lobby`, `update_lobby_settings`, `start_lobby_game`, `send_chat`, `get_chat`, `mark_chat_read`, `get_profile`, `update_profile`, `get_game_scores`).
- **Auth**: `application/controllers/Auth.php` (session keys: `logged_in`, `id`, `username`, `role`).
- **Admin Console**: `application/controllers/Home.php` (requires `role === 'admin'`).

## Firebase RTDB Schema
- `presence/{username}`: `{ username, status: 'online'|'playing'|'offline', game, room_id, last_active }`
- `lobbies/{room_id}`: `{ room_id, game_key, host, players: [], status: 'waiting'|'started', settings?: {}, redirect_url?, created }`
- `games/{game_key}/{room_id}`: live game room state
- `game/{game_key}/{username}`: player stats `{ username, wins, losses, played }`
- `invitations/{to_username}/{invite_id}`: `{ id, from, to, game_key, game_name, room_id, time, status }`
- `chats/chat_{u1}_{u2}/messages/{msg_id}`: `{ id, sender, recipient, message, time }` (users sorted alphabetically)
- `unread_chats/{to_username}/{from_username}`: `{ sender, count, last_message, time }`

## Mandatory Blueprint for Adding a New Game
Every new game MUST follow this identical structure so all games share the exact same web architecture:

1. **Single Consistent `{game_key}`**:
   - Use ONE lowercase key across: `menugame.php` key, `route` slug, `routes.php`, `game_rules.php`, `games/{game_key}/{room_id}`, `game/{game_key}/{username}`, and `application/views/games/{game_key}/`.
   - Never split keys (avoid mismatches like `tictactoe` vs `xo`).

2. **Register in `application/views/menugame.php`**:
   - Add entry with `name`, `icon`, `desc`, `players`, `color`, `category`, `status` (`'ready'` or `'coming_soon'`), `route` (`'{game_key}'`).

3. **Add Rules in `application/views/game_rules.php`**:
   - Add `$game_rules_registry['{game_key}']` with `name`, `icon`, `color`, `category`, `players`, `time`, `objective`, `rules`, `win_conditions`, `draw_conditions`, `tips`.

4. **Add Routes in `application/config/routes.php`**:
   - `{game_key}` -> `{game_key}/index`
   - `{game_key}/room/(:any)` -> `{game_key}/room/$1`
   - `{game_key}/get_state/(:any)` -> `{game_key}/get_state/$1`
   - Action endpoints (e.g., `{game_key}/make_move/(:any)`)
   - `{game_key}/rematch/(:any)` -> `{game_key}/rematch/$1`
   - `{game_key}/leave/(:any)` -> `{game_key}/leave/$1`

5. **Create Model `application/models/{Game}_model.php`**:
   - Keep pure game rules, validation, win/draw detection, and `create_initial_room($room_id, $host, $players, ...)` in the model (do not bloat the controller).

6. **Create Controller `application/controllers/{Game}.php`**:
   - `__construct()`: enforce `$this->session->userdata('logged_in')`, load `firebase_lib` and `{Game}_model`.
   - `index()`: generate `{game_key}_<time>_<rand>` and redirect to `{game_key}/room/{room_id}`.
   - `room($room_id)`: load or create room in `games/{game_key}/{room_id}` (reading lobby if present), update `presence/{username}` to `status => 'playing'`, fetch `game/{game_key}/{username}` stats, render `games/{game_key}/game`.
   - `get_state($room_id)`, action handlers, `rematch($room_id)`, `leave($room_id)` (update stats in `game/{game_key}/{username}` and reset presence on leave).

7. **Create Views in `application/views/games/{game_key}/`**:
   - `game.php`: MUST include `player/components/game_head` (or Bootstrap `5.3.3` + jQuery `3.7.0`), `player/components/navbar` (`nav_mode => 'in_game'`, `game_name`, `room_id`, `leave_url`), AND `player/components/game_footer` (`firebase_realtime` + `global_widget`) at the bottom of `<body>` (see `project-ui` skill).
   - **Hybrid Realtime Sync**: Never rely on fast `setInterval` polling alone. Use `window.BoardGameRealtime.watch('games/{game_key}/' + roomId, fetchState, { fallbackMs: 15000, fastPollMs: 1200, debounceMs: 50 })` (WebSocket `onValue` read + PHP controller writes) for ~50–120ms updates.
   - `settingforplay.php` (optional): Auto-detected by `player/lobby.php`. Must expose `window.getPreGameSettings()` and `window.syncPreGameSettingsFromLobby(lobby, isHost)`.

8. **Registry-Driven `Player.php`**:
   - `Player.php` (`lobby`, `respond_invite`, `get_lobby_state`, `leave_lobby`, `start_lobby_game`, `update_profile`) dynamically resolves routes and Firebase keys via `Game_model`. New games do NOT need manual edits to `Player.php` unless they require custom room pre-creation at `start_lobby_game()`.
