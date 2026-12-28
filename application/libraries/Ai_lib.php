<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ai_lib — Shared AI Engine for Board Games
 * รองรับการสลับ Provider จาก Admin Console (Firebase settings/ai) หรือ Environment Variables:
 * - 'gemini'  : Google Gemini REST API (แนะนำสำหรับ Vercel / ออนไลน์ 24 ชม.)
 * - 'ollama'  : Local Ollama API (สำหรับรันฟรีบนเครื่อง Localhost / Tunnel)
 * - 'offline' : ใช้ระบบจำลองเหตุการณ์ใน PHP (ไม่ใช้ Token / ไม่ต้องต่อเน็ต)
 */
class Ai_lib
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->library('firebase_lib');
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

        $provider = isset($saved['provider']) && in_array($saved['provider'], ['gemini', 'ollama', 'offline'], true)
            ? $saved['provider']
            : (in_array($env_provider, ['gemini', 'ollama', 'offline'], true) ? $env_provider : 'gemini');

        $gemini_model = !empty($saved['gemini_model']) ? trim((string)$saved['gemini_model']) : 'gemini-3.5-flash-lite';
        $ollama_url   = !empty($saved['ollama_url']) ? rtrim((string)$saved['ollama_url'], '/') : ($env_ollama ? rtrim($env_ollama, '/') : 'http://localhost:11434');
        $ollama_model = !empty($saved['ollama_model']) ? trim((string)$saved['ollama_model']) : ($env_omod ?: 'llama3.2');
        $saved_key    = !empty($saved['gemini_api_key']) ? trim((string)$saved['gemini_api_key']) : '';

        return [
            'provider'      => $provider,
            'gemini_model'  => $gemini_model,
            'ollama_url'    => $ollama_url,
            'ollama_model'  => $ollama_model,
            'has_env_key'   => !empty($env_key),
            'has_saved_key' => !empty($saved_key),
            'updated_at'    => isset($saved['updated_at']) ? (int)$saved['updated_at'] : 0,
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

    /**
     * เรียก AI ให้ตอบกลับเป็น JSON Object ที่ Parse แล้ว
     * @return array ['ok' => bool, 'data' => array|null, 'provider' => string, 'error' => string|null, 'latency_ms' => int]
     */
    public function generate_json($system_prompt, $user_prompt, $max_tokens = 650)
    {
        $cfg = $this->get_settings();
        $provider = $cfg['provider'];
        $start = microtime(true);

        if ($provider === 'offline') {
            return [
                'ok'         => false,
                'data'       => null,
                'provider'   => 'offline',
                'error'      => 'โหมด Offline Fallback',
                'latency_ms' => 0,
            ];
        }

        if ($provider === 'ollama') {
            $res = $this->_call_ollama($cfg['ollama_url'], $cfg['ollama_model'], $system_prompt, $user_prompt);
            $res['latency_ms'] = (int)round((microtime(true) - $start) * 1000);
            return $res;
        }

        // Default: Gemini REST API with Multi-Key failover
        $keys = $this->_get_gemini_keys();
        if (empty($keys)) {
            return [
                'ok'         => false,
                'data'       => null,
                'provider'   => 'gemini',
                'error'      => 'ยังไม่ได้ตั้งค่า GEMINI_API_KEY (กรุณาใส่ใน Admin หรือ Vercel Env)',
                'latency_ms' => (int)round((microtime(true) - $start) * 1000),
            ];
        }

        $last_err = 'Unknown Gemini error';
        foreach ($keys as $api_key) {
            $res = $this->_call_gemini($api_key, $cfg['gemini_model'], $system_prompt, $user_prompt, $max_tokens);
            if ($res['ok']) {
                $res['latency_ms'] = (int)round((microtime(true) - $start) * 1000);
                return $res;
            }
            $last_err = $res['error'];
            // ลอง Key ถัดไปเฉพาะกรณีโควต้า/rate limit (429/403)
            if (strpos($last_err, 'HTTP 429') === false && strpos($last_err, 'HTTP 403') === false) {
                break;
            }
        }

        return [
            'ok'         => false,
            'data'       => null,
            'provider'   => 'gemini',
            'error'      => $last_err,
            'latency_ms' => (int)round((microtime(true) - $start) * 1000),
        ];
    }

    /**
     * ทดสอบการเชื่อมต่อ AI จากหน้า Admin
     */
    public function test_connection()
    {
        return $this->generate_json(
            'You are a concise healthcheck assistant. Always respond with valid JSON.',
            'Return JSON: {"status":"ok","reply":"พร้อมดำเนินเรื่อง D&D แล้ว!"}',
            100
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
            return ['ok' => false, 'data' => null, 'provider' => 'gemini', 'error' => $resp['error']];
        }

        $body = $resp['json'];
        $text = isset($body['candidates'][0]['content']['parts'][0]['text'])
            ? $body['candidates'][0]['content']['parts'][0]['text']
            : '';

        $decoded = $this->_extract_json($text);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'provider' => 'gemini', 'error' => 'Gemini ตอบกลับไม่ใช่ JSON ที่ถูกต้อง'];
        }

        return ['ok' => true, 'data' => $decoded, 'provider' => 'gemini', 'error' => null];
    }

    private function _call_ollama($base_url, $model, $system_prompt, $user_prompt)
    {
        $url = rtrim($base_url, '/') . '/api/chat';
        $payload = [
            'model'  => $model,
            'format' => 'json',
            'stream' => false,
            'messages' => [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user', 'content' => $user_prompt],
            ],
        ];

        $resp = $this->_http_post_json($url, $payload, 20);
        if (!$resp['ok']) {
            return ['ok' => false, 'data' => null, 'provider' => 'ollama', 'error' => $resp['error']];
        }

        $body = $resp['json'];
        $text = isset($body['message']['content']) ? $body['message']['content'] : '';
        $decoded = $this->_extract_json($text);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'provider' => 'ollama', 'error' => 'Ollama ตอบกลับไม่ใช่ JSON ที่ถูกต้อง'];
        }

        return ['ok' => true, 'data' => $decoded, 'provider' => 'ollama', 'error' => null];
    }

    private function _http_post_json($url, $payload, $timeout = 15)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $raw = curl_exec($ch);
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

        // ตัด markdown code fence ออกกรณีโมเดลใส่ ```json ... ```
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) return $decoded;
        }
        return null;
    }
}
