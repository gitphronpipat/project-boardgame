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
     * Offline Story Engine (3 เส้นเรื่องใหญ่แบบหลายบท ไม่ใช้ Token เลย)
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
        $tier  = ($ratio >= 0.6 || $has_crit_20) ? 'success' : (($ratio >= 0.35) ? 'partial' : 'fail');

        $theme_text = isset($room['story_theme']) ? (string)$room['story_theme'] : '';
        $arc = 'dungeon';
        if (mb_stripos($theme_text, 'แวมไพร์') !== false || mb_stripos($theme_text, 'คฤหาสน์') !== false) {
            $arc = 'vampire';
        } elseif (mb_stripos($theme_text, 'เกาะ') !== false || mb_stripos($theme_text, 'อวกาศ') !== false || mb_stripos($theme_text, 'สถานี') !== false) {
            $arc = 'survival';
        }

        $prog = isset($room['quest_progress']) ? (int)$room['quest_progress'] : 0;
        $stage = ($prog < 25) ? 0 : (($prog < 55) ? 1 : (($prog < 80) ? 2 : 3));

        $chapters = [
            'dungeon' => [
                0 => [
                    'success' => 'ปาร์ตี้ปลดกลไกประตูลับหน้าสุสานได้สำเร็จ! พบร่องรอยคบไฟและหีบเสบียงของนักผจญภัยรุ่นก่อน พร้อมแผนที่มุ่งสู่โถงกลาง',
                    'partial' => 'ประตูหินเปิดออกพร้อมเสียงดังสนั่น กองทัพโครงกระดูกยามเฝ้าประตูโผล่มาปะทะ ปาร์ตี้ฝ่าวงล้อมมาได้แต่เสียเลือดเล็กน้อย',
                    'fail'    => 'กับดักลูกธนูอาบยาพิษทำงาน! ปาร์ตี้หลบไม่ทันบางส่วนก่อนจะพังประตูเข้าไปในโถงมืดได้',
                    'item'    => 'คบเพลิงนิรันดร์',
                    'choices' => ['เดินเลียบกำแพงตรวจหากับดักในโถงกลาง', 'บุกโจมตีกองลาดตระเวนออร์คที่เห็นข้างหน้า', 'เปิดอ่านจารึกโบราณเพื่อหากุญแจลับ', 'ตั้งค่ายพักสั้นๆ พันแผลและเสริมเกราะ'],
                ],
                1 => [
                    'success' => 'โถงอัศวินต้องสาปถูกเคลียร์อย่างรวดเร็ว! คุณค้นพบห้องคลังแสงลับที่มีอาวุธเรืองแสงรออยู่',
                    'partial' => 'มิโนทอร์ผู้พิทักษ์พุ่งเข้าชนแนวหน้า ปาร์ตี้ช่วยกันต้านไว้ได้แต่เหนื่อยล้าไม่น้อย',
                    'fail'    => 'พื้นห้องถล่มลงสู่ชั้นใต้ดินลึก! ทุกคนร่วงกระแทกพื้นและต้องรีบตั้งสติสู้กับฝูงค้างคาวปีศาจ',
                    'item'    => 'ดาบเพลิงโบราณ',
                    'choices' => ['ข้ามสะพานโซ่เหนือลาวาไปยังประตูบอส', 'ลอบเข้าไปขโมยกุญแจจากผู้คุมเงา', 'ใช้เวทและทักษะส่องแสงสลายคำสาป', 'ร่วมมือกันเปิดประตูเหล็กยักษ์พร้อมกัน'],
                ],
                2 => [
                    'success' => 'สะพานแห่งไฟถูกข้ามผ่านอย่างเหนือชั้น! เบื้องหน้าคือบัลลังก์ของจอมมารผู้เฝ้าเป้าหมาย「' . $room['goal_objective'] . '」',
                    'partial' => 'การต่อสู้หน้าประตูบอสดุเดือดเลือดพล่าน แต่ปาร์ตี้ยังรวมพลังกันเปิดทางเข้าไปประจันหน้าบอสได้',
                    'fail'    => 'คลื่นคำสาปของจอมมารซัดเข้าใส่ปาร์ตี้เต็มๆ ก่อนเข้าห้องโถงใหญ่ ทุกคนบาดเจ็บแต่ยังถอยไม่ได้',
                    'item'    => 'เกราะเกล็ดมังกร',
                    'choices' => ['ประสานท่าไม้ตายโจมตีจุดอ่อนบอสทันที!', 'ล่อให้บอสติดกับดักเสาหินในห้อง', 'ร่ายพลังป้องกันและฮีลปาร์ตี้เต็มกำลัง', 'ฉวยจังหวะชิงเป้าหมายหลักท่ามกลางความชุลมุน'],
                ],
                3 => [
                    'success' => 'การโจมตีครั้งสุดท้ายปิดฉากบอสลงอย่างงดงาม! แสงสว่างสาดส่องทั่วดันเจี้ยน ปาร์ตี้บรรลุเป้าหมาย「' . $room['goal_objective'] . '」!',
                    'partial' => 'แม้บอสจะฮึดสู้เฮือกสุดท้ายจนทุกคนสะบักสะบอม แต่ปาร์ตี้ก็โค่นมันลงและคว้าชัยชนะมาได้!',
                    'fail'    => 'บอสคำรามกึกก้องและโต้กลับอย่างรุนแรง! ปาร์ตี้ต้องทุ่มสุดตัวในจังหวะถัดไปเพื่อปิดเกม',
                    'item'    => 'มงกุฎผู้พิชิตดันเจี้ยน',
                    'choices' => ['ปิดบัญชีบอสด้วยพลังทั้งหมดที่มี!', 'ประคองเพื่อนที่บาดเจ็บแล้วโต้กลับ', 'ใช้ไอเท็มที่เก็บมาปลิดชีพศัตรู', 'รวบรวมพลังปาร์ตี้พุ่งเข้าใส่พร้อมกัน'],
                ],
            ],
            'vampire' => [
                0 => [
                    'success' => 'ปาร์ตี้แอบเข้าทางเรือนกระจกหลังคฤหาสน์ได้เงียบกริบ และเจอบันทึกจุดอ่อนของเคานต์แวมไพร์!',
                    'partial' => 'สุนัขล่าเนื้อปีศาจเห่าเตือนภัย! ทุกคนช่วยกันปราบมันลงได้แต่คฤหาสน์เริ่มตื่นตัวแล้ว',
                    'fail'    => 'หมอกเลือดหนาทึบดูดพลังชีวิตของปาร์ตี้ขณะฝ่ารั้วเหล็กเข้ามาในโถงคฤหาสน์',
                    'item'    => 'ยันต์เงินกันแวมไพร์',
                    'choices' => ['ขึ้นบันไดวนไปยังห้องสมุดต้องห้าม', 'สำรวจโลงศพในห้องใต้ดินอย่างระมัดระวัง', 'เปิดม่านให้แสงจันทร์ส่องทะลุห้องโถง', 'สะกดรอยตามพ่อบ้านลึกลับที่เดินผ่านไป'],
                ],
                1 => [
                    'success' => 'ในห้องสมุดต้องห้าม คุณพบกลไกหนังสือลับและอาวุธเงินที่ซ่อนไว้สำหรับปราบขุนนางรัตติกาล',
                    'partial' => 'ข้ารับใช้แวมไพร์ซุ่มโจมตีจากเงามืด ปาร์ตี้ไล่ต้อนพวกมันหนีไปได้พร้อมแผลถลอก',
                    'fail'    => 'ภาพวาดต้องสาปปลดปล่อยคลื่นหวาดกลัว ทำให้ปาร์ตี้สับสนและโดนโจมตีทีเผลอ',
                    'item'    => 'ลิ่มไม้โอ๊คศักดิ์สิทธิ์',
                    'choices' => ['บุกทะลวงสู่หอคอยนาฬิกากลางคฤหาสน์', 'ทำลายกระจกมนตราที่คอยฟื้นพลังให้ศัตรู', 'ซุ่มรอจังหวะโจมตีขบวนองครักษ์แวมไพร์', 'ฟื้นฟูพลังปาร์ตี้ก่อนขึ้นชั้นบนสุด'],
                ],
                2 => [
                    'success' => 'เสียงระฆังเที่ยงคืนดังก้อง! ปาร์ตี้ทำลายแหล่งพลังเลือดและเปิดประตูห้องบัลลังก์สีชาดได้สำเร็จ',
                    'partial' => 'ฝูงค้างคาวโลหิตโถมเข้าขวางทาง แต่ปาร์ตี้ฝ่าขึ้นไปประจันหน้ากับเจ้าแห่งรัตติกาลจนได้',
                    'fail'    => 'กับดักเวทเลือดทำงานทั่วห้องโถง ปาร์ตี้เสียเลือดหนักแต่ประตูห้องบอสอยู่ตรงหน้าแล้ว',
                    'item'    => 'น้ำมนต์สุริยัน',
                    'choices' => ['ปาขวดน้ำมนต์สุริยันใส่เจ้าแห่งรัตติกาล!', 'ล้อมกรอบโจมตีพร้อมกันทุกทิศทาง', 'ป้องกันเวทมนตร์เลือดแล้วสวนกลับจุดตาย', 'รีบทำภารกิจ「' . $room['goal_objective'] . '」ให้จบในตาเดียว'],
                ],
                3 => [
                    'success' => 'แสงอาทิตย์ยามรุ่งอรุณสาดเข้าทำลายคำสาปคฤหาสน์! ปาร์ตี้ทำภารกิจ「' . $room['goal_objective'] . '」สำเร็จสมบูรณ์!',
                    'partial' => 'ท่ามกลางการปะทะอันดุเดือด ปาร์ตี้ตอกลิ่มปิดฉากวิกฤตได้ในวินาทีสุดท้าย!',
                    'fail'    => 'เจ้าแห่งรัตติกาลแปลงร่างเป็นอสูรเงาโจมตีสวนกลับ! ปาร์ตี้ต้องยืนหยัดอีกเฮือกเดียว',
                    'item'    => 'ตราอัศวินรุ่งอรุณ',
                    'choices' => ['รวมพลังปิดฉากศัตรูตรงหน้าทันที!', 'ใช้ยันต์เงินและอาวุธศักดิ์สิทธิ์โจมตีประสาน', 'คุ้มกันแนวหน้าและฟื้นฟูพลังทีม', 'พุ่งเข้าชิงชัยในจังหวะชี้เป็นชี้ตาย'],
                ],
            ],
            'survival' => [
                0 => [
                    'success' => 'ปาร์ตี้ตั้งจุดปลอดภัยและกู้สัญญาณ/แผนที่นำทางเริ่มต้นได้สำเร็จ ทุกคนพร้อมลุยลึกเข้าไป!',
                    'partial' => 'สิ่งมีชีวิตปริศนา/ระบบรักษาความปลอดภัยโผล่มาขวาง ปาร์ตี้ถอยตั้งหลักและเอาตัวรอดมาได้',
                    'fail'    => 'พายุ/ระบบกับดักซัดเข้าใส่ปาร์ตี้ตั้งแต่นาทีแรก ทำให้อุปกรณ์เสียหายเล็กน้อยและบาดเจ็บ',
                    'item'    => 'เครื่องส่งสัญญาณฉุกเฉิน',
                    'choices' => ['เดินหน้าเข้าสู่โซนวิจัย/ซากอารยธรรมชั้นใน', 'ซ่อมแซมอุปกรณ์และสแกนหาภัยคุกคาม', 'หาเสบียงและพลังงานสำรองให้ปาร์ตี้', 'แบ่งทีมล่อความสนใจศัตรูเพื่อเปิดทาง'],
                ],
                1 => [
                    'success' => 'ปาร์ตี้เจาะรหัสผ่าน/ไขปริศนาโบราณได้สำเร็จ! เปิดเส้นทางลัดและเจอคลังเสบียงสำคัญ',
                    'partial' => 'ฝูงสัตว์กลายพันธุ์/โดรนจู่โจมไล่ต้อน ปาร์ตี้ช่วยกันยิงสกัดจนรอดพ้นอันตรายมาได้',
                    'fail'    => 'ก๊าซพิษ/รังสีรั่วไหลในเขตชั้นกลาง ทำให้ทุกคนต้องเร่งฝ่าออกไปอย่างทุลักทุเล',
                    'item'    => 'ชุดเกราะเสริมพลังงาน',
                    'choices' => ['บุกตรงไปยังแกนกลาง/ยอดภูเขา', 'วางกับดักย้อนศรจัดการตัวจ่าฝูง', 'แฮ็ก/ปลดล็อกทางหนีฉุกเฉิน', 'รักษาเพื่อนร่วมทีมและรวมกลุ่มเตรียมสู้ใหญ่'],
                ],
                2 => [
                    'success' => 'เข้าใกล้จุดหมายสูงสุดแล้ว! ปาร์ตี้คุมพื้นที่ยุทธศาสตร์ได้เหนือกว่าและพร้อมเผด็จศึก',
                    'partial' => 'อสูรยักษ์/บอสจักรกลปรากฏตัวขวางทางออก ปาร์ตี้ประสานงานต้านทานการโจมตีสุดกำลัง',
                    'fail'    => 'แรงสั่นสะเทือนทำลายทางเดิน ปาร์ตี้บาดเจ็บหนักแต่จุดหมายอยู่แค่เอื้อมแล้ว!',
                    'item'    => 'คีย์การ์ดระดับสูงสุด',
                    'choices' => ['ระดมยิง/โจมตีจุดอ่อนแกนกลางทันที!', 'กดสวิตช์ทำลายระบบป้องกันของศัตรู', 'ช่วยกันฝ่าวงล้อมไปสู่เป้าหมายหลัก', 'ใช้ไอเท็มพิเศษพลิกสถานการณ์'],
                ],
                3 => [
                    'success' => 'ภารกิจ「' . $room['goal_objective'] . '」สำเร็จครบ 100%! ปาร์ตี้เอาชีวิตรอดและสร้างตำนานบทใหม่ได้สำเร็จ!',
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

        $next_progress = min(100, $prog + $quest_delta);
        return [
            'narrative'      => $node[$tier] . " (ทอยผ่าน {$pass_count}/{$total_count} คน เทียบ DC {$dc})",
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
