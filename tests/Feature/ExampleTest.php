<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Login page is temporarily disabled (Desember 2026 revision):
     * the root URL auto-logs in the default user and redirects to /home.
     *
     * @return void
     */
    public function test_example()
    {
        $response = $this->get('/');

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }
}
