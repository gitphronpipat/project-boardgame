<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dnd_model — ตรรกะเกม AI D&D Adventure (1–15 คน)
 * จัดการบทบาท (Class), ทอยเต๋า d20, Rolling Summary สำหรับ AI และ Offline Fallback Engine
 */
class Dnd_model extends CI_Model
{
    public $classes = [
        'warrior' => [
            'name'   => 'นักรบ (Warrior)',
            'icon'   => '⚔️',
            'stat'   => 'STR',
            'bonus'  => 3,
            'max_hp' => 30,
            'item'   => 'ดาบเหล็กกล้า',
            'desc'   => 'พลังโจมตีสูง แข็งแกร่ง อึดทน (+3 ทอยเต๋า)',
        ],
        'mage' => [
            'name'   => 'นักเวท (Mage)',
            'icon'   => '🔮',
            'stat'   => 'INT',
            'bonus'  => 3,
            'max_hp' => 20,
            'item'   => 'คทาเวทมนตร์',
            'desc'   => 'เชี่ยวชาญเวทมนตร์และไขปริศนาโบราณ (+3 ทอยเต๋า)',
        ],
        'rogue' => [
            'name'   => 'โจร (Rogue)',
            'icon'   => '🗡️',
            'stat'   => 'DEX',
            'bonus'  => 4,
            'max_hp' => 22,
            'item'   => 'ชุดสะเดาะกลอน',
            'desc'   => 'ว่องไว ปลดกับดักและลอบเร้นเก่ง (+4 ทอยเต๋า)',
        ],
        'cleric' => [
            'name'   => 'นักบวช (Cleric)',
            'icon'   => '✨',
            'stat'   => 'WIS',
            'bonus'  => 3,
            'max_hp' => 25,
            'item'   => 'น้ำยาฟื้นฟูศักดิ์สิทธิ์',
            'desc'   => 'ฮีลเพื่อนและต้านทานคำสาป (+3 ทอยเต๋า)',
        ],
        'ranger' => [
            'name'   => 'พรานป่า (Ranger)',
            'icon'   => '🏹',
            'stat'   => 'DEX',
            'bonus'  => 3,
            'max_hp' => 24,
            'item'   => 'ธนูยาวและเข็มทิศ',
            'desc'   => 'แกะรอยแม่นยำ โจมตีระยะไกล (+3 ทอยเต๋า)',
        ],
        'paladin' => [
            'name'   => 'อัศวินศักดิ์สิทธิ์ (Paladin)',
            'icon'   => '🛡️',
            'stat'   => 'CHA',
            'bonus'  => 2,
            'max_hp' => 32,
            'item'   => 'โล่แห่งแสง',
            'desc'   => 'เลือดเยอะที่สุด ปกป้องปาร์ตี้และเจรจาเก่ง (+2 ทอยเต๋า)',
        ],
    ];

    public $story_presets = [
        'dungeon'  => 'ดันเจี้ยนต้องสาปใต้ปราสาทโบราณที่เต็มไปด้วยกับดักและมอนสเตอร์',
        'vampire'  => 'คฤหาสน์แวมไพร์กลางหุบเขาหมอกในคืนพระจันทร์สีเลือด',
        'island'   => 'เกาะร้างปริศนาที่เต็มไปด้วยซากอารยธรรมและสัตว์ประหลาด',
        'scifi'    => 'สถานีอวกาศร้างที่ระบบ AI หลักเกิดคลุ้มคลั่ง',
    ];

