<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests PHP d’un clone neuf doivent fonctionner avant le build.
        if (! is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot'))) {
            $this->withoutVite();
        }
    }
}
