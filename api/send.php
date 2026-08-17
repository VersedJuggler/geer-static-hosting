<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reply(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, ['ok' => false, 'error' => 'Method not allowed']);
}

function field(string $key, int $maxLength): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength) : substr($value, 0, $maxLength);
}

$lead = [
    'name' => field('name', 100),
    'company' => field('company', 160),
    'phone' => field('phone', 80),
    'email' => field('email', 160),
    'product' => field('product', 300),
    'message' => field('message', 1500),
    'website' => field('website', 100),
];

if ($lead['website'] !== '') {
    reply(200, ['ok' => true]);
}
if ($lead['name'] === '' || $lead['phone'] === '' || $lead['product'] === '') {
    reply(422, ['ok' => false, 'error' => 'Required fields are missing']);
}
if ($lead['email'] !== '' && filter_var($lead['email'], FILTER_VALIDATE_EMAIL) === false) {
    reply(422, ['ok' => false, 'error' => 'Invalid email']);
}

$config = require __DIR__ . '/config.php';
$botToken = trim((string)($config['bot_token'] ?? ''));
$chatId = trim((string)($config['chat_id'] ?? ''));
if ($botToken === '') $botToken = trim((string)(getenv('TELEGRAM_BOT_TOKEN') ?: ''));
if ($chatId === '') $chatId = trim((string)(getenv('TELEGRAM_CHAT_ID') ?: ''));
if ($botToken === '' || $chatId === '') {
    error_log('GEER form: Telegram credentials are not configured');
    reply(503, ['ok' => false, 'error' => 'Feedback service is not configured']);
}
if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/', $botToken)) {
    error_log('GEER form: Telegram bot token format is invalid');
    reply(503, ['ok' => false, 'error' => 'Feedback service is not configured']);
}

$referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
$text = implode("\n", [
    '🔵 Новая заявка с сайта GEER',
    '',
    'Имя: ' . $lead['name'],
    'Компания: ' . ($lead['company'] ?: '—'),
    'Телефон: ' . $lead['phone'],
    'Email: ' . ($lead['email'] ?: '—'),
    'Продукт: ' . $lead['product'],
    'Задача: ' . ($lead['message'] ?: '—'),
    '',
    'Страница: ' . ($referer ?: 'не указана'),
]);

$payload = json_encode(['chat_id' => $chatId, 'text' => $text], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$url = 'https://api.telegram.org/bot' . $botToken . '/sendMessage';

if (function_exists('curl_init')) {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
} else {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 15,
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($url, false, $context);
    $status = 0;
    foreach (($http_response_header ?? []) as $line) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $match)) $status = (int)$match[1];
    }
}

if ($status < 200 || $status >= 300) {
    error_log('GEER form: Telegram request failed with status ' . $status . '; response: ' . substr((string)$body, 0, 500));
    reply(502, ['ok' => false, 'error' => 'Unable to deliver request']);
}

reply(200, ['ok' => true]);
