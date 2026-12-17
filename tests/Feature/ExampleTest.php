<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('hero-loop-video');
        $response->assertSee('hero-poster.jpg');
    }

    public function test_landing_video_and_poster_fallback_routes_serve_files(): void
    {
        $videoResp = $this->get('/assets/hero-loop.mp4');
        $videoResp->assertStatus(200);
        $this->assertStringContainsString('video/mp4', (string) $videoResp->headers->get('Content-Type'));

        $posterResp = $this->get('/assets/hero-poster.jpg');
        $posterResp->assertStatus(200);
        $this->assertStringContainsString('image/jpeg', (string) $posterResp->headers->get('Content-Type'));
    }
}
