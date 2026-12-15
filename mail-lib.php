<?php
// mail-lib.php — lecture de la boîte contact@lymna.fr (IMAP sécurisé) pour le Centre de Commandement.
// Utilisé uniquement par admin-acces.php, après connexion. Ouvert directement depuis le web, il n'affiche rien.
// Le mot de passe de la boîte est saisi dans le Centre de Commandement (onglet « Boîte mail ») et conservé
// chiffré dans sec-data/ ; il n'est jamais renvoyé au navigateur.

if (!function_exists('sec_dir')) { http_response_code(404); exit; }

const MAIL_SERVEUR_DEFAUT = 'mail-fr.securemail.pro';   // serveur IMAP Amen (tutoriel officiel Amen)
const MAIL_PORT_DEFAUT    = 993;
const MAIL_ADRESSE_DEFAUT = 'contact@lymna.fr';
const MAIL_NB_LISTE       = 50;                          // messages affichés dans la liste

// ------------------------------------------------------------------ réglages chiffrés
function mail_cfg_file() { return sec_dir() . '/mail-config.php'; }
function mail_key() {
    $f = sec_dir() . '/mail-cle.php';
    $k = is_file($f) ? priv_get($f) : '';
    if (!$k || strlen($k) !== 64) { $k = bin2hex(random_bytes(32)); priv_put($f, $k); @chmod($f, 0600); }
    return hex2bin($k);
}
function mail_cfg() {
    $raw = is_file(mail_cfg_file()) ? priv_get(mail_cfg_file()) : '';
    $c = $raw ? json_decode($raw, true) : null;
    if (!is_array($c) || empty($c['mdp'])) return null;
    $b = base64_decode($c['mdp']);
    $mdp = openssl_decrypt(substr($b, 28), 'aes-256-gcm', mail_key(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    if ($mdp === false) return null;
    $c['mdp'] = $mdp;
    return $c;
}
function mail_cfg_save($serveur, $port, $adresse, $mdp) {
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($mdp, 'aes-256-gcm', mail_key(), OPENSSL_RAW_DATA, $iv, $tag);
    priv_put(mail_cfg_file(), json_encode(['serveur' => $serveur, 'port' => (int)$port, 'adresse' => $adresse, 'mdp' => base64_encode($iv . $tag . $ct)]));
    @chmod(mail_cfg_file(), 0600);
}
function mail_cfg_delete() { @unlink(mail_cfg_file()); }

// ------------------------------------------------------------------ client IMAP minimal (TLS)
class LymnaImap {
    private $s; private $n = 0;
    function __construct($host, $port, $timeout = 15) {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $this->s = @stream_socket_client("ssl://$host:$port", $en, $es, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new Exception("Connexion impossible au serveur $host:$port" . ($es ? " ($es)" : ''));
        stream_set_timeout($this->s, $timeout);
        $g = fgets($this->s);
        if ($g === false || stripos($g, '* OK') !== 0) throw new Exception('Le serveur de messagerie ne répond pas correctement.');
    }
    private function readn($len) {
        $d = '';
        while (strlen($d) < $len) { $c = fread($this->s, min(65536, $len - strlen($d))); if ($c === false || $c === '') throw new Exception('Lecture interrompue.'); $d .= $c; }
        return $d;
    }
    // Renvoie la liste des réponses « non étiquetées » : [['t' => texte, 'l' => [littéraux]]]
    function cmd($c) {
        $tag = 'L' . (++$this->n);
        fwrite($this->s, "$tag $c\r\n");
        $res = []; $cur = null; $cont = false;
        while (true) {
            $line = fgets($this->s);
            if ($line === false) throw new Exception('Le serveur de messagerie a mis trop de temps à répondre.');
            if (!$cont && strncmp($line, "$tag ", strlen($tag) + 1) === 0) {
                if ($cur) $res[] = $cur;
                if (!preg_match('/^' . $tag . ' OK/i', $line)) throw new Exception(trim(substr($line, strlen($tag) + 1)));
                return $res;
            }
            if (!$cont) { if ($cur) $res[] = $cur; $cur = ['t' => '', 'l' => []]; }
            $cur['t'] .= $line;
            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $m)) { $cur['l'][] = $this->readn((int)$m[1]); $cont = true; }
            else $cont = false;
        }
    }
    static function q($s) { return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"'; }
    function login($u, $p) {
        try { $this->cmd('LOGIN ' . self::q($u) . ' ' . self::q($p)); }
        catch (Exception $e) { throw new Exception('Identifiant ou mot de passe refusé par le serveur de messagerie.'); }
    }
    function close() { if ($this->s) { try { $this->cmd('LOGOUT'); } catch (Exception $e) {} fclose($this->s); $this->s = null; } }
}

function mail_connect($cfg = null) {
    $cfg = $cfg ?: mail_cfg();
    if (!$cfg) throw new Exception('non_configure');
    $im = new LymnaImap($cfg['serveur'], $cfg['port']);
    $im->login($cfg['adresse'], $cfg['mdp']);
    return $im;
}

// ------------------------------------------------------------------ décodage des messages
function mail_hdr_decode($raw) {
    $h = @iconv_mime_decode_headers($raw, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
    if (!is_array($h)) {   // en-têtes mal formés : décodage ligne par ligne
        $h = [];
        foreach (preg_split('/\r?\n(?![ \t])/', $raw) as $l) if (strpos($l, ':')) { [$k, $v] = explode(':', $l, 2); $h[trim($k)] = trim(@iconv_mime_decode($v, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $v); }
    }
    $o = [];
    foreach ($h as $k => $v) { $k = strtolower($k); $o[$k] = is_array($v) ? (string)end($v) : (string)$v; }
    return $o;
}
function mail_utf8($s, $cs) {
    $cs = strtolower(trim((string)$cs, " \"'"));
    if ($cs === '' || $cs === 'utf-8' || $cs === 'utf8' || $cs === 'us-ascii') return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    if ($cs === 'iso-8859-1' || $cs === 'latin1') $cs = 'Windows-1252';
    $r = @mb_convert_encoding($s, 'UTF-8', $cs);
    if ($r === false || $r === '') $r = @iconv($cs, 'UTF-8//IGNORE', $s);
    return $r !== false ? $r : $s;
}
function mail_param($v, $name) {
    if (preg_match('/\b' . $name . '\*?=\s*(?:"([^"]*)"|([^;\s]+))/i', $v, $m)) {
        $r = $m[1] !== '' ? $m[1] : $m[2];
        if (preg_match("/^([\w-]+)''(.*)$/", $r, $mm)) return mail_utf8(rawurldecode($mm[2]), $mm[1]);   // RFC 2231
        if (strpos($r, '=?') !== false) return @iconv_mime_decode($r, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $r;
        return mail_utf8($r, '');
    }
    return '';
}
function mail_parse($raw, &$out, $depth = 0) {
    if ($depth > 8) return;
    $p = strpos($raw, "\r\n\r\n"); $sep = 4;
    if ($p === false) { $p = strpos($raw, "\n\n"); $sep = 2; }
    if ($p === false) { $hraw = $raw; $body = ''; } else { $hraw = substr($raw, 0, $p); $body = substr($raw, $p + $sep); }
    $h = mail_hdr_decode($hraw);
    $ct = $h['content-type'] ?? 'text/plain';
    $type = strtolower(trim(explode(';', $ct)[0]));
    if (strpos($type, 'multipart/') === 0) {
        $b = mail_param($ct, 'boundary');
        if ($b === '') return;
        $parts = preg_split('/\r?\n--' . preg_quote($b, '/') . '(?:--)?[ \t]*(?=\r?\n|$)/', "\r\n" . $body);
        array_shift($parts);
        foreach ($parts as $pt) { $pt = preg_replace('/^\r?\n/', '', $pt); if (trim($pt) !== '' && trim($pt) !== '--') mail_parse($pt, $out, $depth + 1); }
        return;
    }
    if ($type === 'message/rfc822') { mail_parse($body, $out, $depth + 1); return; }
    $cte = strtolower(trim($h['content-transfer-encoding'] ?? ''));
    if ($cte === 'base64') $body = base64_decode(preg_replace('/\s+/', '', $body));
    elseif ($cte === 'quoted-printable') $body = quoted_printable_decode($body);
    $disp = strtolower($h['content-disposition'] ?? '');
    $nom = mail_param($disp ? $h['content-disposition'] : '', 'filename') ?: mail_param($ct, 'name');
    if (strpos($disp, 'attachment') === 0 || ($nom !== '' && strpos($type, 'text/') !== 0)) {
        $out['pj'][] = ['nom' => $nom ?: 'pièce jointe', 'taille' => strlen($body), 'type' => $type];
        return;
    }
    $cs = mail_param($ct, 'charset');
    if ($type === 'text/plain' && !isset($out['texte'])) $out['texte'] = mail_utf8($body, $cs);
    elseif ($type === 'text/html' && !isset($out['html'])) $out['html'] = mail_utf8($body, $cs);
}
function mail_html2text($html) {
    $t = preg_replace('~<(script|style|head|title)\b.*?</\1>~is', '', $html);
    $t = preg_replace('~<a\b[^>]*href\s*=\s*["\']?(https?://[^"\'\s>]+)[^>]*>(.*?)</a>~is', '$2 ($1)', $t);
    $t = preg_replace('~<(br|/p|/div|/tr|/h[1-6]|/li|/table|hr)\b[^>]*>~i', "\n", $t);
    $t = preg_replace('~<li\b[^>]*>~i', "\n• ", $t);
    $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace("/[ \t\x{00A0}]+/u", ' ', $t);
    $t = preg_replace("/ *\n */", "\n", $t);
    return trim(preg_replace("/\n{3,}/", "\n\n", $t));
}
function mail_addr($v) {
    $v = trim((string)$v);
    if (preg_match('/^(.*?)<([^>]+)>/', $v, $m)) { $n = trim($m[1], " \"'"); return ['nom' => $n !== '' ? $n : $m[2], 'mail' => trim($m[2])]; }
    return ['nom' => $v, 'mail' => $v];
}
function mail_date($v) { $t = strtotime(preg_replace('/\s*\([^)]*\)\s*$/', '', (string)$v)); return $t ? date('c', $t) : ''; }

// ------------------------------------------------------------------ opérations
function mail_liste() {
    $im = mail_connect();
    $r = $im->cmd('SELECT INBOX');
    $total = 0;
    foreach ($r as $x) if (preg_match('/^\* (\d+) EXISTS/i', $x['t'], $m)) $total = (int)$m[1];
    $nonlus = 0;
    foreach ($im->cmd('SEARCH UNSEEN') as $x) if (preg_match('/^\* SEARCH(.*)$/im', $x['t'], $m)) $nonlus = count(preg_split('/\s+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY));
    $msgs = [];
    if ($total > 0) {
        $from = max(1, $total - MAIL_NB_LISTE + 1);
        foreach ($im->cmd("FETCH $from:$total (UID FLAGS RFC822.SIZE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT DATE CONTENT-TYPE)])") as $x) {
            if (!preg_match('/UID (\d+)/', $x['t'], $mu)) continue;
            preg_match('/FLAGS \(([^)]*)\)/', $x['t'], $mf);
            preg_match('/RFC822\.SIZE (\d+)/', $x['t'], $ms);
            $h = mail_hdr_decode($x['l'][0] ?? '');
            $de = mail_addr($h['from'] ?? '');
            $msgs[] = ['uid' => (int)$mu[1], 'de' => $de['nom'], 'de_mail' => $de['mail'],
                       'objet' => ($h['subject'] ?? '') !== '' ? $h['subject'] : '(sans objet)', 'date' => mail_date($h['date'] ?? ''),
                       'lu' => stripos($mf[1] ?? '', '\\Seen') !== false, 'pj' => stripos($h['content-type'] ?? '', 'multipart/mixed') !== false,
                       'taille' => (int)($ms[1] ?? 0)];
        }
        usort($msgs, fn($a, $b) => $b['uid'] <=> $a['uid']);
    }
    $im->close();
    return ['ok' => true, 'configure' => true, 'total' => $total, 'non_lus' => $nonlus, 'messages' => $msgs];
}

function mail_lire($uid) {
    $uid = (int)$uid;
    $im = mail_connect();
    $im->cmd('SELECT INBOX');
    $size = 0;
    foreach ($im->cmd("UID FETCH $uid (RFC822.SIZE)") as $x) if (preg_match('/RFC822\.SIZE (\d+)/', $x['t'], $m)) $size = (int)$m[1];
    if (!$size) { $im->close(); throw new Exception('Message introuvable (déplacé ou supprimé ?).'); }
    $part = $size > 4000000 ? 'BODY.PEEK[]<0.4000000>' : 'BODY.PEEK[]';   // gros messages : on ne charge que le début
    $raw = '';
    foreach ($im->cmd("UID FETCH $uid ($part)") as $x) if (!empty($x['l'])) $raw = $x['l'][0];
    $im->cmd("UID STORE $uid +FLAGS.SILENT (\\Seen)");
    $im->close();
    $p = strpos($raw, "\r\n\r\n"); $h = mail_hdr_decode($p === false ? $raw : substr($raw, 0, $p));
    $o = []; mail_parse($raw, $o);
    $texte = $o['texte'] ?? (isset($o['html']) ? mail_html2text($o['html']) : '');
    $de = mail_addr($h['from'] ?? '');
    return ['ok' => true, 'uid' => $uid, 'de' => $de['nom'], 'de_mail' => $de['mail'], 'a' => $h['to'] ?? '', 'cc' => $h['cc'] ?? '',
            'repondre_a' => mail_addr($h['reply-to'] ?? ($h['from'] ?? ''))['mail'],
            'objet' => ($h['subject'] ?? '') !== '' ? $h['subject'] : '(sans objet)', 'date' => mail_date($h['date'] ?? ''),
            'texte' => mb_substr($texte, 0, 200000), 'html' => isset($o['html']) ? mb_substr($o['html'], 0, 600000) : '',
            'pj' => $o['pj'] ?? [], 'tronque' => $size > 4000000];
}

function mail_marquer($uid, $lu) {
    $im = mail_connect(); $im->cmd('SELECT INBOX');
    $im->cmd('UID STORE ' . (int)$uid . ($lu ? ' +' : ' -') . 'FLAGS.SILENT (\\Seen)');
    $im->close();
    return ['ok' => true];
}

function mail_tester($serveur, $port, $adresse, $mdp) {
    $im = mail_connect(['serveur' => $serveur, 'port' => $port, 'adresse' => $adresse, 'mdp' => $mdp]);
    $im->cmd('SELECT INBOX');
    $im->close();
}
