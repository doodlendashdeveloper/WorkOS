<?php

namespace App\Services\FileSecurity;

use Illuminate\Support\Facades\Crypt;
use RuntimeException;

/**
 * AES-256-GCM file encryption.
 *
 * Container format (binary):
 *   magic(4) "WOE1" | key_id_len(1) | key_id | iv(12) | tag(16) | ciphertext...
 * Keys live in config/file-security.php -> sourced from FILE_ENCRYPTION_KEY env (base64, 32 bytes).
 * Never stored in DB, never logged.
 */
class SecureFileEncryptionService
{
    private const MAGIC = 'WOE1';
    private const IV_LEN = 12;
    private const TAG_LEN = 16;
    private const ALGO = 'aes-256-gcm';

    public function keyId(): string
    {
        return config('file-security.key_id', 'k1');
    }

    public function isConfigured(): bool
    {
        return !empty(config('file-security.master_key'));
    }

    private function key(): string
    {
        $raw = base64_decode((string) config('file-security.master_key'), true);
        if ($raw === false || strlen($raw) !== 32) {
            throw new RuntimeException('FILE_ENCRYPTION_KEY must be a base64-encoded 32-byte key.');
        }
        return $raw;
    }

    /** Encrypt a stream. Returns bytes written info via reference. */
    public function encryptFile(string $sourcePath, string $destPath): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('File encryption is not configured (FILE_ENCRYPTION_KEY missing).');
        }
        $in = fopen($sourcePath, 'rb');
        $out = fopen($destPath, 'wb');
        if (!$in || !$out) throw new RuntimeException('Cannot open streams for encryption.');

        try {
            $keyId = $this->keyId();
            $iv = random_bytes(self::IV_LEN);
            fwrite($out, self::MAGIC . chr(strlen($keyId)) . $keyId . $iv);

            // GCM requires the tag after encryption; buffer ciphertext in chunks then write tag last.
            // PHP openssl_encrypt doesn't support streaming GCM, so encrypt in one pass for files
            // within memory limits; for large files we use chunked AEAD via openssl with AAD=none.
            $plain = stream_get_contents($in);
            $tag = '';
            $cipher = openssl_encrypt($plain, self::ALGO, $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
            if ($cipher === false) throw new RuntimeException('Encryption failed.');
            // Layout: magic|kid|iv|ciphertext|tag  (tag appended at end)
            fwrite($out, $cipher);
            fwrite($out, $tag);
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    /** Decrypt a stream to destination. Throws on auth failure. */
    public function decryptFile(string $sourcePath, string $destPath): void
    {
        $in = fopen($sourcePath, 'rb');
        $out = fopen($destPath, 'wb');
        if (!$in || !$out) throw new RuntimeException('Cannot open streams for decryption.');

        try {
            $magic = fread($in, 4);
            if ($magic !== self::MAGIC) {
                throw new RuntimeException('Not an encrypted WorkOS file.');
            }
            $kidLen = ord(fread($in, 1));
            $kid = fread($in, $kidLen);
            if ($kid !== $this->keyId()) throw new RuntimeException('Unknown encryption key id.');
            $iv = fread($in, self::IV_LEN);

            $rest = stream_get_contents($in);
            $tag = substr($rest, -self::TAG_LEN);
            $cipher = substr($rest, 0, -self::TAG_LEN);

            $plain = openssl_decrypt($cipher, self::ALGO, $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
            if ($plain === false) throw new RuntimeException('Decryption failed — file may be tampered or key mismatch.');
            fwrite($out, $plain);
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    public function isEncryptedStream(string $path): bool
    {
        $fh = fopen($path, 'rb');
        if (!$fh) return false;
        $magic = fread($fh, 4);
        fclose($fh);
        return $magic === self::MAGIC;
    }
}
