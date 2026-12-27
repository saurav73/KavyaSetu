<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Every page renders through the layout's @vite directive, and
        // public/build is gitignored, so on a fresh checkout (no
        // frontend build) rendering any view in a test throws
        // ViteManifestNotFoundException. Tests assert behaviour, not
        // built assets, so Vite stays off for the whole suite.
        $this->withoutVite();
    }
}
