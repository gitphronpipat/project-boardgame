<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * System_log — บันทึกประวัติการเล่นเกม, ปัญหา AI และเหตุการณ์สำคัญลง Firebase (system_logs)
 * รองรับการตั้งเวลาลบอัตโนมัติ (retention_hours) และจำนวนสูงสุด (max_entries) จาก settings/logs
 */
class System_log
{
    private $CI;
    private $cached_settings = null;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('firebase_lib');
    }

    public function get_settings()
    {
        if ($this->cached_settings !== null) {
            return $this->cached_settings;
        }

        $saved = $this->CI->firebase_lib->get_by_key('settings', 'logs');
        $retention = (is_array($saved) && isset($saved['retention_hours'])) ? max(0, (int)$saved['retention_hours']) : 24;
        $max_entries = (is_array($saved) && isset($saved['max_entries'])) ? (int)$saved['max_entries'] : 200;
        $max_entries = max(50, min(500, $max_entries));

        $this->cached_settings = [
            'retention_hours' => $retention,
            'max_entries'     => $max_entries,
            'updated_at'      => (is_array($saved) && isset($saved['updated_at'])) ? (int)$saved['updated_at'] : 0,
            'updated_by'      => (is_array($saved) && isset($saved['updated_by'])) ? (string)$saved['updated_by'] : '',
        ];
        return $this->cached_settings;
    }

    public function save_settings($retention_hours, $max_entries, $updated_by = '')
    {
        $retention = max(0, (int)$retention_hours);
        $max_cap   = max(50, min(500, (int)$max_entries));

        $payload = [
            'retention_hours' => $retention,
            'max_entries'     => $max_cap,
            'updated_at'      => time(),
            'updated_by'      => (string)$updated_by,
        ];
        $this->CI->firebase_lib->set('settings', 'logs', $payload);
        $this->cached_settings = $payload;
        return $payload;
    }

    public function record($level, $source, $message, $context = [], $category = 'system')
    {
        try {
            $id = 'log_' . time() . '_' . rand(100, 999);
            $user = $this->CI->session ? (string)$this->CI->session->userdata('username') : '';
            $clean_ctx = is_array($context) ? $this->_sanitize_context($context) : [];

            $entry = [
                'id'       => $id,
                'time'     => time(),
                'level'    => strtoupper((string)$level),
                'category' => strtolower((string)$category),
                'source'   => (string)$source,
                'user'     => $user !== '' ? $user : 'guest',
                'message'  => mb_substr((string)$message, 0, 400),
                'context'  => !empty($clean_ctx) ? json_encode($clean_ctx, JSON_UNESCAPED_UNICODE) : '',
            ];
            $this->CI->firebase_lib->update('system_logs', $id, $entry);

            // สุ่มกวาดล้าง ~10% ของการบันทึกเพื่อไม่ให้หน่วงทุกเทิร์น
            if (rand(1, 10) === 1) {
                $this->prune_expired();
            }
        } catch (\Throwable $e) {
            // ไม่ให้ logger ทำให้ request หลักพัง
        }
    }

    /**
     * ลบ Log ที่หมดอายุตาม retention_hours และส่วนเกิน max_entries
     * @return int จำนวนรายการที่ถูกลบ
     */
    public function prune_expired()
    {
        $deleted = 0;
        try {
            $cfg = $this->get_settings();
            $all = $this->CI->firebase_lib->get_all('system_logs');
            if (!is_array($all) || empty($all)) {
                return 0;
            }

            $now = time();
            $cutoff = ($cfg['retention_hours'] > 0) ? ($now - ($cfg['retention_hours'] * 3600)) : 0;
            $kept = [];

            foreach ($all as $item) {
                $key = !empty($item['firebase_key']) ? $item['firebase_key'] : (isset($item['id']) ? $item['id'] : '');
                $t = isset($item['time']) ? (int)$item['time'] : 0;
                if ($cutoff > 0 && $t > 0 && $t < $cutoff && $key !== '') {
                    $this->CI->firebase_lib->delete('system_logs', $key);
                    $deleted++;
                } else {
                    $kept[] = $item;
                }
            }

            if (count($kept) > $cfg['max_entries']) {
                usort($kept, function ($a, $b) {
                    $ta = isset($a['time']) ? (int)$a['time'] : 0;
                    $tb = isset($b['time']) ? (int)$b['time'] : 0;
                    return $ta - $tb;
                });
                $excess = count($kept) - $cfg['max_entries'];
                for ($i = 0; $i < $excess; $i++) {
                    $key = !empty($kept[$i]['firebase_key']) ? $kept[$i]['firebase_key'] : (isset($kept[$i]['id']) ? $kept[$i]['id'] : '');
                    if ($key !== '') {
                        $this->CI->firebase_lib->delete('system_logs', $key);
                        $deleted++;
                    }
                }
            }
        } catch (\Throwable $e) {
            return $deleted;
        }
        return $deleted;
    }

    public function get_logs($limit = 200)
    {
        $this->prune_expired();
        $all = $this->CI->firebase_lib->get_all('system_logs');
        if (!is_array($all)) {
            return [];
        }
        usort($all, function ($a, $b) {
            $ta = isset($a['time']) ? (int)$a['time'] : 0;
            $tb = isset($b['time']) ? (int)$b['time'] : 0;
            return $tb - $ta;
        });
        return array_slice($all, 0, max(1, (int)$limit));
    }

    public function delete_one($log_id)
    {
        $id = trim((string)$log_id);
        if ($id === '') return false;
        return $this->CI->firebase_lib->delete('system_logs', $id);
    }

    public function clear_all()
    {
        return $this->CI->firebase_lib->delete('system_logs', '');
    }

    private function _sanitize_context($ctx)
    {
        $out = [];
        foreach ($ctx as $k => $v) {
            $lk = strtolower((string)$k);
            if (strpos($lk, 'password') !== false || strpos($lk, 'api_key') !== false || strpos($lk, 'token') !== false || strpos($lk, 'secret') !== false) {
                $out[$k] = '[REDACTED]';
                continue;
            }
            if (is_array($v)) {
                $out[$k] = $this->_sanitize_context($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
