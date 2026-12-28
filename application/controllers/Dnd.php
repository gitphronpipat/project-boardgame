<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dnd Controller — AI D&D Adventure (1–15 คน)
 * รองรับ Solo และ Co-op Party 1–15 คน ใช้ Round-Based Batch เพื่อประหยัด Token
 * และรองรับทั้ง Gemini Cloud, Local Ollama และ Offline Story Engine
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
            $players = ($lobby && !empty($lobby['players'])) ? $lobby['players'] : [$username];
            $host    = ($lobby && !empty($lobby['host'])) ? $lobby['host'] : $username;
            $settings = ($lobby && isset($lobby['settings']) && is_array($lobby['settings'])) ? $lobby['settings'] : [];

            $room = $this->dnd_model->create_initial_room($room_id, $host, $players, $settings);
            $this->firebase_lib->set('games/dnd', $room_id, $room);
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
                    $room['party'][$username] = $this->dnd_model->create_member_state($username, $default_role);
                }
                $this->firebase_lib->update('games/dnd', $room_id, [
                    'players'    => $players,
                    'party'      => $room['party'],
                    'updated_at' => time(),
                ]);
            }
        }

        // อัปเดต Presence
        $this->firebase_lib->update('presence', $username, [
            'username'    => $username,
            'status'      => 'playing',
            'game'        => 'AI D&D Adventure',
            'room_id'     => $room_id,
            'last_active' => time(),
        ]);

        // ดึงสถิติของผู้เล่น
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
                'status' => 'closed',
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

    /**
     * คืนรายชื่อ Provider & Model Catalog จาก Firebase (ไม่ส่ง API Key)
     */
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

    /**
     * ตรวจสอบว่า Local AI, OpenCode หรือ Gemini พร้อมใช้งานหรือไม่
     */
    public function check_ai_status()
    {
        $provider = trim((string)$this->input->get_post('provider'));
        if (!in_array($provider, ['gemini', 'ollama', 'opencode', 'offline'], true)) {
            $provider = 'gemini';
        }
        $status = $this->ai_lib->check_provider_status($provider);
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($status));
    }

    /**
     * ยิงทดสอบจริง 1 ครั้งก่อนเริ่มเกม (Preflight Check)
     * หากโมเดลหมด Token/โควตา หรือเชื่อมต่อไม่ได้ จะบล็อกไม่ให้เริ่มเกมและแจ้งให้เปลี่ยนโมเดล
     */
    public function preflight_check()
    {
        $provider = trim((string)$this->input->get_post('provider'));
        $model    = trim((string)$this->input->get_post('model'));
        if (!in_array($provider, ['gemini', 'ollama', 'opencode', 'offline'], true)) {
            $provider = 'gemini';
        }
        $res = $this->ai_lib->preflight_check($provider, $model);
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($res));
    }

    /**
     * เปลี่ยน AI / โมเดลกลางเกม (สำหรับ Host กรณีโมเดลเดิมหมด Token กลางทาง)
     */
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
            return $this->output->set_content_type('application/json')->set_output(json_encode($probe));
        }

        $this->firebase_lib->update('games/dnd', $room_id, [
            'ai_provider'    => $provider,
            'ai_model'       => ($provider === 'offline') ? 'offline' : $probe['model'],
            'last_ai_notice' => '',
            'updated_at'     => time(),
        ]);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'ok'       => true,
            'provider' => $provider,
            'model'    => $probe['model'],
            'message'  => 'เปลี่ยนไปใช้ ' . strtoupper($provider) . ' (' . $probe['model'] . ') เรียบร้อย!',
        ]));
    }

    /**
     * ผู้เล่นเลือกเปลี่ยนบทบาท (Class)
     */
    public function choose_role($room_id)
    {
        $username = $this->session->userdata('username');
        $role_key = trim((string)$this->input->post('role'));

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || !isset($this->dnd_model->classes[$role_key])) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ถูกต้อง']));
        }

        $member = $this->dnd_model->create_member_state($username, $role_key);
        $this->firebase_lib->update('games/dnd/' . $room_id . '/party', $username, $member);
        $this->firebase_lib->update('games/dnd', $room_id, ['updated_at' => time()]);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'ok',
            'member' => $member,
        ]));
    }

    /**
     * ผู้เล่นส่งการกระทำในรอบนี้ + ทอยเต๋า d20 ทันที (0 AI Token)
     */
    public function submit_action($room_id)
    {
        $username = $this->session->userdata('username');
        $action_text = trim((string)$this->input->post('action'));

        if ($action_text === '') {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'error',
                'message' => 'กรุณาเลือกหรือพิมพ์การกระทำของคุณ',
            ]));
        }

        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);
        if (!$room || (isset($room['status']) && $room['status'] !== 'playing')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'error',
                'message' => 'เกมจบแล้วหรือไม่พบห้อง',
            ]));
        }

        $party = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $member = isset($party[$username]) ? $party[$username] : $this->dnd_model->create_member_state($username, 'warrior');
        if ((int)$member['hp'] <= 0) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'error',
                'message' => 'ตัวละครของคุณหมดสติในรอบนี้ รอเพื่อนช่วยเหลือหรือฟื้นฟู!',
            ]));
        }

        $roll = $this->dnd_model->roll_d20($member['role']);
        $entry = [
            'username' => $username,
            'action'   => mb_substr(strip_tags($action_text), 0, 180),
            'roll'     => $roll,
            'time'     => time(),
        ];

        $this->firebase_lib->update('games/dnd/' . $room_id . '/round_actions', $username, $entry);
        $this->firebase_lib->update('games/dnd', $room_id, ['updated_at' => time()]);

        return $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'ok',
            'entry'  => $entry,
        ]));
    }

    /**
     * Host สั่ง AI ดำเนินเรื่องประจำรอบ (ยิง AI แค่ 1 ครั้งต่อรอบทั้งปาร์ตี้!)
     */
    public function resolve_round($room_id)
    {
        $username = $this->session->userdata('username');
        $room = $this->firebase_lib->get_by_key('games/dnd', $room_id);

        if (!$room || (isset($room['status']) && $room['status'] !== 'playing')) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'ไม่สามารถดำเนินเรื่องต่อได้']));
        }
        if ($room['host'] !== $username) {
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'เฉพาะ Host เท่านั้นที่กดดำเนินเรื่องรอบนี้ได้']));
        }

        list($sys_prompt, $user_prompt) = $this->dnd_model->build_ai_prompts($room);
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
            // หากเลือก Local AI หรือ OpenCode แล้วเชื่อมต่อไม่ได้ ให้บังคับสลับไปใช้ Gemini อัตโนมัติ
            if ($override['provider'] === 'ollama' || $override['provider'] === 'opencode') {
                $label = ($override['provider'] === 'opencode') ? 'OpenCode' : 'Local AI';
                $fallback_res = $this->ai_lib->generate_json($sys_prompt, $user_prompt, 650, ['provider' => 'gemini']);
                if ($fallback_res['ok'] && is_array($fallback_res['data']) && !empty($fallback_res['data']['narrative'])) {
                    $result        = $fallback_res['data'];
                    $used_provider = 'gemini';
                    $used_model    = isset($fallback_res['model']) ? $fallback_res['model'] : '';
                    $ai_notice     = $label . ' ไม่สามารถเชื่อมต่อได้ — ระบบบังคับสลับมาใช้ Gemini AI แทนแล้ว';
                } else {
                    $result    = $this->dnd_model->generate_offline_round($room);
                    $ai_notice = (isset($fallback_res['error_code']) && ($fallback_res['error_code'] === 'gemini_quota_exceeded' || $fallback_res['error_code'] === 'quota_exceeded'))
                        ? $label . ' หมดโควตา/เชื่อมต่อไม่ได้ และ Gemini หมดโควตา — กดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน'
                        : $label . ' ไม่สามารถเชื่อมต่อได้ — กดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน';
                }
            } elseif (isset($ai_res['error_code']) && ($ai_res['error_code'] === 'gemini_quota_exceeded' || $ai_res['error_code'] === 'quota_exceeded')) {
                $result    = $this->dnd_model->generate_offline_round($room);
                $bad_mod   = !empty($override['model']) ? $override['model'] : $override['provider'];
                $ai_notice = 'โมเดล ' . $bad_mod . ' หมด Token/โควตาแล้ว! กรุณากดปุ่ม "เปลี่ยน AI/โมเดล" ด้านบน';
            } elseif (isset($ai_res['error_code']) && $ai_res['error_code'] === 'gemini_no_key') {
                $result    = $this->dnd_model->generate_offline_round($room);
                $ai_notice = 'ยังไม่ได้ตั้งค่า Gemini API Key — ใช้ Offline Story Engine ชั่วคราว';
            } else {
                $result = $this->dnd_model->generate_offline_round($room);
            }
        }

        $hp_delta    = isset($result['hp_delta']) ? max(-10, min(8, (int)$result['hp_delta'])) : 0;
        $quest_delta = isset($result['quest_delta']) ? max(0, min(35, (int)$result['quest_delta'])) : 15;
        $next_dc     = isset($result['next_dc']) ? max(8, min(18, (int)$result['next_dc'])) : 12;
        $reward_item = isset($result['reward_item']) ? trim((string)$result['reward_item']) : '';

        $new_progress = min(100, (int)$room['quest_progress'] + $quest_delta);

        // อัปเดต HP ของสมาชิกปาร์ตี้
        $party = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $alive_count = 0;
        $actions = isset($room['round_actions']) && is_array($room['round_actions']) ? $room['round_actions'] : [];

        foreach ($party as $p_name => $m) {
            $cur_hp = (int)$m['hp'];
            $max_hp = (int)$m['max_hp'];
            // ถ้าผู้เล่นลงมือในรอบนี้ หรือโดนผลกระทบทั้งปาร์ตี้
            if (isset($actions[$p_name]) || $hp_delta < 0) {
                $cur_hp = max(0, min($max_hp, $cur_hp + $hp_delta));
            }
            $party[$p_name]['hp'] = $cur_hp;

            if ($reward_item !== '' && isset($actions[$p_name])) {
                $items = isset($party[$p_name]['items']) && is_array($party[$p_name]['items']) ? $party[$p_name]['items'] : [];
                if (!in_array($reward_item, $items) && count($items) < 8) {
                    $items[] = $reward_item;
                    $party[$p_name]['items'] = $items;
                }
            }
            if ($cur_hp > 0) {
                $alive_count++;
            }
        }

        // ตัดสินสถานะชนะ / แพ้
        $new_status = 'playing';
        $winner = null;
        if ($new_progress >= 100) {
            $new_status = 'won';
            $winner = 'party';
        } elseif ($alive_count === 0) {
            $new_status = 'lost';
            $winner = 'dungeon';
        }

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
            'text'     => (string)$result['narrative'],
            'provider' => $used_provider,
        ];
        if (count($history) > 8) {
            $history = array_slice($history, -8);
        }

        $update_data = [
            'round'          => (int)$room['round'] + 1,
            'quest_progress' => $new_progress,
            'narrative'      => (string)$result['narrative'],
            'story_summary'  => !empty($result['summary']) ? (string)$result['summary'] : $room['story_summary'],
            'choices'        => $choices,
            'current_dc'     => $next_dc,
            'party'          => $party,
            'round_actions'  => [],
            'history'        => array_values($history),
            'last_provider'  => $used_provider,
            'ai_model'       => ($used_model !== '' && $used_model !== 'offline') ? $used_model : (isset($room['ai_model']) ? $room['ai_model'] : ''),
            'last_ai_notice' => $ai_notice,
            'status'         => $new_status,
            'winner'         => $winner,
            'updated_at'     => time(),
        ];

        $this->firebase_lib->update('games/dnd', $room_id, $update_data);

        // บันทึกสถิติเมื่อจบเกม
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
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'เฉพาะ Host เท่านั้นที่เริ่มผจญภัยรอบใหม่ได้']));
        }

        $new_room = $this->dnd_model->create_initial_room($room_id, $room['host'], $room['players'], [
            'story_custom' => $room['story_theme'],
            'goal_custom'  => $room['goal_objective'],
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
                    $this->firebase_lib->update('games/dnd', $room_id, [
                        'players' => $players,
                        'party'   => $party,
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
