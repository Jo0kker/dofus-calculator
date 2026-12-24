<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(self::passportKeys());

        // Les tests PHP d’un clone neuf doivent fonctionner avant le build.
        if (! is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot'))) {
            $this->withoutVite();
        }
    }

    /** @return array<string, string> */
    private static function passportKeys(): array
    {
        // Une seule paire éphémère par processus, même si des clés locales existent.
        static $keys = null;

        if ($keys === null) {
            $key = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);

            openssl_pkey_export($key, $privateKey);
            $keys = [
                'passport.private_key' => $privateKey,
                'passport.public_key' => openssl_pkey_get_details($key)['key'],
            ];
        }

        return $keys;
    }
}
