<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EmailAddress;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailCaseInsensitivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
    }

    public function test_normalize_lowercases_email(): void
    {
        $this->assertSame('alex@example.com', EmailAddress::normalize('  Alex@Example.COM '));
        $this->assertNull(EmailAddress::normalize('   '));
    }

    public function test_screening_stores_lowercase_email_and_login_ignores_case(): void
    {
        $this->post(route('screening.store'), [
            'first_name' => 'Alex',
            'last_name' => 'Rivera',
            'email' => 'Alex.Rivera.Case@Example.COM',
        ])->assertRedirect();

        $submission = \App\Models\ScreeningSubmission::query()->latest('id')->firstOrFail();
        $this->assertSame('alex.rivera.case@example.com', $submission->email);

        $user = User::query()->create([
            'name' => 'Alex Rivera',
            'email' => 'Mixed.Case.Login@Example.COM',
            'password' => Hash::make('password-secret'),
            'role' => 'participant',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        // Create bypasses request validation; force expected storage path via admin-style normalize.
        $user->update(['email' => EmailAddress::normalize($user->email)]);
        $this->assertSame('mixed.case.login@example.com', $user->fresh()->email);

        $this->post(route('login'), [
            'email' => 'MIXED.CASE.LOGIN@example.com',
            'password' => 'password-secret',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_admin_cannot_create_learner_with_same_email_different_case(): void
    {
        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();

        User::query()->create([
            'name' => 'Existing',
            'email' => 'learner.case@example.com',
            'password' => Hash::make('password'),
            'role' => 'learner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplicate',
                'email' => 'Learner.Case@Example.COM',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('email');
    }
}