<?php
/**
 * SMS gateway configuration for password reset OTP delivery and Share Price Drop alerts.
 * Supported provider: Twilio / WhatsApp / Simulation
 */

function env_value($key, $default = '') {
    $value = getenv($key);
    if ($value === false || $value === null || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    return $value === null ? $default : $value;
}

function normalize_phone_for_gateway($phone) {
    $digits = preg_replace('/\D+/', '', trim((string) $phone));
    if ($digits === '') {
        return '';
    }

    if (strpos($phone, '+') === 0) {
        return '+' . $digits;
    }

    return '+' . $digits;
}

function get_sms_gateway_config() {
    $gateway = env_value('SMS_GATEWAY', 'twilio');

    return [
        'gateway' => strtolower((string) $gateway),
        'twilio_sid' => env_value('TWILIO_SID', ''),
        'twilio_auth_token' => env_value('TWILIO_AUTH_TOKEN', ''),
        'twilio_sms_from' => env_value('TWILIO_FROM', env_value('TWILIO_SMS_FROM', '')),
        'twilio_whatsapp_from' => env_value('TWILIO_WHATSAPP_FROM', env_value('TWILIO_FROM', '')),
    ];
}

/**
 * Send raw HTTP request to Twilio API
 */
function send_twilio_api_message($sid, $token, $to, $from, $message) {
    if (empty($sid) || empty($token) || empty($to) || empty($from)) {
        return false;
    }

    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_USERPWD => $sid . ':' . $token,
        CURLOPT_POSTFIELDS => http_build_query([
            'To' => $to,
            'From' => $from,
            'Body' => $message,
        ]),
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300 || !empty($error)) {
        return false;
    }

    $decoded = json_decode($response, true);
    return !empty($decoded['sid']);
}

/**
 * Dispatch SMS via configured gateway (Twilio, WhatsApp, or Simulated delivery)
 */
function send_sms_message($phone, $message) {
    $phone = preg_replace('/\s+/', '', trim($phone));
    if (empty($phone)) {
        return false;
    }

    $config = get_sms_gateway_config();
    $gateway = $config['gateway'];
    $allowed = ['twilio', 'sms', 'whatsapp', 'both'];
    if (!in_array($gateway, $allowed, true)) {
        return false;
    }

    $sid = $config['twilio_sid'];
    $token = $config['twilio_auth_token'];
    
    // If no Twilio credentials present, return false so caller knows it's using local simulation
    if (empty($sid) || empty($token)) {
        return false;
    }

    $normalizedPhone = normalize_phone_for_gateway($phone);
    if ($normalizedPhone === '') {
        return false;
    }

    $sent = false;

    if (in_array($gateway, ['twilio', 'sms'], true)) {
        $from = $config['twilio_sms_from'];
        if (!empty($from)) {
            $sent = $sent || send_twilio_api_message($sid, $token, $normalizedPhone, $from, $message);
        }
    }

    if (in_array($gateway, ['whatsapp', 'both'], true)) {
        $from = $config['twilio_whatsapp_from'];
        if (!empty($from)) {
            $sent = $sent || send_twilio_api_message($sid, $token, 'whatsapp:' . $normalizedPhone, $from, $message);
        }
    }

    return $sent;
}
