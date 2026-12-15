<?php
// priv-lib.php — fichiers de données protégés.
// L'hébergement Amen sert directement les fichiers .json, .txt, .log… sans lire .htaccess : ils seraient lisibles par tous.
// Les données sont donc rangées dans des fichiers .php dont la première ligne arrête PHP aussitôt (voir PRIV_GUARD) :
// ouverts depuis le web, ils n'affichent rien ; lus par le site, la première ligne est simplement retirée.
if (!defined('PRIV_GUARD')) {
define('PRIV_GUARD', "<?php exit; ?>\n");
function priv_dec($raw) { $raw = (string)$raw; return strncmp($raw, PRIV_GUARD, strlen(PRIV_GUARD)) === 0 ? substr($raw, strlen(PRIV_GUARD)) : $raw; }
function priv_enc($data) { return PRIV_GUARD . $data; }
// Nouveau fichier protégé ; s'il existe encore l'ancien fichier lisible ($old), il est converti puis supprimé.
function priv_file($new, $old = null) {
    if ($old !== null && is_file($old)) {
        if (!is_file($new)) { $raw = @file_get_contents($old); if ($raw !== false) @file_put_contents($new, priv_enc(priv_dec($raw)), LOCK_EX); }
        if (is_file($new)) @unlink($old);
    }
    return $new;
}
function priv_get($f) { $r = @file_get_contents($f); return $r === false ? false : priv_dec($r); }
function priv_put($f, $data) { return @file_put_contents($f, priv_enc($data), LOCK_EX); }
function priv_append($f, $line) { if (!is_file($f)) @file_put_contents($f, PRIV_GUARD, LOCK_EX); return @file_put_contents($f, $line, FILE_APPEND | LOCK_EX); }
function priv_read_fp($fp) { rewind($fp); return priv_dec((string)stream_get_contents($fp)); }
function priv_write_fp($fp, $data) { ftruncate($fp, 0); rewind($fp); fwrite($fp, priv_enc($data)); fflush($fp); }
}
