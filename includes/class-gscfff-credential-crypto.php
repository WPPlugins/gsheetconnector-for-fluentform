<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Encrypts stored Google credentials (OAuth token and API client credentials).
 *
 * Values are stored as "gscfffenc:v1:" . base64( iv(12) . tag(16) . ciphertext )
 * using AES-256-GCM with a key derived from wp_salt('auth'). Values without the
 * prefix are treated as plaintext saved by older versions and pass through
 * decrypt() unchanged, so existing connections keep working.
 *
 * @since 1.1.3
 */
class GSCFFF_Credential_Crypto
{
    const PREFIX = 'gscfffenc:v1:';

    /**
     * Encrypts a secret value using AES-256-GCM.
     *
     * Empty or non-string values, and any failure to encrypt, return the
     * original value so callers never lose data.
     *
     * @since 1.1.3
     *
     * @param mixed $value Raw credential/token value.
     * @return mixed Encrypted string or the original value.
     */
    public static function encrypt($value)
    {
        if (! is_string($value) || '' === $value) {
            return $value;
        }

        // Never double-encrypt.
        if (self::is_encrypted($value)) {
            return $value;
        }

        if (! self::is_available()) {
            return $value;
        }

        $key = hash('sha256', wp_salt('auth'), true);
        $iv  = openssl_random_pseudo_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        if (false === $ciphertext || 16 !== strlen($tag)) {
            return $value;
        }

        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * Decrypts a value encrypted by encrypt().
     *
     * Plaintext saved by older versions is returned unchanged. A value that
     * is encrypted but cannot be decrypted returns an empty string.
     *
     * @since 1.1.3
     *
     * @param mixed $value Stored option value.
     * @return mixed Decrypted value or the original value when plaintext.
     */
    public static function decrypt($value)
    {
        if (! is_string($value) || '' === $value) {
            return $value;
        }

        if (! self::is_encrypted($value)) {
            return $value;
        }

        if (! function_exists('openssl_decrypt')) {
            return '';
        }

        $decoded = base64_decode(substr($value, strlen(self::PREFIX)), true);

        if (false === $decoded || strlen($decoded) < 28) {
            return '';
        }

        $key        = hash('sha256', wp_salt('auth'), true);
        $iv         = substr($decoded, 0, 12);
        $tag        = substr($decoded, 12, 16);
        $ciphertext = substr($decoded, 28);

        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return false === $plain ? '' : $plain;
    }

    /**
     * Checks whether a stored value uses the encrypted wrapper.
     *
     * @since 1.1.3
     *
     * @param mixed $value Stored option value.
     * @return bool True when the value is encrypted.
     */
    public static function is_encrypted($value)
    {
        return is_string($value) && 0 === strpos($value, self::PREFIX);
    }

    /**
     * Whether OpenSSL is available for encryption.
     *
     * @since 1.1.3
     * @return bool True if credentials can be encrypted on this server.
     */
    public static function is_available()
    {
        return function_exists('openssl_encrypt')
            && function_exists('openssl_decrypt')
            && function_exists('openssl_random_pseudo_bytes');
    }

    /**
     * Encrypts every non-empty string of a credential array.
     *
     * @since 1.1.3
     *
     * @param mixed $creds Credential array.
     * @return mixed Array with encrypted values, or the input when not an array.
     */
    public static function encrypt_array($creds)
    {
        if (! is_array($creds)) {
            return $creds;
        }

        foreach ($creds as $key => $value) {
            $creds[$key] = self::encrypt($value);
        }

        return $creds;
    }

    /**
     * Decrypts every string of a credential array (plaintext passes through).
     *
     * @since 1.1.3
     *
     * @param mixed $creds Stored credential array.
     * @return mixed Array with decrypted values, or the input when not an array.
     */
    public static function decrypt_array($creds)
    {
        if (! is_array($creds)) {
            return $creds;
        }

        foreach ($creds as $key => $value) {
            $creds[$key] = self::decrypt($value);
        }

        return $creds;
    }
}
