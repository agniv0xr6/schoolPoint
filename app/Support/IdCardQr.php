<?php

namespace App\Support;

/**
 * Builds and checks the signed payload behind an ID card QR code.
 *
 * The QR stores the cardholder's name, class/subjects, ID number and expiry
 * date, wrapped in an HMAC-SHA256 signature keyed to this installation's
 * APP_KEY. A card cannot be reprinted with altered details without the key,
 * and the public /card/verify page rejects anything that does not match.
 */
final class IdCardQr
{
    private const VERSION = 'SP1';

    /** Absolute URL of the verification page for this card. */
    public static function url(string $type, string $id, string $name, string $group, string $expires): string
    {
        return route('card.verify', ['d' => self::token($type, $id, $name, $group, $expires)]);
    }

    /** Signed token: SP1.<base64url payload>.<base64url hmac>. */
    public static function token(string $type, string $id, string $name, string $group, string $expires): string
    {
        $payload = json_encode(
            ['t' => $type, 'i' => $id, 'n' => $name, 'c' => $group, 'e' => $expires],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $body = self::b64($payload);

        return self::VERSION.'.'.$body.'.'.self::b64(hash_hmac('sha256', $body, self::key(), true));
    }

    /** Card details when the signature is authentic, null when forged or altered. */
    public static function verify(string $token): ?array
    {
        [$version, $body, $signature] = array_pad(explode('.', $token, 3), 3, null);

        if ($version !== self::VERSION || ! $body || ! $signature) {
            return null;
        }

        $expected = self::b64(hash_hmac('sha256', $body, self::key(), true));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $data = json_decode(self::ub64($body), true);

        return is_array($data) ? $data : null;
    }

    private static function key(): string
    {
        return hash('sha256', (string) config('app.key'));
    }

    private static function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function ub64(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
