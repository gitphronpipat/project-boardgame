<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dnd_model — ตรรกะเกม AI D&D Adventure (1–15 คน)
 * รองรับ 3 เฟส:
 * 1) voting_story: สุ่ม 10 เรื่อง (+5 เรื่องไม่ซ้ำจากคลังใหญ่) + โหวต/สุ่มเรื่อง
 * 2) selecting_character: เลือกตัวละคร 8 อาชีพ (ซ้ำได้) หรือสุ่ม
 * 3) playing: สุ่มลำดับเทิร์น, ทอยเต๋า d20 เฉพาะเหตุการณ์เสี่ยง, AI ดำเนินเรื่อง
 */
class Dnd_model extends CI_Model
{
    public $classes = [
        'warrior' => [
            'name'   => 'นักรบ (Warrior)',
            'icon'   => '⚔️',
            'stat'   => 'STR',
            'str'    => 16,
            'luck'   => 10,
            'bonus'  => 3,
            'max_hp' => 32,
            'item'   => 'ดาบเหล็กกล้า',
            'desc'   => 'พลังโจมตีสูง แข็งแกร่ง อึดทน (+3 ทอยเต๋า)',
        ],
        'mage' => [
            'name'   => 'นักเวท (Mage)',
            'icon'   => '🔮',
            'stat'   => 'INT',
            'str'    => 8,
            'luck'   => 13,
            'bonus'  => 3,
            'max_hp' => 20,
            'item'   => 'คทาเวทมนตร์',
            'desc'   => 'เชี่ยวชาญเวทมนตร์และไขปริศนาโบราณ (+3 ทอยเต๋า)',
        ],
        'rogue' => [
            'name'   => 'โจร (Rogue)',
            'icon'   => '🗡️',
            'stat'   => 'DEX',
            'str'    => 11,
            'luck'   => 15,
            'bonus'  => 4,
            'max_hp' => 22,
            'item'   => 'ชุดสะเดาะกลอน',
            'desc'   => 'ว่องไว ปลดกับดักและลอบเร้นเก่ง (+4 ทอยเต๋า)',
        ],
        'cleric' => [
            'name'   => 'นักบวช (Cleric)',
            'icon'   => '✨',
            'stat'   => 'WIS',
            'str'    => 10,
            'luck'   => 14,
            'bonus'  => 3,
            'max_hp' => 26,
            'item'   => 'น้ำยาฟื้นฟูศักดิ์สิทธิ์',
            'desc'   => 'ฮีลเพื่อนและต้านทานคำสาป (+3 ทอยเต๋า)',
        ],
        'ranger' => [
            'name'   => 'พรานป่า (Ranger)',
            'icon'   => '🏹',
            'stat'   => 'DEX',
            'str'    => 13,
            'luck'   => 12,
            'bonus'  => 3,
            'max_hp' => 25,
            'item'   => 'ธนูยาวและเข็มทิศ',
            'desc'   => 'แกะรอยแม่นยำ โจมตีระยะไกล (+3 ทอยเต๋า)',
        ],
        'paladin' => [
            'name'   => 'อัศวินศักดิ์สิทธิ์ (Paladin)',
            'icon'   => '🛡️',
            'stat'   => 'CHA',
            'str'    => 15,
            'luck'   => 11,
            'bonus'  => 2,
            'max_hp' => 35,
            'item'   => 'โล่แห่งแสง',
            'desc'   => 'เลือดเยอะที่สุด ปกป้องปาร์ตี้และเจรจาเก่ง (+2 ทอยเต๋า)',
        ],
        'bard' => [
            'name'   => 'กวีพเนจร (Bard)',
            'icon'   => '🎭',
            'stat'   => 'LUCK',
            'str'    => 9,
            'luck'   => 18,
            'bonus'  => 4,
            'max_hp' => 22,
            'item'   => 'พิณนำโชค',
            'desc'   => 'ค่าโชคสูงสุด! พลิกสถานการณ์วิกฤตได้เสมอ (+4 ทอยเต๋า)',
        ],
        'alchemist' => [
            'name'   => 'นักแปรธาตุ (Alchemist)',
            'icon'   => '⚗️',
            'stat'   => 'INT',
            'str'    => 10,
            'luck'   => 14,
            'bonus'  => 3,
            'max_hp' => 24,
            'item'   => 'ระเบิดควันและน้ำยา',
            'desc'   => 'ปรุงยาและใช้อุปกรณ์พลิกแพลงแก้เกม (+3 ทอยเต๋า)',
        ],
    ];

