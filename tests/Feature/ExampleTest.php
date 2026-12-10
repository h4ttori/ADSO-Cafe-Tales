<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * '/' is public (home page) so a guest gets it directly, no redirect.
     */
    public function test_a_guest_can_see_the_public_homepage(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }
}
