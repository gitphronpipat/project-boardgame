<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dnd Controller — AI D&D Adventure (1–15 คน)
 * เฟส 1 (voting_story): สุ่ม 10 เรื่อง (+5 ไม่ซ้ำ) & โหวต/สุ่มเลือก
 * เฟส 2 (selecting_character): เลือกตัวละคร 8 อาชีพ (ซ้ำได้) หรือสุ่ม
 * เฟส 3 (playing): สุ่มลำดับเทิร์น, ทอยเต๋า d20 เฉพาะตาเสี่ยง, AI ดำเนินเรื่อง
 */
class Dnd extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
        $this->load->library('firebase_lib');
        $this->load->library('ai_lib');
        $this->load->library('system_log');
        $this->load->model('Dnd_model', 'dnd_model');
    }

    public function index()
    {
        $room_id = 'dnd_' . time() . '_' . rand(100, 999);
        redirect('dnd/room/' . $room_id);
    }

    public function room($room_id = null)
    {
        if (empty($room_id)) {
            redirect('player');
        }

        $username = $this->session->userdata('username');
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);

        if (!$room) {
            $lobby = $this->firebase_lib->get_by_key('lobbies', $room_id);
            $players  = ($lobby && !empty($lobby['players'])) ? $lobby['players'] : [$username];
            $host     = ($lobby && !empty($lobby['host'])) ? $lobby['host'] : $username;
            $settings = ($lobby && isset($lobby['settings']) && is_array($lobby['settings'])) ? $lobby['settings'] : [];

            $room = $this->dnd_model->create_initial_room($room_id, $host, $players, $settings);
            $this->firebase_lib->set('games/dnd', $room_id, $room);
            $this->system_log->record('INFO', 'Dnd::room', 'สร้างห้อง D&D ใหม่: ' . $room_id, [
                'room_id'       => $room_id,
                'host'          => $host,
                'players_count' => count($players),
            ], 'game');
        } else {
            $players = isset($room['players']) && is_array($room['players']) ? $room['players'] : [];
            if (!in_array($username, $players) && count($players) < 15) {
                $players[] = $username;
                $room['players'] = $players;
                if (!isset($room['party']) || !is_array($room['party'])) {
                    $room['party'] = [];
                }
                if (!isset($room['party'][$username])) {
                    $role_keys = array_keys($this->dnd_model->classes);
                    $default_role = $role_keys[(count($players) - 1) % count($role_keys)];
                    $room['party'][$username] = $this->dnd_model->create_member_state($username, $default_role, false);
                }
                $update = [
                    'players'    => $players,
                    'party'      => $room['party'],
                    'updated_at' => time(),
                ];
                if (!empty($room['turn_order']) && is_array($room['turn_order'])) {
                    $room['turn_order'][] = $username;
                    $update['turn_order'] = $room['turn_order'];
                }
                $this->firebase_lib->update('games/dnd', $room_id, $update);
            }
        }

        $this->firebase_lib->update('presence', $username, [
            'username'    => $username,
            'status'      => 'playing',
            'game'        => 'AI D&D Adventure',
            'room_id'     => $room_id,
            'last_active' => time(),
        ]);

        $user_stats = $this->firebase_lib->get_by_key('game/dnd', $username);
        $my_wins   = (is_array($user_stats) && isset($user_stats['wins'])) ? (int)$user_stats['wins'] : 0;
        $my_losses = (is_array($user_stats) && isset($user_stats['losses'])) ? (int)$user_stats['losses'] : 0;
        $my_played = (is_array($user_stats) && isset($user_stats['played'])) ? (int)$user_stats['played'] : ($my_wins + $my_losses);

        $ai_cfg = $this->ai_lib->get_settings();

        $data = [
            'title'       => 'AI D&D Adventure — ห้อง ' . $room_id,
            'room_id'     => $room_id,
            'username'    => $username,
            'room'        => $room,
            'classes'     => $this->dnd_model->classes,
            'ai_provider' => $ai_cfg['provider'],
            'user_stats'  => [
                'wins'   => $my_wins,
                'losses' => $my_losses,
                'played' => $my_played,
            ],
        ];

        $this->load->view('games/dnd/game', $data);
    }

    public function get_state($room_id)
    {
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'closed',
                'message' => 'ไม่พบห้องเกมนี้หรือถูกปิดไปแล้ว',
            ]));
        }

        $ai_cfg = $this->ai_lib->get_settings();
        $room['active_ai_provider'] = !empty($room['ai_provider']) ? $room['ai_provider'] : $ai_cfg['provider'];
        $default_mod = ($room['active_ai_provider'] === 'ollama') ? $ai_cfg['ollama_model'] : (($room['active_ai_provider'] === 'opencode') ? $ai_cfg['opencode_model'] : $ai_cfg['gemini_model']);
        $room['active_ai_model']    = !empty($room['ai_model']) ? $room['ai_model'] : $default_mod;

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($room));
    }

    public function ai_options()
    {
        $cfg = $this->ai_lib->get_settings();
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'provider'        => $cfg['provider'],
                'gemini_model'    => $cfg['gemini_model'],
                'gemini_models'   => $cfg['gemini_models'],
                'ollama_model'    => $cfg['ollama_model'],
                'ollama_models'   => $cfg['ollama_models'],
                'opencode_model'  => $cfg['opencode_model'],
                'opencode_models' => $cfg['opencode_models'],
                'has_gemini_key'  => ($cfg['has_env_key'] || $cfg['has_saved_key']),
            ]));
    }

    public function check_ai_status()
    {
        $provider = trim((string)$this->input->get_post('provider'));
        if (!in_array($provider, ['gemini', 'ollama', 'opencode', 'offline'], true)) {
            $provider = 'gemini';
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($this->ai_lib->check_provider_status($provider)));
    }

    public function preflight_check()
    {
        $provider = trim((string)$this->input->get_post('provider'));
        $model    = trim((string)$this->input->get_post('model'));
        if (!in_array($provider, ['gemini', 'ollama', 'opencode', 'offline'], true)) {
            $provider = 'gemini';
        }
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($this->ai_lib->preflight_check($provider, $model)));
    }

    public function switch_ai($room_id)
    {
        $username = $this->session->userdata('username');
        $provider = trim((string)$this->input->post('provider'));
        $model    = trim((string)$this->input->post('model'));

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || $room['host'] !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'ok'      => false,
                'message' => 'เฉพาะ Host เท่านั้นที่เปลี่ยน AI ของห้องได้',
            ]));
        }

        if (!in_array($provider, ['gemini', 'ollama', 'opencode', 'offline'], true)) {
            $provider = 'gemini';
        }

        $probe = $this->ai_lib->preflight_check($provider, $model);
        if (!$probe['ok']) {
            $this->system_log->record('ERROR', 'Dnd::switch_ai', 'สลับ AI ในห้องไม่สำเร็จ: ' . (isset($probe['message']) ? $probe['message'] : ''), [
                'room_id'  => $room_id,
                'provider' => $provider,
                'model'    => $model,
                'code'     => isset($probe['code']) ? $probe['code'] : '',
            ], 'ai');
            return $this->output->set_content_type('application/json')->set_output(json_encode($probe));
        }

        $this->firebase_lib->update('games/dnd', $room_id, [
            'ai_provider'    => $provider,
            'ai_model'       => ($provider === 'offline') ? 'offline' : $probe['model'],
            'last_ai_notice' => '',
            'updated_at'     => time(),
        ]);

        $this->system_log->record('INFO', 'Dnd::switch_ai', 'Host เปลี่ยน AI เป็น ' . strtoupper($provider) . ' (' . $probe['model'] . ')', [
            'room_id'  => $room_id,
            'provider' => $provider,
            'model'    => $probe['model'],
        ], 'game');

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'ok'       => true,
            'provider' => $provider,
            'model'    => $probe['model'],
            'message'  => 'เปลี่ยนไปใช้ ' . strtoupper($provider) . ' (' . $probe['model'] . ') เรียบร้อย!',
        ]));
    }

    // ============================================================
    //  PHASE 1: โหวตและสุ่มเนื้อเรื่อง + เป้าหมาย
    // ============================================================

    public function vote_story($room_id)
    {
        $username = $this->session->userdata('username');
        $story_id = trim((string)$this->input->post('story_id'));

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || (isset($room['phase']) && $room['phase'] !== 'voting_story')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error']));
        }

        $this->firebase_lib->update('games/dnd/' . $room_id . '/story_votes', $username, $story_id);
        $this->firebase_lib->update('games/dnd', $room_id, ['updated_at' => time()]);

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok']));
    }

    /**
     * สุ่มตัวเลือกใหม่อีก 5 เรื่องจากคลังกว้าง (ไม่ซ้ำกับที่เคยแสดง)
     */
    public function reroll_stories($room_id)
    {
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || (isset($room['phase']) && $room['phase'] !== 'voting_story')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error']));
        }

        $seen = isset($room['seen_story_ids']) && is_array($room['seen_story_ids']) ? $room['seen_story_ids'] : [];
        $new_options = $this->dnd_model->pick_story_options(5, $seen);
        foreach ($new_options as $opt) {
            if (!in_array($opt['id'], $seen, true)) {
                $seen[] = $opt['id'];
            }
        }
        if (count($seen) >= count($this->dnd_model->story_pool)) {
            $seen = array_map(function ($s) { return $s['id']; }, $new_options);
        }

        $this->firebase_lib->update('games/dnd', $room_id, [
            'story_options'  => $new_options,
            'seen_story_ids' => $seen,
            'story_votes'    => [],
            'updated_at'     => time(),
        ]);

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok']));
    }

    /**
     * สรุปผลโหวต (หรือสุ่มเรื่องถ้ากดสุ่ม) -> เข้าสู่เฟสเลือกตัวละคร 8 อาชีพ
     */
    public function finalize_story($room_id)
    {
        $username = $this->session->userdata('username');
        $is_random = ($this->input->post('random') === '1');

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || $room['host'] !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'เฉพาะ Host เท่านั้น']));
        }

        $options = isset($room['story_options']) && is_array($room['story_options']) ? $room['story_options'] : [];
        if (empty($options)) {
            $options = $this->dnd_model->pick_story_options(5, []);
        }

        $chosen = null;
        if ($is_random) {
            $chosen = $options[array_rand($options)];
        } else {
            $votes = isset($room['story_votes']) && is_array($room['story_votes']) ? $room['story_votes'] : [];
            $tally = [];
            foreach ($votes as $v) {
                $tally[$v] = isset($tally[$v]) ? ($tally[$v] + 1) : 1;
            }
            if (!empty($tally)) {
                arsort($tally);
                $top_id = key($tally);
                foreach ($options as $opt) {
                    if ($opt['id'] === $top_id) {
                        $chosen = $opt;
                        break;
                    }
                }
            }
            if (!$chosen) {
                $chosen = $options[array_rand($options)];
            }
        }

        $this->firebase_lib->update('games/dnd', $room_id, [
            'phase'          => 'selecting_character',
            'status'         => 'selecting_character',
            'story_theme'    => $chosen['world'],
            'goal_objective' => $chosen['goal'],
            'story_summary'  => "ปาร์ตี้กำลังเตรียมตัวเข้าสู่ {$chosen['world']} เพื่อ {$chosen['goal']}",
            'updated_at'     => time(),
        ]);

        $this->system_log->record('INFO', 'Dnd::finalize_story', 'เลือกเนื้อเรื่อง: ' . $chosen['world'], [
            'room_id' => $room_id,
            'world'   => $chosen['world'],
            'goal'    => $chosen['goal'],
            'random'  => $is_random,
        ], 'game');

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok', 'chosen' => $chosen]));
    }

    // ============================================================
    //  PHASE 2: เลือกตัวละคร (8 ตัวเลือก ซ้ำได้ หรือสุ่ม)
    // ============================================================

    public function choose_role($room_id)
    {
        $username  = $this->session->userdata('username');
        $role_key  = trim((string)$this->input->post('role'));
        $is_random = ($this->input->post('random') === '1');

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'ไม่พบห้องเกม']));
        }

        if ($is_random || !isset($this->dnd_model->classes[$role_key])) {
            $keys = array_keys($this->dnd_model->classes);
            $role_key = $keys[array_rand($keys)];
        }

        $member = $this->dnd_model->create_member_state($username, $role_key, true);
        $this->firebase_lib->update('games/dnd/' . $room_id . '/party', $username, $member);
        $this->firebase_lib->update('games/dnd', $room_id, ['updated_at' => time()]);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'ok',
            'member' => $member,
        ]));
    }

    /**
     * เริ่มผจญภัยจริง: สุ่มลำดับเทิร์นผู้เล่นทุกคนและเปิดฉากเนื้อเรื่อง
     */
    public function start_adventure($room_id)
    {
        $username = $this->session->userdata('username');
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || $room['host'] !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'เฉพาะ Host เท่านั้นที่เริ่มเกมได้']));
        }

        $players = isset($room['players']) && is_array($room['players']) ? $room['players'] : [$username];
        $turn_order = array_values($players);
        shuffle($turn_order);

        $opening = "การผจญภัยเริ่มต้นขึ้น! ปาร์ตี้ " . count($players) . " นักผจญภัยก้าวเข้าสู่「{$room['story_theme']}」 โดยมีเป้าหมายคือ「{$room['goal_objective']}」 ลำดับเทิร์นแรกเป็นของ {$turn_order[0]}!";

        $this->firebase_lib->update('games/dnd', $room_id, [
            'phase'              => 'playing',
            'status'             => 'playing',
            'turn_order'         => $turn_order,
            'current_turn_index' => 0,
            'round'              => 1,
            'quest_progress'     => 0,
            'current_dc'         => 11,
            'narrative'          => $opening,
            'choices'            => [
                'สำรวจร่องรอยและสภาพแวดล้อมรอบตัว',
                'บุกเปิดเส้นทางข้างหน้าอย่างกล้าหาญ',
                'ใช้ทักษะเฉพาะตัวตรวจสอบภัยอันตราย',
                'พูดคุยวางแผนกับเพื่อนร่วมปาร์ตี้',
            ],
            'history'            => [
                ['round' => 0, 'text' => $opening, 'provider' => 'system'],
            ],
            'last_roll'          => null,
            'updated_at'         => time(),
        ]);

        $this->system_log->record('INFO', 'Dnd::start_adventure', 'เริ่มผจญภัย D&D เฟส 3 (' . count($players) . ' คน)', [
            'room_id'     => $room_id,
            'players'     => count($players),
            'ai_provider' => !empty($room['ai_provider']) ? $room['ai_provider'] : 'default',
            'ai_model'    => !empty($room['ai_model']) ? $room['ai_model'] : '',
        ], 'game');

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok']));
    }

    // ============================================================
    //  PHASE 3: เล่นแบบสลับเทิร์นสุ่ม (Turn-Based + Smart d20 + AI)
    // ============================================================

    public function play_turn($room_id)
    {
        $username    = $this->session->userdata('username');
        $action_text = trim((string)$this->input->post('action'));

        if ($action_text === '') {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'กรุณาเลือกหรือพิมพ์การกระทำ']));
        }

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || (isset($room['status']) && $room['status'] !== 'playing')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'ไม่สามารถเล่นเทิร์นนี้ได้']));
        }

        $turn_order = isset($room['turn_order']) && is_array($room['turn_order']) ? $room['turn_order'] : $room['players'];
        $turn_idx   = isset($room['current_turn_index']) ? (int)$room['current_turn_index'] : 0;
        $active_player = isset($turn_order[$turn_idx]) ? $turn_order[$turn_idx] : $room['host'];

        if ($active_player !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'error',
                'message' => 'ตอนนี้เป็นเทิร์นของ ' . $active_player,
            ]));
        }

        $party  = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $member = isset($party[$username]) ? $party[$username] : $this->dnd_model->create_member_state($username, 'warrior', true);

        $needs_roll = $this->dnd_model->requires_dice_roll($action_text);
        $roll_info  = $needs_roll
            ? $this->dnd_model->roll_d20($member['role'])
            : ['raw' => 0, 'bonus' => 0, 'total' => 0, 'crit' => 'normal', 'needed_roll' => false];

        $action_clean = mb_substr(strip_tags($action_text), 0, 180);
        list($sys_prompt, $user_prompt) = $this->dnd_model->build_turn_ai_prompts($room, $username, $action_clean, $roll_info);

        $override = [
            'provider' => !empty($room['ai_provider']) ? $room['ai_provider'] : '',
            'model'    => !empty($room['ai_model']) ? $room['ai_model'] : '',
        ];
        $ai_res = $this->ai_lib->generate_json($sys_prompt, $user_prompt, 650, $override);

        $used_provider = 'offline';
        $used_model    = 'offline';
        $ai_notice     = '';

        if ($ai_res['ok'] && is_array($ai_res['data']) && !empty($ai_res['data']['narrative'])) {
            $result        = $ai_res['data'];
            $used_provider = $ai_res['provider'];
            $used_model    = isset($ai_res['model']) ? $ai_res['model'] : '';
        } else {
            if ($override['provider'] === 'ollama' || $override['provider'] === 'opencode') {
                $label = ($override['provider'] === 'opencode') ? 'OpenCode' : 'Local AI';
                $fallback_res = $this->ai_lib->generate_json($sys_prompt, $user_prompt, 650, ['provider' => 'gemini']);
                if ($fallback_res['ok'] && is_array($fallback_res['data']) && !empty($fallback_res['data']['narrative'])) {
                    $result        = $fallback_res['data'];
                    $used_provider = 'gemini';
                    $used_model    = isset($fallback_res['model']) ? $fallback_res['model'] : '';
                    $ai_notice     = $label . ' ไม่สามารถเชื่อมต่อได้ — ระบบบังคับสลับมาใช้ Gemini AI แทนแล้ว';
                } else {
                    $result    = $this->dnd_model->generate_offline_round($room, $username, $action_clean, $roll_info);
                    $ai_notice = (isset($fallback_res['error_code']) && ($fallback_res['error_code'] === 'gemini_quota_exceeded' || $fallback_res['error_code'] === 'quota_exceeded'))
                        ? $label . ' หมดโควตา/เชื่อมต่อไม่ได้ และ Gemini หมดโควตา — กดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน'
                        : $label . ' ไม่สามารถเชื่อมต่อได้ — กดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน';
                }
            } elseif (isset($ai_res['error_code']) && ($ai_res['error_code'] === 'gemini_quota_exceeded' || $ai_res['error_code'] === 'quota_exceeded')) {
                $result    = $this->dnd_model->generate_offline_round($room, $username, $action_clean, $roll_info);
                $bad_mod   = !empty($override['model']) ? $override['model'] : $override['provider'];
                $ai_notice = 'โมเดล ' . $bad_mod . ' หมด Token/โควตาแล้ว! กรุณากดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน';
            } elseif (isset($ai_res['error_code']) && $ai_res['error_code'] === 'gemini_no_key') {
                $result    = $this->dnd_model->generate_offline_round($room, $username, $action_clean, $roll_info);
                $ai_notice = 'ยังไม่ได้ตั้งค่า Gemini API Key — ใช้ Offline Story ชั่วคราว';
            } else {
                $result = $this->dnd_model->generate_offline_round($room, $username, $action_clean, $roll_info);
            }
        }

        $hp_delta    = isset($result['hp_delta']) ? max(-10, min(8, (int)$result['hp_delta'])) : 0;
        $quest_delta = isset($result['quest_delta']) ? max(0, min(35, (int)$result['quest_delta'])) : 15;
        $next_dc     = isset($result['next_dc']) ? max(8, min(18, (int)$result['next_dc'])) : 12;
        $reward_item = isset($result['reward_item']) ? trim((string)$result['reward_item']) : '';

        $new_progress = min(100, (int)$room['quest_progress'] + $quest_delta);

        // อัปเดต HP ของเจ้าของเทิร์น (และปาร์ตี้กรณีโดนผลกระทบหมู่)
        if ($hp_delta !== 0 && isset($party[$username])) {
            $party[$username]['hp'] = max(0, min((int)$party[$username]['max_hp'], (int)$party[$username]['hp'] + $hp_delta));
        }
        if ($reward_item !== '' && isset($party[$username])) {
            $items = isset($party[$username]['items']) && is_array($party[$username]['items']) ? $party[$username]['items'] : [];
            if (!in_array($reward_item, $items) && count($items) < 8) {
                $items[] = $reward_item;
                $party[$username]['items'] = $items;
            }
        }

        $alive_count = 0;
        foreach ($party as $m) {
            if ((int)$m['hp'] > 0) $alive_count++;
        }

        $new_status = 'playing';
        $winner = null;
        if ($new_progress >= 100) {
            $new_status = 'won';
            $winner = 'party';
        } elseif ($alive_count === 0) {
            $new_status = 'lost';
            $winner = 'dungeon';
        }

        // เลื่อนเทิร์นไปยังผู้เล่นที่ยังมีชีวิตคนถัดไปในลำดับสุ่ม
        $next_turn_idx = $this->_next_alive_turn_index($turn_order, $party, $turn_idx);

        $choices = (isset($result['choices']) && is_array($result['choices']) && count($result['choices']) >= 2)
            ? array_slice(array_values($result['choices']), 0, 4)
            : [
                'เดินหน้าสำรวจเส้นทางต่อไป',
                'ตรวจสอบรอบตัวและวางแผน',
                'โจมตีหรือใช้ทักษะเฉพาะตัว',
                'ช่วยเหลือและรักษาเพื่อนร่วมทีม',
            ];

        $history = isset($room['history']) && is_array($room['history']) ? $room['history'] : [];
        $history[] = [
            'round'    => (int)$room['round'],
            'actor'    => $username,
            'text'     => (string)$result['narrative'],
            'provider' => $used_provider,
        ];
        if (count($history) > 10) {
            $history = array_slice($history, -10);
        }

        $update_data = [
            'round'              => (int)$room['round'] + 1,
            'quest_progress'     => $new_progress,
            'narrative'          => (string)$result['narrative'],
            'story_summary'      => !empty($result['summary']) ? (string)$result['summary'] : $room['story_summary'],
            'choices'            => $choices,
            'current_dc'         => $next_dc,
            'party'              => $party,
            'current_turn_index' => $next_turn_idx,
            'last_roll'          => [
                'actor'       => $username,
                'action'      => $action_clean,
                'dc'          => (int)$room['current_dc'],
                'needed_roll' => $roll_info['needed_roll'],
                'raw'         => $roll_info['raw'],
                'bonus'       => $roll_info['bonus'],
                'total'       => $roll_info['total'],
                'crit'        => $roll_info['crit'],
            ],
            'history'            => array_values($history),
            'last_provider'      => $used_provider,
            'ai_model'           => ($used_model !== '' && $used_model !== 'offline') ? $used_model : (isset($room['ai_model']) ? $room['ai_model'] : ''),
            'last_ai_notice'     => $ai_notice,
            'status'             => $new_status,
            'winner'             => $winner,
            'updated_at'         => time(),
        ];

        $this->firebase_lib->update('games/dnd', $room_id, $update_data);

        $log_level = ($ai_notice !== '') ? 'WARN' : 'INFO';
        $this->system_log->record($log_level, 'Dnd::play_turn', 'เทิร์น #' . (int)$room['round'] . ': ' . $action_clean . ($ai_notice !== '' ? ' | ' . $ai_notice : ''), [
            'room_id'       => $room_id,
            'round'         => (int)$room['round'],
            'used_provider' => $used_provider,
            'used_model'    => $used_model,
            'roll_total'    => $roll_info['needed_roll'] ? $roll_info['total'] : null,
            'hp_delta'      => $hp_delta,
            'progress'      => $new_progress,
            'outcome'       => $new_status,
        ], 'game');

        if ($new_status === 'won' || $new_status === 'lost') {
            $is_win = ($new_status === 'won');
            foreach (array_keys($party) as $p_name) {
                $this->_record_stats($p_name, $is_win);
            }
        }

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'status'   => 'ok',
            'provider' => $used_provider,
            'outcome'  => $new_status,
        ]));
    }

    public function skip_turn($room_id)
    {
        $username = $this->session->userdata('username');
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || $room['host'] !== $username || (isset($room['status']) && $room['status'] !== 'playing')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error']));
        }

        $turn_order = isset($room['turn_order']) && is_array($room['turn_order']) ? $room['turn_order'] : $room['players'];
        $party      = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $turn_idx   = isset($room['current_turn_index']) ? (int)$room['current_turn_index'] : 0;
        $next_idx   = $this->_next_alive_turn_index($turn_order, $party, $turn_idx);

        $this->firebase_lib->update('games/dnd', $room_id, [
            'current_turn_index' => $next_idx,
            'updated_at'         => time(),
        ]);

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok']));
    }

    private function _next_alive_turn_index($turn_order, $party, $current_idx)
    {
        $n = count($turn_order);
        if ($n === 0) return 0;
        for ($step = 1; $step <= $n; $step++) {
            $idx = ($current_idx + $step) % $n;
            $p   = $turn_order[$idx];
            if (!isset($party[$p]) || (int)$party[$p]['hp'] > 0) {
                return $idx;
            }
        }
        return ($current_idx + 1) % $n;
    }

    private function _record_stats($username, $is_win)
    {
        $stat = $this->firebase_lib->get_by_key('game/dnd', $username);
        $wins   = (is_array($stat) && isset($stat['wins'])) ? (int)$stat['wins'] : 0;
        $losses = (is_array($stat) && isset($stat['losses'])) ? (int)$stat['losses'] : 0;
        $played = (is_array($stat) && isset($stat['played'])) ? (int)$stat['played'] : ($wins + $losses);

        if ($is_win) {
            $wins++;
        } else {
            $losses++;
        }
        $played++;

        $this->firebase_lib->update('game/dnd', $username, [
            'username'    => $username,
            'wins'        => $wins,
            'losses'      => $losses,
            'played'      => $played,
            'last_win_at' => $is_win ? time() : (isset($stat['last_win_at']) ? $stat['last_win_at'] : 0),
        ]);
    }

    public function rematch($room_id)
    {
        $username = $this->session->userdata('username');
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || $room['host'] !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'เฉพาะ Host เท่านั้นที่เริ่มรอบใหม่ได้']));
        }

        $new_room = $this->dnd_model->create_initial_room($room_id, $room['host'], $room['players'], [
            'ai_provider' => isset($room['ai_provider']) ? $room['ai_provider'] : 'gemini',
            'ai_model'    => isset($room['ai_model']) ? $room['ai_model'] : '',
        ]);
        $this->firebase_lib->set('games/dnd', $room_id, $new_room);

        return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'ok']));
    }

    public function leave($room_id = null)
    {
        $username = $this->session->userdata('username');
        if ($room_id) {
            $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
            if ($room) {
                $players = isset($room['players']) && is_array($room['players']) ? $room['players'] : [];
                $players = array_values(array_filter($players, function ($p) use ($username) {
                    return $p !== $username;
                }));
                if (empty($players) || (isset($room['host']) && $room['host'] === $username)) {
                    $this->firebase_lib->delete('games/dnd', $room_id);
                    $this->firebase_lib->delete('lobbies', $room_id);
                } else {
                    $party = isset($room['party']) ? $room['party'] : [];
                    unset($party[$username]);
                    $turn_order = isset($room['turn_order']) && is_array($room['turn_order'])
                        ? array_values(array_filter($room['turn_order'], function ($p) use ($username) { return $p !== $username; }))
                        : [];
                    $this->firebase_lib->update('games/dnd', $room_id, [
                        'players'            => $players,
                        'party'              => $party,
                        'turn_order'         => $turn_order,
                        'current_turn_index' => 0,
                    ]);
                }
            }
        }

        if ($username) {
            $this->firebase_lib->update('presence', $username, [
                'status'      => 'online',
                'game'        => '',
                'room_id'     => '',
                'last_active' => time(),
            ]);
        }

        redirect('player');
    }
}
