<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // WHY: Backend tests must not depend on the frontend build. Without this, a test passes
        // locally (Vite dev server via public/hot) but fails in CI if a page is not in the manifest.
        $this->withoutVite();
    }
}
