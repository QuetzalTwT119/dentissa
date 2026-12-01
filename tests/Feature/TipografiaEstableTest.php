<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TipografiaEstableTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_does_not_load_a_remote_body_font_that_causes_layout_shifts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('fonts.bunny.net', false)
            // 01/12/2026 (dirección "Retrato"): la portada usa Schibsted Grotesk local (antes Figtree).
            ->assertSee('/fonts/schibsted-grotesk-latin-400-normal.woff2', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertSee('/fonts/fraunces-latin-500-italic.woff2', false);
    }
}