    public $goal_presets = [
        'boss'     => 'ปราบบอสใหญ่ผู้ปกครองดินแดนนี้ให้สำเร็จ',
        'artifact' => 'ตามหาอัญมณีโบราณครบ 3 ชิ้นและนำกลับมา',
        'escape'   => 'ฝ่าด่านเอาชีวิตรอดและหนีออกจากพื้นที่อันตราย',
        'rescue'   => 'ช่วยเหลือตัวประกันทั้งหมดให้รอดปลอดภัย',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function create_member_state($username, $role_key = 'warrior')
    {
        if (!isset($this->classes[$role_key])) {
            $role_key = 'warrior';
        }
        $cls = $this->classes[$role_key];
        return [
            'username' => $username,
            'role'     => $role_key,
            'role_name'=> $cls['name'],
            'icon'     => $cls['icon'],
            'stat'     => $cls['stat'],
            'bonus'    => $cls['bonus'],
            'hp'       => $cls['max_hp'],
            'max_hp'   => $cls['max_hp'],
            'items'    => [$cls['item']],
        ];
    }

    public function create_initial_room($room_id, $host, $players = [], $settings = [])
    {
        $players = array_values(array_unique(array_filter($players)));
        if (empty($players)) {
            $players = [$host];
        }
        $players = array_slice($players, 0, 15);

        $story_key = isset($settings['story_preset']) ? $settings['story_preset'] : 'dungeon';
        $goal_key  = isset($settings['goal_preset']) ? $settings['goal_preset'] : 'boss';
        $story_text = !empty($settings['story_custom'])
            ? trim((string)$settings['story_custom'])
            : (isset($this->story_presets[$story_key]) ? $this->story_presets[$story_key] : $this->story_presets['dungeon']);
        $goal_text = !empty($settings['goal_custom'])
            ? trim((string)$settings['goal_custom'])
            : (isset($this->goal_presets[$goal_key]) ? $this->goal_presets[$goal_key] : $this->goal_presets['boss']);

        $role_keys = array_keys($this->classes);
        $party = [];
        foreach ($players as $idx => $p) {
            $default_role = $role_keys[$idx % count($role_keys)];
            $party[$p] = $this->create_member_state($p, $default_role);
        }

        $opening = "การผจญภัยเริ่มต้นขึ้น! ปาร์ตี้ {$this->_party_count_text(count($players))} ก้าวเข้าสู่「{$story_text}」 โดยมีเป้าหมายคือ「{$goal_text}」 เบื้องหน้ามีประตูหินโบราณและเสียงฝีเท้าปริศนาดังก้องมาจากความมืด...";

        $ai_provider = isset($settings['ai_provider']) && in_array($settings['ai_provider'], ['gemini', 'ollama', 'opencode', 'offline'], true)
            ? $settings['ai_provider']
            : 'gemini';
        $ai_model = isset($settings['ai_model']) ? trim((string)$settings['ai_model']) : '';

        return [
            'id'             => $room_id,
            'host'           => $host,
            'players'        => $players,
            'story_theme'    => $story_text,
            'goal_objective' => $goal_text,
            'ai_provider'    => $ai_provider,
            'ai_model'       => $ai_model,
            'last_ai_notice' => '',
            'story_summary'  => "ปาร์ตี้เพิ่งเริ่มต้นภารกิจใน {$story_text} เพื่อ {$goal_text}",
            'narrative'      => $opening,
            'choices'        => [
                'สำรวจร่องรอยและกับดักรอบประตูอย่างระมัดระวัง',
                'บุกเปิดประตูเข้าไปเผชิญหน้าทันที',
                'ร่ายเวท/ใช้ทักษะตรวจสอบเสียงปริศนาในความมืด',
                'ตั้งแถวป้องกันและวางแผนกับเพื่อนร่วมปาร์ตี้',
            ],
            'current_dc'     => 11,
            'round'          => 1,
            'quest_progress' => 0,
            'party'          => $party,
            'round_actions'  => [],
            'history'        => [
                ['round' => 0, 'text' => $opening, 'provider' => 'system'],
            ],
            'last_provider'  => 'system',
            'status'         => 'playing', // playing | won | lost
            'winner'         => null,
            'created_at'     => time(),
            'updated_at'     => time(),
        ];
    }

    private function _party_count_text($count)
    {
        return $count . ' นักผจญภัย';
    }

    /**
     * ทอยลูกเต๋า d20 พร้อมบวกโบนัสของบทบาท
     */
    public function roll_d20($role_key)
    {
        $bonus = isset($this->classes[$role_key]['bonus']) ? (int)$this->classes[$role_key]['bonus'] : 2;
        $raw   = rand(1, 20);
        $total = $raw + $bonus;
        return [
            'raw'   => $raw,
            'bonus' => $bonus,
            'total' => $total,
            'crit'  => ($raw === 20) ? 'crit_success' : (($raw === 1) ? 'crit_fail' : 'normal'),
        ];
    }

    /**
     * สร้าง System + User Prompt แบบประหยัด Token (Rolling Summary ~500-800 tokens)
     */
    public function build_ai_prompts($room)
    {
        $system = 'คุณคือ Dungeon Master (DM) เกม D&D ภาษาไทยที่เล่าเรื่องสนุก กระชับ ตื่นเต้น และยุติธรรม '
            . 'ตอบกลับเป็น JSON Object เท่านั้น ห้ามมีข้อความนอก JSON โดยมีโครงสร้างนี้เท่านั้น: '
            . '{"narrative":"เล่าผลลัพธ์รอบนี้และสถานการณ์ถัดไป 3-5 ประโยค","summary":"สรุปเนื้อเรื่องสะสมสั้นๆ ไม่เกิน 2 ประโยค",'
            . '"choices":["ตัวเลือกที่ 1","ตัวเลือกที่ 2","ตัวเลือกที่ 3","ตัวเลือกที่ 4"],'
            . '"next_dc":12,"hp_delta":0,"quest_delta":20,"reward_item":"","outcome_status":"playing"} '
            . 'กติกา: quest_delta อยู่ระหว่าง 5 ถึง 30 ถ้าสำเร็จเยอะ, hp_delta อยู่ระหว่าง -8 ถึง +5, next_dc อยู่ระหว่าง 9 ถึง 16, '
            . 'outcome_status เป็น "playing" หรือ "won" (เมื่อภารกิจครบ 100%) หรือ "lost"';

        $party = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $alive = 0;
        $hp_sum = 0;
        foreach ($party as $m) {
            if ((int)$m['hp'] > 0) {
                $alive++;
                $hp_sum += (int)$m['hp'];
            }
        }
        $avg_hp = $alive > 0 ? round($hp_sum / $alive) : 0;

        $actions = isset($room['round_actions']) && is_array($room['round_actions']) ? $room['round_actions'] : [];
        $action_lines = [];
        $dc = isset($room['current_dc']) ? (int)$room['current_dc'] : 11;
        foreach ($actions as $uname => $act) {
            $role_name = isset($party[$uname]['role_name']) ? $party[$uname]['role_name'] : 'นักผจญภัย';
            $total = isset($act['roll']['total']) ? (int)$act['roll']['total'] : 10;
            $crit  = isset($act['roll']['crit']) ? $act['roll']['crit'] : 'normal';
            $pass  = ($crit === 'crit_success' || ($crit !== 'crit_fail' && $total >= $dc)) ? 'สำเร็จ' : 'พลาด';
            $tag   = ($crit === 'crit_success') ? ' [CRIT 20!]' : (($crit === 'crit_fail') ? ' [CRIT FAIL 1!]' : '');
            $action_lines[] = "- {$uname} ({$role_name}): {$act['action']} | ทอยได้ {$total}/DC {$dc} ({$pass}){$tag}";
        }

        $user = "ฉาก/เรื่อง: {$room['story_theme']}\n"
            . "เป้าหมายหลัก: {$room['goal_objective']}\n"
            . "สรุปก่อนหน้า: {$room['story_summary']}\n"
            . "รอบที่: {$room['round']} | ความคืบหน้าปัจจุบัน: {$room['quest_progress']}% | ผู้รอดชีวิต: {$alive} คน (HP เฉลี่ย {$avg_hp})\n"
            . "การกระทำของปาร์ตี้รอบนี้:\n"
            . (!empty($action_lines) ? implode("\n", $action_lines) : '- ปาร์ตี้กำลังเฝ้าสังเกตการณ์') . "\n"
            . "จงเล่าผลลัพธ์ของรอบนี้ อัปเดต summary และเสนอ 4 ตัวเลือกสำหรับรอบถัดไปเป็น JSON";

        return [$system, $user];
    }

    /**
     * Offline Story Engine Fallback (ทำงานได้ 100% แม้โควต้า AI เต็มหรือปิดเน็ต)
     */
    public function generate_offline_round($room)
    {
        $actions = isset($room['round_actions']) && is_array($room['round_actions']) ? $room['round_actions'] : [];
        $dc = isset($room['current_dc']) ? (int)$room['current_dc'] : 11;

        $pass_count = 0;
        $total_count = count($actions);
        $has_crit_20 = false;
        $has_crit_1  = false;

        foreach ($actions as $act) {
            $crit = isset($act['roll']['crit']) ? $act['roll']['crit'] : 'normal';
            $tot  = isset($act['roll']['total']) ? (int)$act['roll']['total'] : 10;
            if ($crit === 'crit_success') {
                $has_crit_20 = true;
                $pass_count++;
            } elseif ($crit === 'crit_fail') {
                $has_crit_1 = true;
            } elseif ($tot >= $dc) {
                $pass_count++;
            }
        }

        $ratio = $total_count > 0 ? ($pass_count / $total_count) : 0.5;
        if ($ratio >= 0.6 || $has_crit_20) {
            $quest_delta = $has_crit_20 ? 28 : 20;
            $hp_delta    = $has_crit_20 ? 2 : 0;
            $narrative   = "ปาร์ตี้ประสานงานกันได้อย่างยอดเยี่ยม! การตัดสินใจรอบที่ {$room['round']} ผ่านพ้นอุปสรรคไปได้สำเร็จ ({$pass_count}/{$total_count} คนผ่าน DC {$dc}) เส้นทางสู่เป้าหมาย「{$room['goal_objective']}」เปิดกว้างขึ้นอีกขั้น แต่เบื้องหน้ายังคงมีเงาลึกลับรออยู่!";
            $reward      = $has_crit_20 ? 'น้ำยาพลังใจ (+HP)' : '';
        } elseif ($ratio >= 0.35) {
            $quest_delta = 12;
            $hp_delta    = -2;
            $narrative   = "การปะทะในรอบที่ {$room['round']} เป็นไปอย่างดุเดือด! แม้บางคนจะพลาดท่าเล็กน้อย ({$pass_count}/{$total_count} คนผ่าน DC {$dc}) แต่ทุกคนยังฝ่าวงล้อมออกมาได้ แลกกับบาดแผลเล็กน้อยและต้องระวังตัวมากขึ้น";
            $reward      = '';
        } else {
            $quest_delta = 5;
            $hp_delta    = $has_crit_1 ? -6 : -4;
            $narrative   = "กับดักและศัตรูใน「{$room['story_theme']}」จู่โจมอย่างไม่ทันตั้งตัว! รอบนี้ปาร์ตี้พลาดเป้าหลายจุด ({$pass_count}/{$total_count} คนผ่าน DC {$dc}) ทำให้เสียพลังชีวิต แต่ยังรวมกลุ่มกันไว้ได้ทัน";
            $reward      = '';
        }

        $next_progress = min(100, (int)$room['quest_progress'] + $quest_delta);
        $summary = "รอบที่ {$room['round']} ผ่านไป ความคืบหน้าภารกิจอยู่ที่ {$next_progress}% ใน {$room['story_theme']}";

        return [
            'narrative'      => $narrative,
            'summary'        => $summary,
            'choices'        => [
                'บุกฝ่าไปข้างหน้าอย่างเต็มกำลัง',
                'ตรวจสอบกับดักและหาทางลัดปลอดภัย',
                'พักตั้งหลัก ฟื้นฟูพลังและเตรียมอาวุธ',
                'เจรจา/หลอกล่อศัตรูเพื่อชิงความได้เปรียบ',
            ],
            'next_dc'        => rand(10, 14),
            'hp_delta'       => $hp_delta,
            'quest_delta'    => $quest_delta,
            'reward_item'    => $reward,
            'outcome_status' => ($next_progress >= 100) ? 'won' : 'playing',
        ];
    }
}
