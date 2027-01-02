<?php

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_legal_pages_render_and_are_linked_in_footer(): void
    {
        $this->get('/privacy')
            ->assertOk()
            ->assertSee('PRIVACY POLICY', false);

        $this->get('/terms')
            ->assertOk()
            ->assertSee('TERMS OF SERVICE', false);

        $this->get('/refund-policy')
            ->assertOk()
            ->assertSee('REFUND POLICY', false);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.refund'), false)
            ->assertSee('/manifest.webmanifest', false);
    }
}
