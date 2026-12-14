<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\Instrument;
use App\Models\User;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InformedConsentTest extends TestCase
{
    use RefreshDatabase;

    private User $participant;

    private Instrument $pcl5;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->participant = User::query()->where('email', 'participant@connectionscounseling.test')->firstOrFail();
        $this->pcl5 = Instrument::query()->where('slug', 'pcl-5')->firstOrFail();
    }

    public function test_participant_dashboard_has_no_electronic_consent_ui(): void
    {
        $this->actingAs($this->participant)->get(route('participant.dashboard'))
            ->assertOk()
            ->assertDontSee('Informed consent')
            ->assertDontSee('Review consent form')
            ->assertDontSee('View / print your copy')
            ->assertDontSee('Locked')
            ->assertSee(route('participant.assessments.pcl5'), false);

        $this->actingAs($this->participant)->get(route('participant.assessments.pcl5'))
            ->assertOk();

        $this->assertSame(0, AssessmentResult::query()
            ->where('participant_id', $this->participant->participantProfile->id)
            ->where('instrument_id', $this->pcl5->id)
            ->count());
    }

    public function test_electronic_consent_routes_are_removed(): void
    {
        $this->actingAs($this->participant)->get('/participant/consent')->assertNotFound();
        $this->actingAs($this->participant)->post('/participant/consent', ['decision' => 'yes'])->assertNotFound();
    }
}
