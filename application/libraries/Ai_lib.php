<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ai_lib — Shared AI Engine for Board Games
 * รองรับการสลับ Provider และ Model จากทั้ง Admin (Firebase settings/ai) และหัวห้องเกม (Host Override):
 * - 'gemini'  : Google Gemini REST API (แนะนำสำหรับ Vercel / ออนไลน์ 24 ชม.)
 * - 'ollama'  : Local Ollama API (สำหรับรันฟรีบนเครื่อง Localhost / Tunnel)
 * - 'offline' : ใช้ระบบจำลองเหตุการณ์ใน PHP (ไม่ใช้ Token / ไม่ต้องต่อเน็ต)
 */
class Ai_lib
{
    private $CI;

    public $default_gemini_models = [
        'gemini-3.5-flash-lite',
        'gemini-3.5-flash',
        'gemini-2.5-flash-lite',
    ];

    public $default_ollama_models = [
        'qwen3:4b',
        'qwen2.5:7b',
        'qwen3:8b',
        'scb10x/llama3.1-typhoon2-8b-instruct',
        'gemma3:4b',
        'qwen2.5:3b',
    ];

    public $default_opencode_models = [
        'opencode/big-pickle',
        'opencode/deepseek-v4.1-flash',
        'opencode/mimo-v2.6-flash',
        'opencode/nemotron-3.5-lightning',
    ];

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('firebase_lib');
        $this->CI->load->library('system_log');
    }

    private function _normalize_model_list($raw, $fallback)
    {
        $list = [];
        if (is_array($raw)) {
            $list = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $list = preg_split('/[\r\n,]+/', $raw);
        }
        $clean = [];
        foreach ($list as $item) {
            $m = trim((string)$item);
            if ($m !== '' && !in_array($m, $clean, true)) {
                $clean[] = $m;
            }
        }
        return !empty($clean) ? $clean : $fallback;
    }

    /**
     * โหลดการตั้งค่า AI ปัจจุบัน (Firebase settings/ai + Env fallback)
     */
    public function get_settings()
    {
        $saved = $this->CI->firebase_lib->get_by_key('settings', 'ai');
        if (!is_array($saved)) {
            $saved = [];
        }

        $env_provider = getenv('AI_PROVIDER') ?: '';
        $env_key      = getenv('GEMINI_API_KEYS') ?: (getenv('GEMINI_API_KEY') ?: '');
        $env_ollama   = getenv('OLLAMA_URL') ?: '';
        $env_omod     = getenv('OLLAMA_MODEL') ?: '';

        $provider = isset($saved['provider']) && in_array($saved['provider'], ['gemini', 'ollama', 'opencode', 'offline'], true)
            ? $saved['provider']
            : (in_array($env_provider, ['gemini', 'ollama', 'opencode', 'offline'], true) ? $env_provider : 'gemini');

        $gemini_models = $this->_normalize_model_list(
            isset($saved['gemini_models']) ? $saved['gemini_models'] : [],
            $this->default_gemini_models
        );
        $ollama_models = $this->_normalize_model_list(
            isset($saved['ollama_models']) ? $saved['ollama_models'] : [],
            $this->default_ollama_models
        );
        $opencode_models = $this->_normalize_model_list(
            isset($saved['opencode_models']) ? $saved['opencode_models'] : [],
            $this->default_opencode_models
        );

        $gemini_model = !empty($saved['gemini_model']) ? trim((string)$saved['gemini_model']) : $gemini_models[0];
        if (!in_array($gemini_model, $gemini_models, true)) {
            array_unshift($gemini_models, $gemini_model);
        }

        $ollama_url   = !empty($saved['ollama_url']) ? rtrim((string)$saved['ollama_url'], '/') : ($env_ollama ? rtrim($env_ollama, '/') : 'http://localhost:11434');
        $ollama_model = !empty($saved['ollama_model']) ? trim((string)$saved['ollama_model']) : ($env_omod ?: $ollama_models[0]);
        if (!in_array($ollama_model, $ollama_models, true)) {
            array_unshift($ollama_models, $ollama_model);
        }

        $opencode_url   = !empty($saved['opencode_url']) ? rtrim((string)$saved['opencode_url'], '/') : 'http://127.0.0.1:4096';
        $opencode_pass  = !empty($saved['opencode_password']) ? (string)$saved['opencode_password'] : (getenv('OPENCODE_PASSWORD') ?: '');
        $opencode_model = !empty($saved['opencode_model']) ? trim((string)$saved['opencode_model']) : $opencode_models[0];
        if (!in_array($opencode_model, $opencode_models, true)) {
            array_unshift($opencode_models, $opencode_model);
        }

        $saved_key = !empty($saved['gemini_api_key']) ? trim((string)$saved['gemini_api_key']) : '';
        $quota_ts  = isset($saved['gemini_quota_exhausted_at']) ? (int)$saved['gemini_quota_exhausted_at'] : 0;

        return [
            'provider'                  => $provider,
            'gemini_model'              => $gemini_model,
            'gemini_models'             => $gemini_models,
            'ollama_url'                => $ollama_url,
            'ollama_model'              => $ollama_model,
            'ollama_models'             => $ollama_models,
            'opencode_url'              => $opencode_url,
            'opencode_model'            => $opencode_model,
            'opencode_models'           => $opencode_models,
            'has_opencode_pass'         => !empty($opencode_pass),
            'has_env_key'               => !empty($env_key),
            'has_saved_key'             => !empty($saved_key),
            'gemini_quota_exhausted_at' => $quota_ts,
            'updated_at'                => isset($saved['updated_at']) ? (int)$saved['updated_at'] : 0,
        ];
    }

    /**
     * คืนค่ารายการ Gemini API Keys ทั้งหมด (รองรับ Multi-Key คั่นด้วยจุลภาค)
     */
    private function _get_gemini_keys()
    {
        $saved = $this->CI->firebase_lib->get_by_key('settings', 'ai');
        $raw_saved = (is_array($saved) && !empty($saved['gemini_api_key'])) ? (string)$saved['gemini_api_key'] : '';
        $raw_env   = getenv('GEMINI_API_KEYS') ?: (getenv('GEMINI_API_KEY') ?: '');

        $combined = trim($raw_saved . ',' . $raw_env, ', ');
        if ($combined === '') {
            return [];
        }
        $parts = array_map('trim', explode(',', $combined));
        return array_values(array_unique(array_filter($parts)));
    }

    private function _is_vercel_calling_localhost($url)
    {
        $is_vercel = (bool)(getenv('VERCEL') || getenv('VERCEL_ENV'));
        if (!$is_vercel) return false;
        return (bool)preg_match('#^https?://(localhost|127\.0\.0\.1)(:|/|$)#i', trim((string)$url));
    }

    /**
     * ดึงรายชื่อโมเดลที่ติดตั้งอยู่จริงจาก Ollama (/api/tags)
     */
    public function fetch_ollama_models($base_url = null)
    {
        $cfg = $this->get_settings();
        $base = rtrim($base_url ? (string)$base_url : $cfg['ollama_url'], '/');
        if ($this->_is_vercel_calling_localhost($base)) {
            return [
                'ok'     => false,
                'models' => [],
                'error'  => 'เว็บบน Vercel เรียก localhost ในคอมไม่ได้ — กรุณารัน start-ollama-tunnel.bat แล้วนำลิงก์ https://...trycloudflare.com มาวางแทน',
            ];
        }
        $url = $base . '/api/tags';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($err || $code >= 400 || $raw === false) {
            return [
                'ok'     => false,
                'models' => [],
                'error'  => $err ?: ('HTTP ' . $code),
            ];
        }

        $json = json_decode((string)$raw, true);
        $names = [];
        if (isset($json['models']) && is_array($json['models'])) {
            foreach ($json['models'] as $m) {
                if (!empty($m['name'])) {
                    $names[] = (string)$m['name'];
                }
            }
        }

        return [
            'ok'     => true,
            'models' => $names,
            'error'  => null,
        ];
    }

    /**
     * ดึงรายชื่อโมเดลที่ API Key ของ Gemini รองรับจริง (GET /v1beta/models)
     */
    public function fetch_gemini_models($override_key = null)
    {
        $use_key = '';
        if (!empty($override_key)) {
            $parts = array_values(array_unique(array_filter(array_map('trim', explode(',', (string)$override_key)))));
            $use_key = !empty($parts) ? $parts[0] : '';
        }
        if ($use_key === '') {
            $keys = $this->_get_gemini_keys();
            if (empty($keys)) {
                return ['ok' => false, 'models' => [], 'error' => 'ยังไม่ได้ตั้งค่า Gemini API Key'];
            }
            $use_key = $keys[0];
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($use_key);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($err || $code >= 400 || $raw === false) {
            $json = json_decode((string)$raw, true);
            $msg = isset($json['error']['message']) ? $json['error']['message'] : ($err ?: ('HTTP ' . $code));
            return ['ok' => false, 'models' => [], 'error' => $msg];
        }

        $json = json_decode((string)$raw, true);
        $models = [];
        if (isset($json['models']) && is_array($json['models'])) {
            foreach ($json['models'] as $m) {
                $name = isset($m['name']) ? str_replace('models/', '', (string)$m['name']) : '';
                $methods = isset($m['supportedGenerationMethods']) && is_array($m['supportedGenerationMethods'])
                    ? $m['supportedGenerationMethods'] : [];
                if ($name !== '' && strpos($name, 'gemini') === 0 && in_array('generateContent', $methods, true)) {
                    $models[] = $name;
                }
            }
        }
        $models = array_values(array_unique($models));
        return [
            'ok'     => !empty($models),
            'models' => $models,
            'error'  => empty($models) ? 'ไม่พบโมเดล generateContent ที่ใช้งานได้' : null,
        ];
    }

    /**
     * ดึงรายชื่อโมเดลฟรี/ที่เปิดใช้งานใน OpenCode Server (/api/model สำหรับ v2.x และ /config/providers สำหรับ v1.x)
     */
    public function fetch_opencode_models($base_url = null, $password = null)
    {
        $cfg = $this->get_settings();
        $base = rtrim($base_url ? (string)$base_url : $cfg['opencode_url'], '/');
        if ($password === null) {
            $saved = $this->CI->firebase_lib->get_by_key('settings', 'ai');
            $password = (is_array($saved) && !empty($saved['opencode_password'])) ? (string)$saved['opencode_password'] : (getenv('OPENCODE_PASSWORD') ?: '');
        }

        if ($this->_is_vercel_calling_localhost($base)) {
            return [
                'ok'     => false,
                'models' => [],
                'error'  => 'เว็บบน Vercel เรียก 127.0.0.1 ในคอมไม่ได้ — กรุณารัน cloudflared tunnel --url http://127.0.0.1:4096 แล้วนำลิงก์มาวางแทน',
            ];
        }

        $auth_pwd = ($password !== '') ? ('opencode:' . $password) : null;

        // 1. ลอง OpenCode v2.x endpoint (/api/model)
        $v2 = $this->_http_get_json($base . '/api/model', 6, $auth_pwd);
        if ($v2['ok'] && isset($v2['json']['data']) && is_array($v2['json']['data'])) {
            $opencode_models = [];
            $other_models    = [];
            foreach ($v2['json']['data'] as $m) {
                if (!is_array($m)) continue;
                $pid = isset($m['providerID']) ? (string)$m['providerID'] : '';
                $mid = isset($m['modelID']) ? (string)$m['modelID'] : (isset($m['id']) ? (string)$m['id'] : '');
                if ($pid === '' || $mid === '') continue;
                $full = $pid . '/' . $mid;
                if ($pid === 'opencode') {
                    $opencode_models[] = $full;
                } else {
                    $other_models[] = $full;
                }
            }
            $models = array_values(array_unique(array_merge($opencode_models, $other_models)));
            if (!empty($models)) {
                return ['ok' => true, 'models' => $models, 'error' => null];
            }
        }

        // 2. Fallback: OpenCode v1.x endpoint (/config/providers)
        $v1 = $this->_http_get_json($base . '/config/providers', 5, $auth_pwd);
        if (!$v1['ok'] || !is_array($v1['json'])) {
            $err = !$v2['ok'] ? $v2['error'] : ($v1['error'] ?: 'ไม่พบรายชื่อโมเดลจาก OpenCode Server');
            return ['ok' => false, 'models' => [], 'error' => $err];
        }

        $json = $v1['json'];
        $models = [];
        $providers = isset($json['providers']) && is_array($json['providers']) ? $json['providers'] : $json;
        foreach ($providers as $p_key => $p_val) {
            if (!is_array($p_val)) continue;
            $pid = isset($p_val['id']) ? (string)$p_val['id'] : (is_string($p_key) ? $p_key : '');
            $p_models = isset($p_val['models']) && is_array($p_val['models']) ? $p_val['models'] : [];
            foreach ($p_models as $m_key => $m_val) {
                $mid = (is_array($m_val) && !empty($m_val['id'])) ? (string)$m_val['id'] : (is_string($m_key) ? $m_key : '');
                if ($mid !== '' && $pid !== '') {
                    $models[] = $pid . '/' . $mid;
                }
            }
        }
        $models = array_values(array_unique($models));
        return [
            'ok'     => !empty($models),
            'models' => $models,
            'error'  => empty($models) ? 'ไม่พบรายชื่อโมเดลจาก OpenCode Server' : null,
        ];
    }

    /**
     * ทดสอบยิงจริง 1 ครั้งก่อนเริ่มเกม (Preflight Probe) เพื่อเช็กว่าโมเดลที่เลือกยังเหลือ Token/โควตา และเชื่อมต่อได้จริง
     */
    public function preflight_check($provider, $model = '')
    {
        if ($provider === 'offline') {
            return [
                'ok'         => true,
                'code'       => 'ok',
                'provider'   => 'offline',
                'model'      => 'offline',
                'latency_ms' => 0,
                'message'    => 'โหมด Offline Story พร้อมเล่นทันที (ไม่ใช้ Token)',
            ];
        }

        $res = $this->generate_json(
            'Reply with valid JSON only.',
            'Return {"ok":true}',
            30,
            ['provider' => $provider, 'model' => $model]
        );

        $target_model = !empty($res['model']) ? $res['model'] : ($model ?: $provider);
        if ($res['ok']) {
            $this->CI->system_log->record('SUCCESS', 'Ai_lib::preflight_check', 'AI พร้อมใช้งาน (' . $provider . ' / ' . $target_model . ')', [
                'provider'   => $provider,
                'model'      => $target_model,
                'latency_ms' => $res['latency_ms'],
            ], 'ai');
            return [
                'ok'         => true,
                'code'       => 'ok',
                'provider'   => $provider,
                'model'      => $target_model,
                'latency_ms' => $res['latency_ms'],
                'message'    => 'พร้อมเล่น! โมเดล ' . $target_model . ' ตอบสนองปกติ (' . $res['latency_ms'] . ' ms)',
            ];
        }

        $err = isset($res['error']) ? (string)$res['error'] : '';
        $code = isset($res['error_code']) ? $res['error_code'] : 'error';
        if (
            $code === 'gemini_quota_exceeded' ||
            $code === 'quota_exceeded' ||
            stripos($err, '429') !== false ||
            stripos($err, 'quota') !== false ||
            stripos($err, 'rate limit') !== false ||
            stripos($err, 'exhausted') !== false ||
            stripos($err, 'insufficient') !== false
        ) {
            $this->CI->system_log->record('ERROR', 'Ai_lib::preflight_check', 'AI หมดโควตา/Token: ' . $target_model, [
                'provider'   => $provider,
                'model'      => $target_model,
                'code'       => 'quota_exceeded',
                'latency_ms' => $res['latency_ms'],
                'error'      => $err,
            ], 'ai');
            return [
                'ok'         => false,
                'code'       => 'quota_exceeded',
                'provider'   => $provider,
                'model'      => $target_model,
                'latency_ms' => $res['latency_ms'],
                'message'    => 'โมเดล ' . $target_model . ' หมด Token/โควตาแล้ว! กรุณาเปลี่ยนโมเดลหรือเปลี่ยนไปใช้ AI ตัวอื่น',
            ];
        }

        $this->CI->system_log->record('ERROR', 'Ai_lib::preflight_check', 'Preflight ไม่ผ่าน (' . $target_model . '): ' . ($err ?: 'เชื่อมต่อไม่ได้'), [
            'provider'   => $provider,
            'model'      => $target_model,
            'code'       => $code,
            'latency_ms' => $res['latency_ms'],
        ], 'ai');

        return [
            'ok'         => false,
            'code'       => $code,
            'provider'   => $provider,
            'model'      => $target_model,
            'latency_ms' => $res['latency_ms'],
            'message'    => 'ไม่สามารถเริ่มเกมด้วย ' . $target_model . ': ' . ($err ?: 'เชื่อมต่อไม่ได้'),
        ];
    }

    /**
     * ตรวจสอบความพร้อมของ Provider ก่อนให้หัวห้องกดเลือกใช้งาน
     */
    public function check_provider_status($provider)
    {
        $cfg = $this->get_settings();

        if ($provider === 'ollama') {
            $res = $this->fetch_ollama_models($cfg['ollama_url']);
            if (!$res['ok']) {
                $this->CI->system_log->record('ERROR', 'Ai_lib::check_provider_status', 'กดเลือก Local AI ไม่ได้: ' . (!empty($res['error']) ? $res['error'] : 'เชื่อมต่อไม่ได้'), [
                    'provider' => 'ollama',
                    'url'      => $cfg['ollama_url'],
                    'code'     => 'ollama_unreachable',
                    'error'    => isset($res['error']) ? $res['error'] : '',
                ], 'ai');
                return [
                    'ok'      => false,
                    'code'    => 'ollama_unreachable',
                    'message' => 'Local AI ไม่สามารถเชื่อมต่อได้ (' . $cfg['ollama_url'] . ')',
                ];
            }
            $this->CI->system_log->record('INFO', 'Ai_lib::check_provider_status', 'ตรวจสอบ Local AI สำเร็จ (' . count($res['models']) . ' โมเดล)', [
                'provider' => 'ollama',
                'url'      => $cfg['ollama_url'],
            ], 'ai');
            return [
                'ok'          => true,
                'code'        => 'ok',
                'message'     => 'เชื่อมต่อ Local AI สำเร็จ (' . count($res['models']) . ' โมเดล)',
                'live_models' => $res['models'],
            ];
        }

        if ($provider === 'opencode') {
            if ($this->_is_vercel_calling_localhost($cfg['opencode_url'])) {
                $this->CI->system_log->record('ERROR', 'Ai_lib::check_provider_status', 'กดเลือก OpenCode ไม่ได้: เว็บบน Vercel เรียก 127.0.0.1 ไม่ได้', [
                    'provider' => 'opencode',
                    'url'      => $cfg['opencode_url'],
                    'code'     => 'opencode_unreachable',
                ], 'ai');
                return [
                    'ok'      => false,
                    'code'    => 'opencode_unreachable',
                    'message' => 'เว็บบน Vercel เรียก 127.0.0.1 ไม่ได้ (ต้องใช้ Cloudflare Tunnel URL)',
                ];
            }
            $res = $this->fetch_opencode_models($cfg['opencode_url']);
            if (!$res['ok']) {
                $this->CI->system_log->record('ERROR', 'Ai_lib::check_provider_status', 'กดเลือก OpenCode ไม่ได้: ' . (!empty($res['error']) ? $res['error'] : 'เชื่อมต่อไม่ได้'), [
                    'provider' => 'opencode',
                    'url'      => $cfg['opencode_url'],
                    'code'     => 'opencode_unreachable',
                    'error'    => isset($res['error']) ? $res['error'] : '',
                ], 'ai');
                return [
                    'ok'      => false,
                    'code'    => 'opencode_unreachable',
                    'message' => 'OpenCode ไม่สามารถเชื่อมต่อได้ (' . $cfg['opencode_url'] . ')' . (!empty($res['error']) ? ': ' . $res['error'] : ''),
                ];
            }
            $this->CI->system_log->record('INFO', 'Ai_lib::check_provider_status', 'ตรวจสอบ OpenCode สำเร็จ (' . count($res['models']) . ' โมเดล)', [
                'provider' => 'opencode',
                'url'      => $cfg['opencode_url'],
            ], 'ai');
            return [
                'ok'          => true,
                'code'        => 'ok',
                'message'     => 'เชื่อมต่อ OpenCode Server สำเร็จ (' . count($res['models']) . ' โมเดล)',
                'live_models' => $res['models'],
            ];
        }

        if ($provider === 'gemini') {
            $keys = $this->_get_gemini_keys();
            if (empty($keys)) {
                $this->CI->system_log->record('ERROR', 'Ai_lib::check_provider_status', 'กดเลือก Gemini ไม่ได้: ยังไม่ได้ตั้งค่า Gemini API Key', [
                    'provider' => 'gemini',
                    'code'     => 'gemini_no_key',
                ], 'ai');
                return [
                    'ok'      => false,
                    'code'    => 'gemini_no_key',
                    'message' => 'ยังไม่ได้ตั้งค่า Gemini API Key (กรุณาเพิ่มใน Admin Console)',
                ];
            }
            if ($cfg['gemini_quota_exhausted_at'] > 0 && (time() - $cfg['gemini_quota_exhausted_at']) <= 300) {
                $this->CI->system_log->record('WARN', 'Ai_lib::check_provider_status', 'Gemini อยู่ในช่วงคูลดาวน์หมดโควตา', [
                    'provider' => 'gemini',
                    'code'     => 'gemini_quota_exceeded',
                ], 'ai');
                return [
                    'ok'      => false,
                    'code'    => 'gemini_quota_exceeded',
                    'message' => 'Gemini หมดโควตา (Token/RPM เต็ม) — อาจสลับใช้ Offline Story Engine ชั่วคราว',
                ];
            }
            return [
                'ok'      => true,
                'code'    => 'ok',
                'message' => 'Gemini AI พร้อมใช้งาน',
            ];
        }

        return [
            'ok'      => true,
            'code'    => 'ok',
            'message' => 'โหมด Offline Story Engine พร้อมใช้งาน (ไม่ใช้ Token)',
        ];
    }

    /**
     * เรียก AI ให้ตอบกลับเป็น JSON Object ที่ Parse แล้ว
     * @param array $override ['provider' => 'gemini'|'ollama'|'offline', 'model' => '...']
     */
    public function generate_json($system_prompt, $user_prompt, $max_tokens = 650, $override = [])
    {
        $cfg = $this->get_settings();
        $provider = !empty($override['provider']) && in_array($override['provider'], ['gemini', 'ollama', 'opencode', 'offline'], true)
            ? $override['provider']
            : $cfg['provider'];

        $start = microtime(true);

        if ($provider === 'offline') {
            return [
                'ok'         => false,
                'data'       => null,
                'provider'   => 'offline',
                'model'      => 'offline',
                'error_code' => 'offline_mode',
                'error'      => 'โหมด Offline Fallback',
                'latency_ms' => 0,
            ];
        }

        if ($provider === 'ollama') {
            $model = !empty($override['model']) ? trim((string)$override['model']) : $cfg['ollama_model'];
            $ollama_url = !empty($override['ollama_url']) ? rtrim((string)$override['ollama_url'], '/') : $cfg['ollama_url'];
            if ($this->_is_vercel_calling_localhost($ollama_url)) {
                return [
                    'ok'         => false,
                    'data'       => null,
                    'provider'   => 'ollama',
                    'model'      => $model,
                    'error_code' => 'ollama_unreachable',
                    'error'      => 'เว็บบน Vercel เรียก localhost ไม่ได้ — กรุณารัน start-ollama-tunnel.bat แล้วนำลิงก์ https://...trycloudflare.com มาวางในช่อง Ollama Base URL',
                    'latency_ms' => 0,
                ];
            }
            $res = $this->_call_ollama($ollama_url, $model, $system_prompt, $user_prompt);
            $res['model'] = $model;
            $res['latency_ms'] = (int)round((microtime(true) - $start) * 1000);
            if ($res['ok']) {
                $this->CI->system_log->record('INFO', 'Ai_lib::ollama', 'Ollama ตอบกลับสำเร็จ (' . $model . ')', [
                    'provider' => 'ollama', 'model' => $model, 'url' => $ollama_url, 'latency_ms' => $res['latency_ms'],
                ], 'ai');
            } else {
                $this->CI->system_log->record('ERROR', 'Ai_lib::ollama', 'Ollama ล้มเหลว: ' . $res['error'], [
                    'provider' => 'ollama', 'model' => $model, 'url' => $ollama_url, 'code' => $res['error_code'], 'latency_ms' => $res['latency_ms'],
                ], 'ai');
            }
            return $res;
        }

        if ($provider === 'opencode') {
            $model = !empty($override['model']) ? trim((string)$override['model']) : $cfg['opencode_model'];
            $oc_url = !empty($override['opencode_url']) ? rtrim((string)$override['opencode_url'], '/') : $cfg['opencode_url'];
            if ($this->_is_vercel_calling_localhost($oc_url)) {
                $this->CI->system_log->record('ERROR', 'Ai_lib::opencode', 'เว็บบน Vercel เรียก 127.0.0.1 ไม่ได้', [
                    'provider' => 'opencode', 'model' => $model, 'url' => $oc_url, 'code' => 'opencode_unreachable',
                ], 'ai');
                return [
                    'ok'         => false,
                    'data'       => null,
                    'provider'   => 'opencode',
                    'model'      => $model,
                    'error_code' => 'opencode_unreachable',
                    'error'      => 'เว็บบน Vercel เรียก 127.0.0.1 ไม่ได้ — กรุณาใช้ลิงก์ Cloudflare Tunnel ในช่อง OpenCode URL',
                    'latency_ms' => 0,
                ];
            }
            $saved = $this->CI->firebase_lib->get_by_key('settings', 'ai');
            $pass  = !empty($override['opencode_password']) ? (string)$override['opencode_password'] : ((is_array($saved) && !empty($saved['opencode_password'])) ? (string)$saved['opencode_password'] : (getenv('OPENCODE_PASSWORD') ?: ''));
            $res   = $this->_call_opencode($oc_url, $pass, $model, $system_prompt, $user_prompt);
            $res['model'] = $model;
            $res['latency_ms'] = (int)round((microtime(true) - $start) * 1000);
            if ($res['ok']) {
                $this->CI->system_log->record('INFO', 'Ai_lib::opencode', 'OpenCode ตอบกลับสำเร็จ (' . $model . ')', [
                    'provider' => 'opencode', 'model' => $model, 'url' => $oc_url, 'latency_ms' => $res['latency_ms'],
                ], 'ai');
            } else {
                $this->CI->system_log->record('ERROR', 'Ai_lib::opencode', 'OpenCode ล้มเหลว: ' . $res['error'], [
                    'provider' => 'opencode', 'model' => $model, 'url' => $oc_url, 'code' => $res['error_code'], 'latency_ms' => $res['latency_ms'],
                ], 'ai');
            }
            return $res;
        }

        // Default: Gemini REST API with Multi-Key failover
        $model = !empty($override['model']) ? trim((string)$override['model']) : $cfg['gemini_model'];
        $keys  = $this->_get_gemini_keys();
        if (!empty($override['api_key'])) {
            $extra = array_values(array_unique(array_filter(array_map('trim', explode(',', (string)$override['api_key'])))));
            $keys  = array_values(array_unique(array_merge($extra, $keys)));
        }
        if (empty($keys)) {
            return [
                'ok'         => false,
                'data'       => null,
                'provider'   => 'gemini',
                'model'      => $model,
                'error_code' => 'gemini_no_key',
                'error'      => 'ยังไม่ได้ตั้งค่า GEMINI_API_KEY (กรุณาใส่ใน Admin หรือ Vercel Env)',
                'latency_ms' => (int)round((microtime(true) - $start) * 1000),
            ];
        }

        $last_err  = 'Unknown Gemini error';
        $last_code = 'gemini_error';
        foreach ($keys as $api_key) {
            $res = $this->_call_gemini($api_key, $model, $system_prompt, $user_prompt, $max_tokens);
            if ($res['ok']) {
                if ($cfg['gemini_quota_exhausted_at'] > 0) {
                    $this->CI->firebase_lib->update('settings', 'ai', ['gemini_quota_exhausted_at' => 0]);
                }
                $res['model'] = $model;
                $res['latency_ms'] = (int)round((microtime(true) - $start) * 1000);
                return $res;
            }
            $last_err  = $res['error'];
            $last_code = isset($res['error_code']) ? $res['error_code'] : 'gemini_error';
            if ($last_code !== 'gemini_quota_exceeded' && strpos($last_err, 'HTTP 403') === false) {
                break;
            }
        }

        if ($last_code === 'gemini_quota_exceeded') {
            $this->CI->firebase_lib->update('settings', 'ai', ['gemini_quota_exhausted_at' => time()]);
        }

        $this->CI->system_log->record('ERROR', 'Ai_lib::gemini', $last_err, ['provider' => 'gemini', 'model' => $model, 'code' => $last_code], 'ai');

        return [
            'ok'         => false,
            'data'       => null,
            'provider'   => 'gemini',
            'model'      => $model,
            'error_code' => $last_code,
            'error'      => $last_err,
            'latency_ms' => (int)round((microtime(true) - $start) * 1000),
        ];
    }

    /**
     * ทดสอบการเชื่อมต่อ AI จากหน้า Admin
     */
    public function test_connection($override = [])
    {
        return $this->generate_json(
            'You are a concise healthcheck assistant. Always respond with valid JSON.',
            'Return JSON: {"status":"ok","reply":"พร้อมดำเนินเรื่อง D&D แล้ว!"}',
            100,
            $override
        );
    }

    private function _call_gemini($api_key, $model, $system_prompt, $user_prompt, $max_tokens)
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model) . ':generateContent?key=' . urlencode($api_key);
        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $system_prompt]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $user_prompt]]],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature'      => 0.85,
                'maxOutputTokens'  => (int)$max_tokens,
            ],
        ];

        $resp = $this->_http_post_json($url, $payload, 15);
        if (!$resp['ok']) {
            $code = (strpos($resp['error'], 'HTTP 429') !== false || stripos($resp['error'], 'quota') !== false)
                ? 'gemini_quota_exceeded'
                : 'gemini_error';
            return ['ok' => false, 'data' => null, 'provider' => 'gemini', 'error_code' => $code, 'error' => $resp['error']];
        }

        $body = $resp['json'];
        $text = isset($body['candidates'][0]['content']['parts'][0]['text'])
            ? $body['candidates'][0]['content']['parts'][0]['text']
            : '';

        $decoded = $this->_extract_json($text);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'provider' => 'gemini', 'error_code' => 'gemini_bad_json', 'error' => 'Gemini ตอบกลับไม่ใช่ JSON ที่ถูกต้อง'];
        }

        return ['ok' => true, 'data' => $decoded, 'provider' => 'gemini', 'error_code' => null, 'error' => null];
    }

    private function _call_ollama($base_url, $model, $system_prompt, $user_prompt)
    {
        $url = rtrim($base_url, '/') . '/api/chat';
        $payload = [
            'model'  => $model,
            'format' => 'json',
            'stream' => false,
            'think'  => false,
            'messages' => [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user', 'content' => $user_prompt],
            ],
        ];

        $resp = $this->_http_post_json($url, $payload, 20);
        if (!$resp['ok']) {
            return ['ok' => false, 'data' => null, 'provider' => 'ollama', 'error_code' => 'ollama_unreachable', 'error' => $resp['error']];
        }

        $body = $resp['json'];
        $text = isset($body['message']['content']) ? $body['message']['content'] : '';
        $decoded = $this->_extract_json($text);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'provider' => 'ollama', 'error_code' => 'ollama_bad_json', 'error' => 'Ollama ตอบกลับไม่ใช่ JSON ที่ถูกต้อง'];
        }

        return ['ok' => true, 'data' => $decoded, 'provider' => 'ollama', 'error_code' => null, 'error' => null];
    }

    private function _call_opencode($base_url, $password, $model, $system_prompt, $user_prompt)
    {
        $base_url = rtrim($base_url, '/');
        $auth_pwd = ($password !== '') ? ('opencode:' . $password) : null;

        // แยก providerID/modelID เช่น "opencode/deepseek-v4.1-flash-free"
        $parts = explode('/', (string)$model, 2);
        $provider_id = (count($parts) === 2) ? $parts[0] : 'opencode';
        $model_id    = (count($parts) === 2) ? $parts[1] : $model;
        $prompt      = $system_prompt . "\n\n" . $user_prompt;

        // 1. ลอง OpenCode v2.x (/api/session -> /api/session/{id}/prompt -> poll /api/session/{id}/message)
        $sess = $this->_http_post_json($base_url . '/api/session', ['title' => 'dnd-round'], 10, $auth_pwd);
        $sid  = isset($sess['json']['data']['id']) ? $sess['json']['data']['id'] : (isset($sess['json']['id']) ? $sess['json']['id'] : '');

        if ($sess['ok'] && $sid !== '') {
            $prompt_payload = [
                'text'  => $prompt,
                'model' => [
                    'providerID' => $provider_id,
                    'modelID'    => $model_id,
                ],
            ];
            $p_resp = $this->_http_post_json($base_url . '/api/session/' . urlencode($sid) . '/prompt', $prompt_payload, 15, $auth_pwd);
            if (!$p_resp['ok']) {
                $err = (string)$p_resp['error'];
                $is_quota = (strpos($err, 'HTTP 429') !== false || stripos($err, 'quota') !== false || stripos($err, 'rate limit') !== false || stripos($err, 'insufficient') !== false);
                return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => $is_quota ? 'quota_exceeded' : 'opencode_unreachable', 'error' => $err];
            }

            // Poll /api/session/{id}/message จนกว่า assistant จะตอบเสร็จ (สูงสุด ~18 วินาที)
            $text = '';
            $idle_seen = false;
            $last_err = '';
            for ($i = 0; $i < 45; $i++) {
                usleep(400000);
                $m_resp = $this->_http_get_json($base_url . '/api/session/' . urlencode($sid) . '/message', 6, $auth_pwd);
                if (!$m_resp['ok'] || !isset($m_resp['json']['data']) || !is_array($m_resp['json']['data'])) {
                    continue;
                }
                foreach ($m_resp['json']['data'] as $item) {
                    if (!is_array($item)) continue;
                    $type = isset($item['type']) ? $item['type'] : '';
                    if ($type === 'idle') {
                        $idle_seen = true;
                        if (isset($item['outcome']) && $item['outcome'] === 'failed' && !empty($item['error'])) {
                            $last_err = is_string($item['error']) ? $item['error'] : json_encode($item['error']);
                        }
                    } elseif ($type === 'assistant') {
                        if (!empty($item['error'])) {
                            $last_err = is_string($item['error']) ? $item['error'] : json_encode($item['error']);
                        }
                        if (isset($item['content']) && is_array($item['content'])) {
                            $buf = '';
                            foreach ($item['content'] as $c) {
                                if (is_array($c) && isset($c['type']) && $c['type'] === 'text' && isset($c['text'])) {
                                    $buf .= $c['text'] . "\n";
                                }
                            }
                            if (trim($buf) !== '') {
                                $text = $buf;
                            }
                        }
                        if ($text !== '' && (!empty($item['time']['completed']) || !empty($item['finish']) || $idle_seen)) {
                            break 2;
                        }
                    }
                }
                if ($idle_seen && ($text !== '' || $last_err !== '')) {
                    break;
                }
            }

            if ($last_err !== '' && $text === '') {
                $is_quota = (stripos($last_err, '429') !== false || stripos($last_err, 'quota') !== false || stripos($last_err, 'rate limit') !== false || stripos($last_err, 'insufficient') !== false);
                return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => $is_quota ? 'quota_exceeded' : 'opencode_error', 'error' => $last_err];
            }

            $decoded = $this->_extract_json($text);
            if (!is_array($decoded)) {
                return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => 'opencode_bad_json', 'error' => 'OpenCode ตอบกลับไม่ใช่ JSON ที่ถูกต้อง (หรือหมดเวลาตอบกลับ)'];
            }
            return ['ok' => true, 'data' => $decoded, 'provider' => 'opencode', 'error_code' => null, 'error' => null];
        }

        // 2. Fallback: OpenCode v1.x (/session) เฉพาะกรณี /api/session คืน 404
        if (strpos((string)$sess['error'], 'HTTP 404') === false) {
            return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => 'opencode_unreachable', 'error' => $sess['error'] ?: 'ไม่สามารถสร้าง OpenCode session ได้'];
        }

        $sess_v1 = $this->_http_post_json($base_url . '/session', ['title' => 'dnd-round'], 10, $auth_pwd);
        if (!$sess_v1['ok'] || empty($sess_v1['json']['id'])) {
            return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => 'opencode_unreachable', 'error' => $sess_v1['error'] ?: 'ไม่สามารถสร้าง OpenCode session ได้'];
        }

        $session_id = $sess_v1['json']['id'];
        $msg_payload = [
            'text'  => $prompt,
            'model' => [
                'providerID' => $provider_id,
                'modelID'    => $model_id,
            ],
        ];

        $resp = $this->_http_post_json($base_url . '/session/' . urlencode($session_id) . '/message', $msg_payload, 25, $auth_pwd);
        if (!$resp['ok']) {
            $err = (string)$resp['error'];
            $is_quota = (strpos($err, 'HTTP 429') !== false || stripos($err, 'quota') !== false || stripos($err, 'rate limit') !== false || stripos($err, 'insufficient') !== false);
            return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => $is_quota ? 'quota_exceeded' : 'opencode_unreachable', 'error' => $err];
        }

        $body = $resp['json'];
        $text = '';
        if (isset($body['parts']) && is_array($body['parts'])) {
            foreach ($body['parts'] as $part) {
                if (isset($part['text'])) {
                    $text .= $part['text'] . "\n";
                }
            }
        } elseif (isset($body['content'])) {
            $text = is_string($body['content']) ? $body['content'] : json_encode($body['content']);
        } elseif (isset($body['text'])) {
            $text = (string)$body['text'];
        }

        $decoded = $this->_extract_json($text);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'provider' => 'opencode', 'error_code' => 'opencode_bad_json', 'error' => 'OpenCode ตอบกลับไม่ใช่ JSON ที่ถูกต้อง'];
        }

        return ['ok' => true, 'data' => $decoded, 'provider' => 'opencode', 'error_code' => null, 'error' => null];
    }

    private function _http_get_json($url, $timeout = 8, $basic_auth = null)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        if ($basic_auth) {
            curl_setopt($ch, CURLOPT_USERPWD, $basic_auth);
        }

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($err) {
            return ['ok' => false, 'json' => null, 'error' => 'เชื่อมต่อไม่สำเร็จ: ' . $err];
        }

        $json = json_decode((string)$raw, true);
        if ($code >= 400) {
            $msg = isset($json['error']['message']) ? $json['error']['message'] : ('HTTP ' . $code);
            return ['ok' => false, 'json' => $json, 'error' => 'HTTP ' . $code . ': ' . $msg];
        }
        if (!is_array($json)) {
            return ['ok' => false, 'json' => null, 'error' => 'ปลายทางไม่ได้ตอบกลับเป็น JSON'];
        }

        return ['ok' => true, 'json' => $json, 'error' => null];
    }

    private function _http_post_json($url, $payload, $timeout = 15, $basic_auth = null)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        if ($basic_auth) {
            curl_setopt($ch, CURLOPT_USERPWD, $basic_auth);
        }

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);

        if ($err) {
            return ['ok' => false, 'json' => null, 'error' => 'เชื่อมต่อไม่สำเร็จ: ' . $err];
        }

        $json = json_decode((string)$raw, true);
        if ($code >= 400) {
            $msg = isset($json['error']['message']) ? $json['error']['message'] : ('HTTP ' . $code);
            return ['ok' => false, 'json' => $json, 'error' => 'HTTP ' . $code . ': ' . $msg];
        }

        return ['ok' => true, 'json' => $json, 'error' => null];
    }

    private function _extract_json($text)
    {
        $text = trim((string)$text);
        if ($text === '') return null;
        $decoded = json_decode($text, true);
        if (is_array($decoded)) return $decoded;

        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) return $decoded;
        }
        return null;
    }
}
