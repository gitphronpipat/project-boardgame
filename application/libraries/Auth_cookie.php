<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth_cookie — Stateless HMAC-SHA256 Signed Auth Cookie
 * แก้ปัญหา Session หลุดเวลา Refresh บน Vercel Serverless (ที่ไฟล์ /tmp ไม่แชร์ข้าม Lambda)
 * โหลดอัตโนมัติใน autoload.php เพื่อกู้คืน Session ก่อน Controller __construct() ทำงาน
 */
class Auth_cookie
{
    private $CI;
    private $cookie_name = 'bg_auth_token';

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->restore_if_needed();
    }

    private function _secret()
    {
        $env_secret = getenv('SESSION_SECRET');
        if (!empty($env_secret)) {
            return (string)$env_secret;
        }
        $this->CI->config->load('firebase');
        $fb_url = (string)$this->CI->config->item('firebase_database_url');
        return hash('sha256', 'boardgamev2_auth_salt_' . $fb_url);
    }

    private function _b64url_encode($str)
    {
        return rtrim(strtr(base64_encode($str), '+/', '-_'), '=');
    }

    private function _b64url_decode($str)
    {
        $pad = strlen($str) % 4;
        if ($pad) {
            $str .= str_repeat('=', 4 - $pad);
        }
        return base64_decode(strtr($str, '-_', '+/'));
    }

    public function restore_if_needed()
    {
        if ($this->CI->session->userdata('logged_in')) {
            return true;
        }
        if (empty($_COOKIE[$this->cookie_name])) {
            return false;
        }

        $parts = explode('.', (string)$_COOKIE[$this->cookie_name], 2);
        if (count($parts) !== 2) {
            return false;
        }

        list($payload_b64, $sig_b64) = $parts;
        $expected_sig = $this->_b64url_encode(hash_hmac('sha256', $payload_b64, $this->_secret(), true));
        if (!hash_equals($expected_sig, $sig_b64)) {
            return false;
        }

        $payload = json_decode($this->_b64url_decode($payload_b64), true);
        if (!is_array($payload) || empty($payload['username']) || empty($payload['exp']) || (int)$payload['exp'] < time()) {
            return false;
        }

        $this->CI->session->set_userdata([
            'id'        => isset($payload['id']) ? $payload['id'] : '',
            'username'  => (string)$payload['username'],
            'role'      => isset($payload['role']) ? (string)$payload['role'] : 'player',
            'logged_in' => true,
        ]);
        return true;
    }

    public function issue($user_data, $ttl = 604800)
    {
        $payload = [
            'id'       => isset($user_data['id']) ? (string)$user_data['id'] : '',
            'username' => isset($user_data['username']) ? (string)$user_data['username'] : '',
            'role'     => isset($user_data['role']) ? (string)$user_data['role'] : 'player',
            'exp'      => time() + (int)$ttl,
        ];

        $payload_b64 = $this->_b64url_encode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $sig_b64     = $this->_b64url_encode(hash_hmac('sha256', $payload_b64, $this->_secret(), true));
        $token       = $payload_b64 . '.' . $sig_b64;

        $is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        if (PHP_VERSION_ID >= 70300) {
            setcookie($this->cookie_name, $token, [
                'expires'  => time() + (int)$ttl,
                'path'     => '/',
                'secure'   => $is_secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie($this->cookie_name, $token, time() + (int)$ttl, '/; samesite=Lax', '', $is_secure, true);
        }
        $_COOKIE[$this->cookie_name] = $token;
    }

    public function clear()
    {
        $is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        if (PHP_VERSION_ID >= 70300) {
            setcookie($this->cookie_name, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => $is_secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie($this->cookie_name, '', time() - 3600, '/', '', $is_secure, true);
        }
        unset($_COOKIE[$this->cookie_name]);
    }
}
