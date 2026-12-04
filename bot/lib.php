<?php
// Bot Telegram unico «Kindware» per tutti gli avvisi delle app (scadenze, offerte, bandi, prezzi).
// Token e nome del bot in private/kindware-bot.php:  return ['token' => '123:ABC', 'username' => 'KindwareBot', 'api_key' => 'chiave-lunga-per-setup'];
// Le app (stesso server) fanno  require __DIR__.'/../kindwarelab/bot/lib.php'  e usano:
//   kw_bot_codice('scadenze-italia', $idUtente)  → ['link' => 'https://t.me/<bot>?start=CODICE', 'codice' => ...]   (valido 30 minuti)
//   kw_bot_invia('scadenze-italia', $idUtente, 'Testo dell\'avviso')                         → numero di chat raggiunte
//   kw_bot_collegato('scadenze-italia', $idUtente)                                           → bool
// Dati: tabelle kw_bot_* nel DB comune (stesse credenziali di private/db.php, sezione 'scadenze').

function kw_private(string $file): ?string {
    for ($dir = __DIR__, $i = 0; $i < 8; $i++, $dir = dirname($dir)) {
        if (is_file($dir . '/private/' . $file)) return $dir . '/private/' . $file;
    }
    return null;
}

function kw_bot_cfg(): array {
    static $c;
    if ($c === null) {
        $f = kw_private('kindware-bot.php');
        $c = $f ? (array) require $f : [];
    }
    return $c;
}

function kw_bot_attivo(): bool {
    return !empty(kw_bot_cfg()['token']);
}

