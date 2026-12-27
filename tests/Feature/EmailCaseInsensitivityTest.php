<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Email addresses are treated case-insensitively (see
 * AuthController::normalizeEmail): registration lowercases the
 * address before storage, login lowercases before lookup, and a
 * pre-normalisation mixed-case account can still sign in when the
 * address is typed exactly as stored. These tests pin that
 * behaviour down, since it otherwise depends on the database
 * collation (SQLite, used here, compares case-sensitively).
 */
class EmailCaseInsensitivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_the_email_lowercased(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test Poet',
            'email' => 'Poet@Example.COM',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
        ]);

        $response->assertRedirect(route('poems.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'poet@example.com']);
    }

    public function test_registration_rejects_the_same_email_in_a_different_case(): void
    {
        User::factory()->create(['email' => 'poet@example.com']);

        $response = $this->post('/register', [
            'name' => 'Another Poet',
            'email' => 'POET@example.com',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_matches_the_email_regardless_of_case(): void
    {
        // The factory's known password is "password".
        User::factory()->create(['email' => 'poet@example.com']);

        $response = $this->post('/login', [
            'email' => 'POET@Example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('poems.my'));
        $this->assertAuthenticated();
    }

    public function test_legacy_mixed_case_account_can_still_log_in_as_typed(): void
    {
        // Registered before normalisation, so the stored address
        // keeps its mixed case; login's as-typed fallback covers it.
        User::factory()->create(['email' => 'Poet@Example.com']);

        $response = $this->post('/login', [
            'email' => 'Poet@Example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('poems.my'));
        $this->assertAuthenticated();
    }
}
