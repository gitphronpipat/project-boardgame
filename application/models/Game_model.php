<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Game_model — จัดการข้อมูลเกมทั้งหมด
 * ดึงข้อมูลจาก application/config/games.php
 */
class Game_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->config->load('games', TRUE);
    }

    /**
     * ดึงรายการเกมทั้งหมดจาก application/views/menugame.php
     * @return array
     */
    public function get_all()
    {
        $file = APPPATH . 'views/menugame.php';
        if (file_exists($file)) {
            $games = include $file;
            if (is_array($games)) {
                return $games;
            }
        }
        $games = $this->config->item('games', 'games');
        return !empty($games) ? $games : [];
    }

    /**
     * ดึงข้อมูลเกมตาม key
     * @param string $key
     * @return array|null
     */
    public function get_by_key($key)
    {
        $games = $this->get_all();
        return isset($games[$key]) ? $games[$key] : null;
    }

    /**
     * ดึงรายการเกมตามสถานะ (เช่น 'ready' หรือ 'coming_soon')
     * @param string $status
     * @return array
     */
    public function get_by_status($status)
    {
        $games = $this->get_all();
        return array_filter($games, function ($game) use ($status) {
            return isset($game['status']) && $game['status'] === $status;
        });
    }

    /**
     * ดึงรายการเกมตามหมวดหมู่
     * @param string $category
     * @return array
     */
    public function get_by_category($category)
    {
        $games = $this->get_all();
        return array_filter($games, function ($game) use ($category) {
            return isset($game['category']) && $game['category'] === $category;
        });
    }

    /**
     * แปลง game_key เป็น route slug หลักของเกม
     */
    public function get_route_slug($game_key)
    {
        $game = $this->get_by_key($game_key);
        if ($game && !empty($game['route'])) {
            return $game['route'];
        }
        return ($game_key === 'tictactoe') ? 'xo' : (string)$game_key;
    }

    /**
     * แปลง game_key เป็น key มาตรฐานที่ใช้ใน Firebase (games/{fb_key}, game/{fb_key})
     */
    public function get_firebase_key($game_key)
    {
        if ($game_key === 'tictactoe' || $game_key === 'xo') {
            return 'xo';
        }
        return $this->get_route_slug($game_key);
    }

    /**
     * รวมรายการ key ของทุกเกมในระบบ (สำหรับย้ายสถิติหรือตรวจสถานะแบบ Dynamic)
     */
    public function get_all_firebase_keys()
    {
        $games = $this->get_all();
        $keys  = [];
        foreach ($games as $k => $g) {
            $keys[] = $k;
            if (!empty($g['route'])) {
                $keys[] = $g['route'];
            }
            $keys[] = $this->get_firebase_key($k);
        }
        return array_values(array_unique(array_filter($keys)));
    }

    /**
     * ค้นหาห้องเกมที่กำลังเปิดเล่นอยู่ใน Firebase (games/{fb_key}/{room_id}) แบบ Dynamic
     * @return array|null ['game_key', 'firebase_key', 'route', 'room']
     */
    public function find_active_room($firebase_lib, $room_id, $preferred_game_key = null)
    {
        if (empty($room_id)) {
            return null;
        }

        $games = $this->get_all();
        $candidates = [];

        if (!empty($preferred_game_key)) {
            $candidates[$preferred_game_key] = [
                'fb_key' => $this->get_firebase_key($preferred_game_key),
                'route'  => $this->get_route_slug($preferred_game_key),
            ];
        }

        foreach ($games as $k => $g) {
            if (isset($g['status']) && $g['status'] === 'ready') {
                $candidates[$k] = [
                    'fb_key' => $this->get_firebase_key($k),
                    'route'  => $this->get_route_slug($k),
                ];
            }
        }

        $checked_fb = [];
        foreach ($candidates as $g_key => $meta) {
            $fb_key = $meta['fb_key'];
            if (isset($checked_fb[$fb_key])) {
                continue;
            }
            $checked_fb[$fb_key] = true;

            $room = $firebase_lib->get_by_key('games/' . $fb_key, $room_id);
            if (!empty($room)) {
                return [
                    'game_key'     => $g_key,
                    'firebase_key' => $fb_key,
                    'route'        => $meta['route'],
                    'room'         => $room,
                ];
            }
        }

        return null;
    }
}