    /**
     * คลังเนื้อเรื่อง + เป้าหมายขนาดใหญ่ (สุ่ม 10 ตัวเลือก และสุ่มเพิ่มทีละ 5 จากคลังกว้างนี้)
     */
    public $story_pool = [
        ['id' => 'spirit_gems',     'icon' => '👻', 'world' => 'โลกแห่งวิญญาณอันลึกลับ',             'goal' => 'ตามหาอัญมณีวิญญาณทั้ง 3 ชิ้น'],
        ['id' => 'treasure_hunt',   'icon' => '🏴‍☠️', 'world' => 'โลกแห่งการผจญภัยและมหาสมุทร',        'goal' => 'ตามล่าขุมทรัพย์โจรสลัดในตำนาน'],
        ['id' => 'turtle_shells',   'icon' => '🐢', 'world' => 'อาณาจักรเต่ายักษ์โบราณ',             'goal' => 'ตามหากระดองศักดิ์สิทธิ์ที่หายสาบสูญ'],
        ['id' => 'cursed_dungeon',  'icon' => '🏰', 'world' => 'ดันเจี้ยนต้องสาปใต้ปราสาทโบราณ',       'goal' => 'ปราบบอสมังกรผู้พิทักษ์ชั้นลึกสุด'],
        ['id' => 'vampire_manor',   'icon' => '🦇', 'world' => 'คฤหาสน์แวมไพร์คืนพระจันทร์สีเลือด',    'goal' => 'ทำลายโลงศพราชันแวมไพร์ก่อนรุ่งสาง'],
        ['id' => 'lost_island',     'icon' => '🏝️', 'world' => 'เกาะร้างปริศนาที่เต็มไปด้วยสัตว์ยักษ์', 'goal' => 'ซ่อมเรือและหนีออกจากเกาะให้รอด'],
        ['id' => 'rogue_station',   'icon' => '🚀', 'world' => 'สถานีอวกาศร้างที่ระบบ AI คลุ้มคลั่ง',   'goal' => 'ปิดแกนกลาง AI ก่อนออกซิเจนหมด'],
        ['id' => 'atlantis_deep',   'icon' => '🔱', 'world' => 'นครบาดาลแอตแลนติสใต้ท้องทะเล',        'goal' => 'กอบกู้ตรีศูลแห่งเทพสมุทร'],
        ['id' => 'sky_citadel',     'icon' => '☁️', 'world' => 'นครลอยฟ้าเหนือหมู่เมฆ',               'goal' => 'จุดไฟประภาคารสวรรค์ทั้ง 4 ทิศ'],
        ['id' => 'clockwork_city',  'icon' => '⚙️', 'world' => 'มหานครจักรกลไอน้ำที่เวลาหยุดเดิน',     'goal' => 'ไขลานนาฬิกาโลกให้กลับมาเดินอีกครั้ง'],
        ['id' => 'frozen_temple',   'icon' => '❄️', 'world' => 'วิหารน้ำแข็งแห่งขั้วโลกเหนือ',         'goal' => 'ละลายคำสาปเหมันต์และช่วยราชินีน้ำแข็ง'],
        ['id' => 'desert_pyramid',  'icon' => '🏜️', 'world' => 'พีระมิดต้องห้ามกลางทะเลทรายซาฮารา',     'goal' => 'ค้นหามงกุฎฟาโรห์และหนีคำสาปทราย'],
        ['id' => 'shadow_forest',   'icon' => '🌲', 'world' => 'ป่าภูตต้องคำสาปที่ไร้แสงอาทิตย์',       'goal' => 'ช่วยเหลือตัวประกันจากรังปีศาจเงา'],
        ['id' => 'dragon_volcano',  'icon' => '🌋', 'world' => 'เกาะภูเขาไฟรังมังกรเพลิง',             'goal' => 'ชิงไข่มังกรทองคำก่อนภูเขาไฟระเบิด'],
        ['id' => 'cyber_tokyo',     'icon' => '🌆', 'world' => 'มหานครไซเบอร์พังก์ปี 2099',            'goal' => 'แฮ็กเซิร์ฟเวอร์องค์กรลับเพื่อเปิดโปงความจริง'],
        ['id' => 'candy_kingdom',   'icon' => '🍭', 'world' => 'อาณาจักรขนมหวานที่ถูกแม่มดยึดครอง',     'goal' => 'ทวงคืนสูตรเค้กอมตะจากหอคอยช็อกโกแลต'],
        ['id' => 'samurai_castle',  'icon' => '⛩️', 'world' => 'ปราสาทซามูไรยุคเซ็นโกคุต้องมนต์',      'goal' => 'ปลดปล่อยวิญญาณขุนศึกและปราบปีศาจโอนิ'],
        ['id' => 'magic_academy',   'icon' => '🪄', 'world' => 'โรงเรียนเวทมนตร์ที่ประตูมิติเปิดออก',    'goal' => 'ปิดรอยแยกมิติและจับสัตว์วิเศษที่หลุดออกมา'],
        ['id' => 'haunted_train',   'icon' => '🚂', 'world' => 'ขบวนรถไฟผีสิงที่วิ่งไม่รู้จบ',          'goal' => 'ไปให้ถึงหัวรถจักรเพื่อหยุดขบวนรถ'],
        ['id' => 'giant_beanstalk', 'icon' => '🌱', 'world' => 'โลกบนต้นถั่วยักษ์ของเหล่ายักษ์',       'goal' => 'ขโมยพิณทองคำและไต่ลงมาอย่างปลอดภัย'],
        ['id' => 'slime_valley',    'icon' => '🟢', 'world' => 'หุบเขาสไลม์หลากสีที่กำลังกลืนกินเมือง', 'goal' => 'ตามหาราชาสไลม์และเจรจาสงบศึก'],
        ['id' => 'dino_valley',     'icon' => '🦖', 'world' => 'หุบเขาดึกดำบรรพ์ยุคไดโนเสาร์',        'goal' => 'เปิดประตูเวลากลับสู่ยุคปัจจุบันให้ทัน'],
        ['id' => 'mirror_world',    'icon' => '🪞', 'world' => 'โลกกลับด้านในกระจกเงา',              'goal' => 'เอาชนะร่างเงาของตัวเองเพื่อกลับโลกจริง'],
        ['id' => 'star_odyssey',    'icon' => '🌌', 'world' => 'กาแล็กซีขอบจักรวาลที่ไร้กฎเกณฑ์',       'goal' => 'ค้นหาดาวเคราะห์แห่งใหม่ให้มวลมนุษย์'],
    ];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * สุ่มเลือกเรื่องจากคลังกว้าง (หลีกเลี่ยงเรื่องที่เคยเห็นแล้ว)
     */
    public function pick_story_options($count = 10, $exclude_ids = [])
    {
        $exclude_map = array_flip(is_array($exclude_ids) ? $exclude_ids : []);
        $available = [];
        foreach ($this->story_pool as $item) {
            if (!isset($exclude_map[$item['id']])) {
                $available[] = $item;
            }
        }
        if (count($available) < $count) {
            $available = $this->story_pool;
        }
        shuffle($available);
        return array_slice($available, 0, $count);
    }

