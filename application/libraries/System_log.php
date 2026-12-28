<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * System_log — บันทึก Error / เหตุการณ์สำคัญของระบบลง Firebase (system_logs)
 * เก็บเฉพาะ 40 รายการล่าสุดเพื่อไม่ให้เปลืองพื้นที่และทำให้ Admin ตรวจสอบปัญหาได้ทันที
 */
class System_log
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('firebase_lib');
    }

    public function record($level, $source, $message, $context = [])
    {
        try {
            $id = 'log_' . time() . '_' . rand(100, 999);
            $user = $this->CI->session ? (string)$this->CI->session->userdata('username') : '';
            $entry = [
                'id'      => $id,
                'time'    => time(),
                'level'   => strtoupper((string)$level),
                'source'  => (string)$source,
                'user'    => $user !== '' ? $user : 'guest',
                'message' => mb_substr((string)$message, 0, 260),
                'context' => is_array($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '',
            ];
            $this->CI->firebase_lib->update('system_logs', $id, $entry);

            // ตัดให้เหลือไม่เกิน 40 รายการล่าสุด
            $all = $this->CI->firebase_lib->get_all('system_logs');
            if (is_array($all) && count($all) > 40) {
                usort($all, function ($a, $b) {
                    $ta = isset($a['time']) ? (int)$a['time'] : 0;
                    $tb = isset($b['time']) ? (int)$b['time'] : 0;
                    return $ta - $tb;
                });
                $excess = count($all) - 40;
                for ($i = 0; $i < $excess; $i++) {
                    if (!empty($all[$i]['firebase_key'])) {
                        $this->CI->firebase_lib->delete('system_logs', $all[$i]['firebase_key']);
                    }
                }
            }
        } catch (\Throwable $e) {
            // ไม่ให้ logger ทำให้ request หลักพัง
        }
    }
}
