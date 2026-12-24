<?php
/**
 * Standalone backup decryptor - needs ONLY PHP (no CRM, no database).
 * Use it in an emergency to open an encrypted backup (.zip.enc) on any computer.
 *
 *   php decrypt-backup.php <backup.zip.enc> <output.zip> <BACKUP_ENCRYPTION_KEY>
 *
 * The key is the value of BACKUP_ENCRYPTION_KEY from the .env file (with or without "base64:").
 * The resulting .zip contains database.sql, files/ (photos & documents) and source/ (program + .env).
 */
if (PHP_SAPI !== 'cli') exit("Command line only\n");
if ($argc < 4) exit("Usage: php decrypt-backup.php <backup.zip.enc> <output.zip> <BACKUP_ENCRYPTION_KEY>\n");
[$_, $source, $target, $key] = $argv;
const MAGIC = 'SPMBAK01';
const CHUNK = 1048576;

if (str_starts_with($key, 'base64:')) $key = substr($key, 7);
$raw = base64_decode($key, true);
$key = $raw !== false && strlen($raw) >= 16 ? $raw : hash('sha256', $key, true);
$encKey = hash_hmac('sha256', 'encryption', $key, true);
$macKey = hash_hmac('sha256', 'authentication', $key, true);

$size = filesize($source);
$in = fopen($source, 'rb') or exit("Cannot open $source\n");
if (fread($in, 8) !== MAGIC) exit("Not an encrypted CRM backup file\n");
$iv = fread($in, 16);
$dataEnd = $size - 32;

$hmac = hash_init('sha256', HASH_HMAC, $macKey);
hash_update($hmac, $iv);
for ($pos = 24; $pos < $dataEnd;) {
    $chunk = fread($in, min(CHUNK, $dataEnd - $pos));
    hash_update($hmac, $chunk);
    $pos += strlen($chunk);
}
if (! hash_equals(hash_final($hmac, true), (string) fread($in, 32))) exit("WRONG KEY or damaged file - nothing written.\n");

fseek($in, 24);
$out = fopen($target, 'wb') or exit("Cannot write $target\n");
for ($pos = 24; $pos < $dataEnd;) {
    $chunk = fread($in, min(CHUNK, $dataEnd - $pos));
    $pos += strlen($chunk);
    $last = $pos >= $dataEnd;
    $plain = openssl_decrypt($chunk, 'aes-256-cbc', $encKey, $last ? OPENSSL_RAW_DATA : OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
    if ($plain === false) exit("Decryption failed\n");
    fwrite($out, $plain);
    $iv = substr($chunk, -16);
}
fclose($in);
fclose($out);
echo "OK - decrypted to $target. Open it with any zip program.\n";