function kw_bot_db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $all = require kw_private('db.php');
    $s = $all['kindware'] ?? $all['scadenze'];
    $p = $s[(($_SERVER['HTTP_HOST'] ?? '') === 'localhost') ? 'local' : 'prod'];
    $pdo = new PDO("mysql:host={$p['host']};dbname={$p['db']};charset=utf8mb4", $p['user'], $p['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS kw_bot_codici (codice VARCHAR(24) PRIMARY KEY, app VARCHAR(40) NOT NULL, utente VARCHAR(64) NOT NULL, scade DATETIME NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS kw_bot_chat (chat_id BIGINT NOT NULL, app VARCHAR(40) NOT NULL, utente VARCHAR(64) NOT NULL, creato DATETIME NOT NULL, PRIMARY KEY (chat_id, app, utente), KEY (app, utente))");
    return $pdo;
}

function kw_bot_api(string $metodo, array $dati = []): array {
    $t = kw_bot_cfg()['token'] ?? '';
    if ($t === '') return ['ok' => false, 'description' => 'bot non configurato'];
    $ch = curl_init("https://api.telegram.org/bot{$t}/{$metodo}");
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($dati), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $r = curl_exec($ch);
    curl_close($ch);
    return is_string($r) ? (json_decode($r, true) ?: ['ok' => false]) : ['ok' => false];
}

function kw_bot_codice(string $app, string $utente): array {
    $db = kw_bot_db();
    $db->exec("DELETE FROM kw_bot_codici WHERE scade < NOW()");
    $codice = substr(bin2hex(random_bytes(8)), 0, 12);
    $db->prepare("INSERT INTO kw_bot_codici (codice, app, utente, scade) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))")->execute([$codice, $app, $utente]);
    $nome = kw_bot_cfg()['username'] ?? 'KindwareBot';
    return ['codice' => $codice, 'link' => "https://t.me/{$nome}?start={$codice}"];
}

function kw_bot_collegato(string $app, string $utente): bool {
    $q = kw_bot_db()->prepare("SELECT COUNT(*) FROM kw_bot_chat WHERE app=? AND utente=?");
    $q->execute([$app, $utente]);
    return (int) $q->fetchColumn() > 0;
}

function kw_bot_invia(string $app, string $utente, string $testo): int {
    if (!kw_bot_attivo()) return 0;
    $q = kw_bot_db()->prepare("SELECT chat_id FROM kw_bot_chat WHERE app=? AND utente=?");
    $q->execute([$app, $utente]);
    $n = 0;
    foreach ($q->fetchAll() as $r) {
        $x = kw_bot_api('sendMessage', ['chat_id' => (int) $r['chat_id'], 'text' => $testo, 'disable_web_page_preview' => true]);
        if (!empty($x['ok'])) $n++;
        elseif (in_array((int) ($x['error_code'] ?? 0), [403, 400], true)) { // ha bloccato il bot: lo togliamo
            kw_bot_db()->prepare("DELETE FROM kw_bot_chat WHERE chat_id=?")->execute([(int) $r['chat_id']]);
        }
    }
    return $n;
}

/** Segreto per il webhook, ricavato dal token (nessun altro file da gestire). */
function kw_bot_segreto(): string {
    return substr(hash_hmac('sha256', 'kindware-webhook', kw_bot_cfg()['token'] ?? ''), 0, 32);
}

/** Messaggi che arrivano dal bot. */
function kw_bot_gestisci(array $up): void {
    $m = $up['message'] ?? null;
    if (!$m || empty($m['chat']['id'])) return;
    $chat = (int) $m['chat']['id'];
    $testo = trim((string) ($m['text'] ?? ''));
    $rispondi = fn(string $t) => kw_bot_api('sendMessage', ['chat_id' => $chat, 'text' => $t, 'disable_web_page_preview' => true]);

    // Scadenze Italia: il suo «Collega Telegram» crea un codice da 48 caratteri nella sua tabella (stesso DB); qui lo riconosciamo.
    if (preg_match('/^\/start(?:@\w+)?\s+([a-f0-9]{48})$/i', $testo, $mm)) {
        $db = kw_bot_db();
        try {
            $q = $db->prepare('SELECT id, user_id FROM scad_email_tokens WHERE token_hash=? AND purpose="telegram" AND used_at IS NULL AND expires_at > NOW()');
            $q->execute([hash('sha256', strtolower($mm[1]))]);
            $r = $q->fetch();
        } catch (Throwable $e) { $r = false; }
        if (!$r) { $rispondi("Questo link non vale più. Apri Scadenze Italia → Impostazioni e premi di nuovo «Collega Telegram»."); return; }
        $db->prepare('UPDATE scad_users SET telegram_chat_id=NULL WHERE telegram_chat_id=?')->execute([(string) $chat]);
        $db->prepare('UPDATE scad_users SET telegram_chat_id=?, notify_telegram=1 WHERE id=?')->execute([(string) $chat, (int) $r['user_id']]);
        $db->prepare('UPDATE scad_email_tokens SET used_at=NOW() WHERE id=?')->execute([(int) $r['id']]);
        $rispondi("✅ Fatto! Da ora i promemoria di Scadenze Italia arrivano anche qui. Per smettere scrivi /stop.");
        return;
    }
    if (preg_match('/^\/start(?:@\w+)?\s+([a-f0-9]{8,24})$/i', $testo, $mm)) {
        $db = kw_bot_db();
        $q = $db->prepare("SELECT app, utente FROM kw_bot_codici WHERE codice=? AND scade >= NOW()");
        $q->execute([strtolower($mm[1])]);
        $r = $q->fetch();
        if (!$r) { $rispondi("Questo codice non vale più (dura 30 minuti). Torna nell'app e premi di nuovo «Collega Telegram»."); return; }
        $db->prepare("INSERT IGNORE INTO kw_bot_chat (chat_id, app, utente, creato) VALUES (?,?,?,NOW())")->execute([$chat, $r['app'], $r['utente']]);
        $db->prepare("DELETE FROM kw_bot_codici WHERE codice=?")->execute([strtolower($mm[1])]);
        $rispondi("Fatto! Da ora ti avviso qui per «" . $r['app'] . "». Con /stato vedi cosa hai collegato, con /stop le scolleghi tutte.");
        return;
    }
    if (preg_match('/^\/stop/i', $testo)) {
        kw_bot_db()->prepare("DELETE FROM kw_bot_chat WHERE chat_id=?")->execute([$chat]);
        try { kw_bot_db()->prepare('UPDATE scad_users SET telegram_chat_id=NULL WHERE telegram_chat_id=?')->execute([(string) $chat]); } catch (Throwable $e) {}
        $rispondi('Va bene, non ti scrivo più. Puoi ricollegare le app quando vuoi.');
        return;
    }
    if (preg_match('/^\/stato/i', $testo)) {
        $q = kw_bot_db()->prepare("SELECT DISTINCT app FROM kw_bot_chat WHERE chat_id=?");
        $q->execute([$chat]);
        $app = array_column($q->fetchAll(), 'app');
        $rispondi($app ? "Ti avviso per: " . implode(', ', $app) . '.' : 'Non hai ancora collegato nessuna app. Apri un\'app di Kindware Lab e premi «Collega Telegram».');
        return;
    }
    $rispondi("Ciao! Sono il bot di Kindware Lab: ti mando gli avvisi delle app (scadenze, offerte, bandi, prezzi), gratis. Per collegare un'app apri la sua pagina Impostazioni e premi «Collega Telegram». Comandi: /stato /stop. Tutte le app: https://kindwarelab.it/");
}
