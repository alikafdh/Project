<?php

namespace Tests\Feature;

use App\Models\ProfilPuskesmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        ProfilPuskesmas::create([
            'visi' => 'Masyarakat Cilimus Sehat dan Mandiri.',
            'misi' => ['Pelayanan kesehatan bermutu'],
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
