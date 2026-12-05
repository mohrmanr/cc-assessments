<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProductHubNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);
    }

    public function test_admin_plus_learner_sees_product_hub(): void
    {
        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $admin->grantRole(UserRole::Learner);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Choose your work')
            ->assertSee('Clinical Assessment')
            ->assertSee('Courses')
            ->assertDontSee('CE courses');
    }

    public function test_learner_only_goes_to_courses(): void
    {
        $learner = User::query()->where('email', 'learner@connectionscounseling.test')->firstOrFail();

        $this->actingAs($learner)->get(route('dashboard'))
            ->assertRedirect(route('courses.index'));
    }

    public function test_admin_only_goes_to_admin_dashboard(): void
    {
        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        // CourseSeeder also grants Learner to Admin for demos; strip it for single-product.
        $admin->revokeRole(UserRole::Learner);
        $admin->unsetRelation('assignedRoles');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_plus_clinician_sees_clinical_chooser(): void
    {
        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $admin->revokeRole(UserRole::Learner);
        $admin->grantRole(UserRole::Clinician);
        $admin->unsetRelation('assignedRoles');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertRedirect(route('clinical.home'));

        $this->actingAs($admin)->get(route('clinical.home'))
            ->assertOk()
            ->assertSee('Admin tools')
            ->assertSee('Caseload');
    }

    public function test_admin_dashboard_has_manage_courses_tab_not_ce_nav(): void
    {
        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Manage courses')
            ->assertSee('Edit posttest')
            ->assertDontSee('>CE courses<', false);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Actions')
            ->assertSee('Grant course access');
    }

    public function test_participant_nav_uses_my_surveys_label(): void
    {
        $participant = User::query()->where('email', 'participant@connectionscounseling.test')->firstOrFail();

        $this->actingAs($participant)->get(route('participant.dashboard'))
            ->assertOk()
            ->assertSee('My surveys');
    }
}