<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_mandiri_dinonaktifkan(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