    public function create_member_state($username, $role_key = 'warrior', $selected = false)
    {
        if (!isset($this->classes[$role_key])) {
            $role_key = 'warrior';
        }
        $cls = $this->classes[$role_key];
        return [
            'username'      => $username,
            'role'          => $role_key,
            'role_name'     => $cls['name'],
            'icon'          => $cls['icon'],
            'stat'          => $cls['stat'],
            'str'           => $cls['str'],
            'luck'          => $cls['luck'],
            'bonus'         => $cls['bonus'],
            'hp'            => $cls['max_hp'],
            'max_hp'        => $cls['max_hp'],
            'items'         => [$cls['item']],
            'role_selected' => (bool)$selected,
        ];
    }

    public function create_initial_room($room_id, $host, $players = [], $settings = [])
    {
        $players = array_values(array_unique(array_filter($players)));
        if (empty($players)) {
            $players = [$host];
        }
        $players = array_slice($players, 0, 15);

        $role_keys = array_keys($this->classes);
        $party = [];
        foreach ($players as $idx => $p) {
            $default_role = $role_keys[$idx % count($role_keys)];
            $party[$p] = $this->create_member_state($p, $default_role, false);
        }

        $ai_provider = isset($settings['ai_provider']) && in_array($settings['ai_provider'], ['gemini', 'ollama', 'opencode', 'offline'], true)
            ? $settings['ai_provider']
            : 'gemini';
        $ai_model = isset($settings['ai_model']) ? trim((string)$settings['ai_model']) : '';

        $initial_options = $this->pick_story_options(10, []);
        $seen_ids = array_map(function ($s) { return $s['id']; }, $initial_options);

        // รองรับกรณี Host กรอกฉาก/เป้าหมายเฉพาะมาเองจาก Lobby
        $custom_world = !empty($settings['story_custom']) ? trim((string)$settings['story_custom']) : '';
        $custom_goal  = !empty($settings['goal_custom']) ? trim((string)$settings['goal_custom']) : '';
        if ($custom_world !== '' || $custom_goal !== '') {
            array_unshift($initial_options, [
                'id'    => 'custom_host',
                'icon'  => '✨',
                'world' => $custom_world !== '' ? $custom_world : 'โลกผจญภัยที่หัวห้องกำหนด',
                'goal'  => $custom_goal !== '' ? $custom_goal : 'พิชิตภารกิจลับของหัวห้อง',
            ]);
            $initial_options = array_slice($initial_options, 0, 10);
        }

        return [
            'id'                 => $room_id,
            'host'               => $host,
            'players'            => $players,
            'phase'              => 'voting_story', // voting_story -> selecting_character -> playing
            'status'             => 'voting_story',
            'story_options'      => $initial_options,
            'seen_story_ids'     => $seen_ids,
            'story_votes'        => [],
            'story_theme'        => '',
            'goal_objective'     => '',
            'ai_provider'        => $ai_provider,
            'ai_model'           => $ai_model,
            'last_ai_notice'     => '',
            'story_summary'      => '',
            'narrative'          => '',
            'choices'            => [],
            'current_dc'         => 11,
            'round'              => 1,
            'quest_progress'     => 0,
            'party'              => $party,
            'turn_order'         => [],
            'current_turn_index' => 0,
            'last_roll'          => null,
            'history'            => [],
            'last_provider'      => 'system',
            'winner'             => null,
            'created_at'         => time(),
            'updated_at'         => time(),
        ];
    }

