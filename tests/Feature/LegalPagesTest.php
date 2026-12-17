<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_privacy_policy_is_public(): void
    {
        $this->get('/privacy-policy')->assertOk()->assertSee('Privacy Policy')->assertSee('WorkMate');
    }

    public function test_terms_are_public(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms &amp; Conditions', false);
    }
}
