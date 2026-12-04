<?php
// Punti di ingresso del bot Kindware: webhook di Telegram e installazione.
//   POST /apps/kindwarelab/bot/?r=webhook&s=SEGRETO     (lo chiama Telegram)
//   GET  /apps/kindwarelab/bot/?r=setup&key=API_KEY     (una volta, dopo aver messo il token in private/kindware-bot.php)
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
$r = $_GET['r'] ?? '';

if (!kw_bot_attivo()) { http_response_code(503); echo json_encode(['ok' => false, 'errore' => 'bot non ancora creato (manca private/kindware-bot.php)']); exit; }

if ($r === 'webhook') {
    if (!hash_equals(kw_bot_segreto(), (string) ($_GET['s'] ?? ''))) { http_response_code(403); exit; }
    $up = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($up)) { try { kw_bot_gestisci($up); } catch (Throwable $e) { error_log('kindware-bot: ' . $e->getMessage()); } }
    echo '{"ok":true}';
    exit;
}
if ($r === 'setup') {
    $key = (string) (kw_bot_cfg()['api_key'] ?? '');
    if (strlen($key) < 16 || !hash_equals($key, (string) ($_GET['key'] ?? ''))) { http_response_code(403); exit; }
    $url = 'https://kindwarelab.it/bot/?r=webhook&s=' . kw_bot_segreto();
    echo json_encode([
        'webhook' => kw_bot_api('setWebhook', ['url' => $url, 'allowed_updates' => ['message']]),
        'comandi' => kw_bot_api('setMyCommands', ['commands' => [['command' => 'stato', 'description' => 'Cosa ho collegato'], ['command' => 'stop', 'description' => 'Scollega tutto']]]),
        'nome' => kw_bot_api('setMyName', ['name' => 'Kindware Lab']),
    ]);
    exit;
}
http_response_code(404);
echo '{"ok":false}';