    /**
     * ตรวจว่าการกระทำนี้ต้องทอยเต๋าหรือไม่ (เดิน/มองดู/คุยเบาๆ ไม่ต้องทอย)
     */
    public function requires_dice_roll($action_text)
    {
        $text = mb_strtolower(trim((string)$action_text));
        if ($text === '') return true;

        $risky_keywords = ['โจมตี', 'สู้', 'ฟัน', 'ยิง', 'ร่าย', 'ปลด', 'กับดัก', 'ขโมย', 'ลอบ', 'หนี', 'พัง', 'บุก', 'กระโดด', 'ปีน', 'เปิดประตู', 'แฮ็ก', 'เจรจา', 'ขู่', 'ช่วย', 'ฮีล', 'รักษา', 'ปา', 'ใช้ไอเท็ม'];
        foreach ($risky_keywords as $kw) {
            if (mb_strpos($text, $kw) !== false) {
                return true;
            }
        }

        $safe_keywords = ['เดิน', 'มอง', 'ดูรอบ', 'ฟัง', 'คุยกับเพื่อน', 'พัก', 'สังเกต', 'ถาม', 'รอ'];
        foreach ($safe_keywords as $kw) {
            if (mb_strpos($text, $kw) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * ทอยลูกเต๋า d20 พร้อมโบนัสบทบาท & ค่า LUCK
     */
    public function roll_d20($role_key)
    {
        $cls = isset($this->classes[$role_key]) ? $this->classes[$role_key] : $this->classes['warrior'];
        $bonus = (int)$cls['bonus'];
        $luck_bonus = ((int)$cls['luck'] >= 15) ? 1 : 0;
        $raw   = rand(1, 20);
        $total = $raw + $bonus + $luck_bonus;
        return [
            'raw'        => $raw,
            'bonus'      => $bonus + $luck_bonus,
            'total'      => $total,
            'crit'       => ($raw === 20) ? 'crit_success' : (($raw === 1) ? 'crit_fail' : 'normal'),
            'needed_roll'=> true,
        ];
    }

    /**
     * สร้าง Prompt แบบ Turn-Based + Rolling Summary (~500-800 tokens)
     */
    public function build_turn_ai_prompts($room, $actor, $action_text, $roll_info)
    {
        $system = 'คุณคือ Dungeon Master (DM) เกม D&D ภาษาไทย เล่าเรื่องสนุก ตื่นเต้น และสร้างเหตุการณ์ไม่คาดคิด (เช่น มังกรโผล่ กับดักลับ หรือเจอสมบัติ) '
            . 'ตอบกลับเป็น JSON Object เท่านั้น ห้ามมีข้อความนอก JSON โดยมีโครงสร้างนี้เท่านั้น: '
            . '{"narrative":"เล่าผลลัพธ์ตาของตัวละครนี้และเหตุการณ์ถัดไป 3-4 ประโยค","summary":"สรุปเนื้อเรื่องสะสมสั้นๆ ไม่เกิน 2 ประโยค",'
            . '"choices":["ตัวเลือกที่ 1","ตัวเลือกที่ 2","ตัวเลือกที่ 3","ตัวเลือกที่ 4"],'
            . '"next_dc":12,"hp_delta":0,"quest_delta":18,"reward_item":"","outcome_status":"playing"} '
            . 'กติกา: quest_delta อยู่ระหว่าง 5 ถึง 30, hp_delta อยู่ระหว่าง -8 ถึง +6, next_dc อยู่ระหว่าง 9 ถึง 16, '
            . 'outcome_status เป็น "playing" หรือ "won" หรือ "lost"';

        $party = isset($room['party']) && is_array($room['party']) ? $room['party'] : [];
        $member = isset($party[$actor]) ? $party[$actor] : $this->create_member_state($actor, 'warrior', true);
        $dc = isset($room['current_dc']) ? (int)$room['current_dc'] : 11;

        if (empty($roll_info['needed_roll'])) {
            $roll_desc = 'การกระทำทั่วไป (สำเร็จอัตโนมัติ ไม่ต้องทอยเต๋า)';
        } else {
            $pass = ($roll_info['crit'] === 'crit_success' || ($roll_info['crit'] !== 'crit_fail' && $roll_info['total'] >= $dc)) ? 'สำเร็จ' : 'พลาด';
            $tag  = ($roll_info['crit'] === 'crit_success') ? ' [CRIT 20!]' : (($roll_info['crit'] === 'crit_fail') ? ' [CRIT FAIL 1!]' : '');
            $roll_desc = "ทอย d20 ได้ {$roll_info['total']}/DC {$dc} ({$pass}){$tag}";
        }

        $user = "โลก/ฉาก: {$room['story_theme']}\n"
            . "เป้าหมายหลัก: {$room['goal_objective']}\n"
            . "สรุปก่อนหน้า: {$room['story_summary']}\n"
            . "รอบที่: {$room['round']} | ความคืบหน้าภารกิจ: {$room['quest_progress']}%\n"
            . "ผู้เล่นเจ้าของเทิร์น: {$actor} ({$member['role_name']}, HP {$member['hp']}/{$member['max_hp']}, STR {$member['str']}, LUCK {$member['luck']})\n"
            . "การกระทำ: {$action_text}\n"
            . "ผลลัพธ์ลูกเต๋า: {$roll_desc}\n"
            . "จงเล่าผลลัพธ์ อัปเดต summary และเสนอ 4 ตัวเลือกสำหรับคนถัดไปเป็น JSON";

        return [$system, $user];
    }

    /**
     * Offline Story Engine (3 เส้นเรื่องใหญ่แบบหลายบท ไม่ใช้ Token เลย)
     */
    public function generate_offline_round($room, $actor = '', $action_text = '', $roll_info = null)
    {
        $dc = isset($room['current_dc']) ? (int)$room['current_dc'] : 11;
        $has_crit_20 = false;
        $has_crit_1  = false;

        if (is_array($roll_info)) {
            if (empty($roll_info['needed_roll'])) {
                $tier = 'success';
                $roll_text = 'ทำได้สำเร็จอย่างราบรื่น';
            } else {
                $crit = isset($roll_info['crit']) ? $roll_info['crit'] : 'normal';
                $tot  = isset($roll_info['total']) ? (int)$roll_info['total'] : 10;
                $has_crit_20 = ($crit === 'crit_success');
                $has_crit_1  = ($crit === 'crit_fail');
                $tier = ($has_crit_20 || (!$has_crit_1 && $tot >= $dc)) ? 'success' : (($tot >= $dc - 3 && !$has_crit_1) ? 'partial' : 'fail');
                $roll_text = "ทอยได้ {$tot}/DC {$dc}";
            }
        } else {
            $tier = 'partial';
            $roll_text = 'ดำเนินเหตุการณ์';
        }

        $theme_text = isset($room['story_theme']) ? (string)$room['story_theme'] : '';
        $arc = 'dungeon';
        if (mb_stripos($theme_text, 'แวมไพร์') !== false || mb_stripos($theme_text, 'ผี') !== false || mb_stripos($theme_text, 'วิญญาณ') !== false || mb_stripos($theme_text, 'เงา') !== false) {
            $arc = 'vampire';
        } elseif (mb_stripos($theme_text, 'เกาะ') !== false || mb_stripos($theme_text, 'อวกาศ') !== false || mb_stripos($theme_text, 'มหาสมุทร') !== false || mb_stripos($theme_text, 'ไซเบอร์') !== false) {
            $arc = 'survival';
        }

        $prog = isset($room['quest_progress']) ? (int)$room['quest_progress'] : 0;
        $stage = ($prog < 25) ? 0 : (($prog < 55) ? 1 : (($prog < 80) ? 2 : 3));

        $chapters = [
            'dungeon' => [
                0 => [
                    'success' => 'ปาร์ตี้ปลดกลไกประตูลับได้สำเร็จ! พบร่องรอยคบไฟและหีบเสบียงของนักผจญภัยรุ่นก่อน พร้อมแผนที่มุ่งสู่โถงกลาง',
                    'partial' => 'ประตูหินเปิดออกพร้อมเสียงดังสนั่น กองทัพโครงกระดูกโผล่มาปะทะ ปาร์ตี้ฝ่าวงล้อมมาได้แต่เสียเลือดเล็กน้อย',
                    'fail'    => 'กับดักลูกธนูอาบยาพิษทำงาน! ปาร์ตี้หลบไม่ทันบางส่วนก่อนจะพังประตูเข้าไปในโถงมืดได้',
                    'item'    => 'คบเพลิงนิรันดร์',
                    'choices' => ['เดินเลียบกำแพงตรวจหากับดักในโถงกลาง', 'บุกโจมตีกองลาดตระเวนที่เห็นข้างหน้า', 'เปิดอ่านจารึกโบราณเพื่อหากุญแจลับ', 'ตั้งค่ายพักสั้นๆ พันแผลและเสริมเกราะ'],
                ],
                1 => [
                    'success' => 'โถงอัศวินต้องสาปถูกเคลียร์อย่างรวดเร็ว! คุณค้นพบห้องคลังแสงลับที่มีอาวุธเรืองแสงรออยู่',
                    'partial' => 'ผู้พิทักษ์ร่างยักษ์พุ่งเข้าชนแนวหน้า ปาร์ตี้ช่วยกันต้านไว้ได้แต่เหนื่อยล้าไม่น้อย',
                    'fail'    => 'พื้นห้องถล่มลงสู่ชั้นใต้ดินลึก! ทุกคนร่วงกระแทกพื้นและต้องรีบตั้งสติสู้กับฝูงค้างคาวปีศาจ',
                    'item'    => 'ดาบเพลิงโบราณ',
                    'choices' => ['ข้ามสะพานโซ่ไปยังประตูใหญ่', 'ลอบเข้าไปขโมยกุญแจจากผู้คุมเงา', 'ร่ายเวทและทักษะส่องแสงสลายคำสาป', 'ร่วมมือกันเปิดประตูเหล็กยักษ์พร้อมกัน'],
                ],
                2 => [
                    'success' => 'สะพานอันตรายถูกข้ามผ่านอย่างเหนือชั้น! เบื้องหน้าคือบัลลังก์ของผู้เฝ้าเป้าหมาย「' . $room['goal_objective'] . '」',
                    'partial' => 'การต่อสู้หน้าประตูบอสดุเดือดเลือดพล่าน แต่ปาร์ตี้ยังรวมพลังกันเปิดทางเข้าไปประจันหน้าได้',
                    'fail'    => 'คลื่นคำสาปรุนแรงซัดเข้าใส่ปาร์ตี้เต็มๆ ก่อนเข้าโถงใหญ่ ทุกคนบาดเจ็บแต่ยังถอยไม่ได้',
                    'item'    => 'เกราะเกล็ดมังกร',
                    'choices' => ['ประสานท่าไม้ตายโจมตีจุดอ่อนทันที!', 'ล่อให้ศัตรูติดกับดักเสาหินในห้อง', 'ร่ายพลังป้องกันและฮีลปาร์ตี้เต็มกำลัง', 'ฉวยจังหวะชิงเป้าหมายหลักท่ามกลางความชุลมุน'],
                ],
                3 => [
                    'success' => 'การโจมตีครั้งสุดท้ายปิดฉากลงอย่างงดงาม! ปาร์ตี้บรรลุเป้าหมาย「' . $room['goal_objective'] . '」สำเร็จ!',
                    'partial' => 'แม้ศัตรูจะฮึดสู้เฮือกสุดท้ายจนทุกคนสะบักสะบอม แต่ปาร์ตี้ก็โค่นมันลงและคว้าชัยชนะมาได้!',
                    'fail'    => 'บอสคำรามกึกก้องและโต้กลับอย่างรุนแรง! ปาร์ตี้ต้องทุ่มสุดตัวในเทิร์นถัดไปเพื่อปิดเกม',
                    'item'    => 'มงกุฎผู้พิชิต',
                    'choices' => ['ปิดบัญชีด้วยพลังทั้งหมดที่มี!', 'ประคองเพื่อนที่บาดเจ็บแล้วโต้กลับ', 'ใช้ไอเท็มที่เก็บมาปลิดชีพศัตรู', 'รวบรวมพลังปาร์ตี้พุ่งเข้าใส่พร้อมกัน'],
                ],
            ],
            'vampire' => [
                0 => [
                    'success' => 'สำรวจเส้นทางเรือนกระจกและสุสานได้อย่างเงียบกริบ และเจอบันทึกจุดอ่อนของเจ้าแห่งรัตติกาล!',
                    'partial' => 'วิญญาณ/สุนัขล่าเนื้อส่งเสียงเตือนภัย! ปาร์ตี้ปราบมันลงได้แต่ศัตรูเริ่มรู้ตัวแล้ว',
                    'fail'    => 'หมอกมืดหนาทึบดูดพลังชีวิตขณะฝ่ารั้วอาคมเข้ามา',
                    'item'    => 'ยันต์เงินศักดิ์สิทธิ์',
                    'choices' => ['ขึ้นบันไดวนไปยังห้องสมุดต้องห้าม', 'สำรวจห้องใต้ดินอย่างระมัดระวัง', 'เปิดม่านให้แสงส่องทะลุห้องโถง', 'สะกดรอยตามเงาลึกลับที่เดินผ่านไป'],
                ],
                1 => [
                    'success' => 'พบกลไกหนังสือลับและอาวุธปราบวิญญาณที่ซ่อนไว้สำหรับภารกิจนี้!',
                    'partial' => 'บริวารเงามืดซุ่มโจมตีจากด้านหลัง ปาร์ตี้ไล่ต้อนพวกมันหนีไปได้พร้อมแผลถลอก',
                    'fail'    => 'ภาพวาดต้องสาปปลดปล่อยคลื่นหวาดกลัว ทำให้เสียจังหวะและโดนโจมตีทีเผลอ',
                    'item'    => 'ตะเกียงวิญญาณ',
                    'choices' => ['บุกทะลวงสู่หอคอยกลาง', 'ทำลายกระจกมนตราที่คอยฟื้นพลังให้ศัตรู', 'ซุ่มรอจังหวะโจมตีขบวนองครักษ์', 'ฟื้นฟูพลังปาร์ตี้ก่อนขึ้นชั้นบนสุด'],
                ],
                2 => [
                    'success' => 'เสียงระฆังดังก้อง! ปาร์ตี้ทำลายแหล่งพลังมืดและเปิดประตูสู่จุดหมายได้สำเร็จ',
                    'partial' => 'ฝูงอสูรโถมเข้าขวางทาง แต่ปาร์ตี้ฝ่าขึ้นไปประจันหน้ากับตัวการใหญ่จนได้',
                    'fail'    => 'กับดักเวททำงานทั่วห้องโถง เสียเลือดหนักแต่จุดหมายอยู่ตรงหน้าแล้ว!',
                    'item'    => 'น้ำมนต์สุริยัน',
                    'choices' => ['ใช้ไอเท็มศักดิ์สิทธิ์ใส่ศัตรูทันที!', 'ล้อมกรอบโจมตีพร้อมกันทุกทิศทาง', 'ป้องกันเวทมนตร์แล้วสวนกลับจุดตาย', 'รีบทำภารกิจ「' . $room['goal_objective'] . '」ให้จบในตาเดียว'],
                ],
                3 => [
                    'success' => 'แสงสว่างสาดเข้าทำลายคำสาป! ปาร์ตี้ทำภารกิจ「' . $room['goal_objective'] . '」สำเร็จสมบูรณ์!',
                    'partial' => 'ท่ามกลางการปะทะอันดุเดือด ปาร์ตี้ปิดฉากวิกฤตได้ในวินาทีสุดท้าย!',
                    'fail'    => 'บอสแปลงร่างเป็นอสูรเงาโจมตีสวนกลับ! ปาร์ตี้ต้องยืนหยัดอีกเฮือกเดียว',
                    'item'    => 'ตราอัศวินรุ่งอรุณ',
                    'choices' => ['รวมพลังปิดฉากศัตรูตรงหน้าทันที!', 'ใช้ยันต์และอาวุธศักดิ์สิทธิ์โจมตีประสาน', 'คุ้มกันแนวหน้าและฟื้นฟูพลังทีม', 'พุ่งเข้าชิงชัยในจังหวะชี้เป็นชี้ตาย'],
                ],
            ],
            'survival' => [
                0 => [
                    'success' => 'ตั้งจุดปลอดภัยและกู้แผนที่/สัญญาณนำทางเริ่มต้นได้สำเร็จ ทุกคนพร้อมลุยลึกเข้าไป!',
                    'partial' => 'สิ่งมีชีวิตปริศนา/ระบบรักษาความปลอดภัยโผล่มาขวาง ปาร์ตี้ถอยตั้งหลักและเอาตัวรอดมาได้',
                    'fail'    => 'พายุ/กับดักซัดเข้าใส่ตั้งแต่นาทีแรก ทำให้อุปกรณ์เสียหายเล็กน้อยและบาดเจ็บ',
                    'item'    => 'เครื่องส่งสัญญาณฉุกเฉิน',
                    'choices' => ['เดินหน้าเข้าสู่โซนชั้นใน', 'ซ่อมแซมอุปกรณ์และสแกนหาภัยคุกคาม', 'หาเสบียงและพลังงานสำรองให้ปาร์ตี้', 'ล่อความสนใจศัตรูเพื่อเปิดทาง'],
                ],
                1 => [
                    'success' => 'เจาะรหัส/ไขปริศนาโบราณได้สำเร็จ! เปิดเส้นทางลัดและเจอคลังเสบียงสำคัญ',
                    'partial' => 'ฝูงสัตว์กลายพันธุ์/โดรนจู่โจมไล่ต้อน ปาร์ตี้ช่วยกันสกัดจนรอดพ้นอันตรายมาได้',
                    'fail'    => 'ก๊าซพิษ/แรงดันรั่วไหล ทำให้ทุกคนต้องเร่งฝ่าออกไปอย่างทุลักทุเล',
                    'item'    => 'ชุดเกราะเสริมพลังงาน',
                    'choices' => ['บุกตรงไปยังแกนกลางเป้าหมาย', 'วางกับดักย้อนศรจัดการตัวจ่าฝูง', 'ปลดล็อกทางหนีฉุกเฉิน', 'รักษาเพื่อนร่วมทีมและเตรียมสู้ใหญ่'],
                ],
                2 => [
                    'success' => 'เข้าใกล้จุดหมายสูงสุดแล้ว! ปาร์ตี้คุมพื้นที่ยุทธศาสตร์ได้เหนือกว่าและพร้อมเผด็จศึก',
                    'partial' => 'อสูรยักษ์/บอสปรากฏตัวขวางทาง ปาร์ตี้ประสานงานต้านทานการโจมตีสุดกำลัง',
                    'fail'    => 'แรงสั่นสะเทือนทำลายทางเดิน ปาร์ตี้บาดเจ็บหนักแต่จุดหมายอยู่แค่เอื้อมแล้ว!',
                    'item'    => 'คีย์การ์ดระดับสูงสุด',
                    'choices' => ['ระดมโจมตีจุดอ่อนแกนกลางทันที!', 'กดสวิตช์ทำลายระบบป้องกันของศัตรู', 'ช่วยกันฝ่าวงล้อมไปสู่เป้าหมายหลัก', 'ใช้ไอเท็มพิเศษพลิกสถานการณ์'],
                ],
                3 => [
                    'success' => 'ภารกิจ「' . $room['goal_objective'] . '」สำเร็จครบ 100%! ปาร์ตี้เอาชีวิตรอดและสร้างตำนานได้สำเร็จ!',
                    'partial' => 'ในวินาทีเฉียดตาย ทุกคนร่วมแรงร่วมใจฝ่าวิกฤตจนบรรลุเป้าหมายได้ในที่สุด!',
                    'fail'    => 'ศัตรูคำรามเฮือกสุดท้าย! ปาร์ตี้ต้องยืนหยัดสู้ต่ออีกเพียงรอบเดียวเพื่อคว้าชัย',
                    'item'    => 'เหรียญกล้าหาญผู้รอดชีวิต',
                    'choices' => ['ทุ่มสุดตัวปิดภารกิจทันที!', 'ป้องกันเพื่อนร่วมทีมและสวนกลับ', 'เร่งเครื่อง/พุ่งตัวเข้าสู่เส้นชัย', 'ใช้พลังประสานทั้งหมดของปาร์ตี้'],
                ],
            ],
        ];

        $node = $chapters[$arc][$stage];
        if ($tier === 'success') {
            $quest_delta = $has_crit_20 ? 30 : 25;
            $hp_delta    = $has_crit_20 ? 2 : 0;
            $reward      = $node['item'];
        } elseif ($tier === 'partial') {
            $quest_delta = 18;
            $hp_delta    = -2;
            $reward      = '';
        } else {
            $quest_delta = ($stage === 3) ? 10 : 8;
            $hp_delta    = $has_crit_1 ? -6 : -4;
            $reward      = '';
        }

        $actor_prefix = ($actor !== '' && $action_text !== '') ? "{$actor} เลือก「{$action_text}」({$roll_text}) — " : '';
        $next_progress = min(100, $prog + $quest_delta);
        return [
            'narrative'      => $actor_prefix . $node[$tier],
            'summary'        => "บทที่ " . ($stage + 1) . " ของ {$room['story_theme']} (คืบหน้า {$next_progress}%)",
            'choices'        => $node['choices'],
            'next_dc'        => 10 + $stage,
            'hp_delta'       => $hp_delta,
            'quest_delta'    => $quest_delta,
            'reward_item'    => $reward,
            'outcome_status' => ($next_progress >= 100) ? 'won' : 'playing',
        ];
    }
}
