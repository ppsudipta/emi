<?php

namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmiAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    public function test_registered_user_cannot_read_or_process_loans(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/loan-details')->assertForbidden();
        $this->get('/process')->assertForbidden();
        $this->post('/process')->assertForbidden();
    }
}
