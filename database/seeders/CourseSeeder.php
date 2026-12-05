<?php

namespace Database\Seeders;

use App\Enums\CourseQuizKind;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Models\User;
use App\Support\EssentialCbtPosttestItems;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::query()->get() as $user) {
            if ($user->role instanceof UserRole) {
                $user->grantRole($user->role);
            }
            if ($user->role === UserRole::Admin) {
                $user->grantRole(UserRole::Learner);
            }
        }

        $course = Course::query()->updateOrCreate(
            ['slug' => 'mi-basic-skills-2026'],
            [
                'title' => 'Motivational Interviewing Introduction to the Basic Skills 2026',
                'description' => 'Placeholder Course Quiz items. Full MI content stays on the legacy CE site until this course is migrated.',
                'price_cents' => 7500,
                'requires_payment' => true,
                'pass_percent' => 75,
                'video_placeholder' => 'MI Basic Skills webinar (placeholder).',
                'is_active' => true,
            ]
        );

        $placeholderItems = [
            [
                'id' => 'q1',
                'prompt' => 'Which skill is a core Motivational Interviewing practice?',
                'choices' => [
                    'a' => 'Reflective listening',
                    'b' => 'Immediate advice-giving',
                    'c' => 'Confronting resistance first',
                ],
                'correct' => 'a',
            ],
            [
                'id' => 'q2',
                'prompt' => 'OARS includes which of the following?',
                'choices' => [
                    'a' => 'Open questions',
                    'b' => 'Ordering homework',
                    'c' => 'Omitting summaries',
                ],
                'correct' => 'a',
            ],
            [
                'id' => 'q3',
                'prompt' => 'Change talk is best described as:',
                'choices' => [
                    'a' => 'The client arguing against change',
                    'b' => 'The client’s own language in favor of change',
                    'c' => 'The clinician’s treatment plan',
                ],
                'correct' => 'b',
            ],
            [
                'id' => 'q4',
                'prompt' => 'Placeholder item: select the keyed answer to pass.',
                'choices' => [
                    'a' => 'This is not the keyed answer',
                    'b' => 'This is the keyed answer',
                    'c' => 'Also not keyed',
                ],
                'correct' => 'b',
            ],
        ];

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $course->id, 'kind' => CourseQuizKind::Pretest],
            [
                'title' => 'MI Basic Skills pretest',
                'items' => $placeholderItems,
            ]
        );

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $course->id, 'kind' => CourseQuizKind::Posttest],
            [
                'title' => 'MI Basic Skills posttest',
                'items' => $placeholderItems,
            ]
        );

        $cbtPretestItems = [
            [
                'id' => 'q1',
                'prompt' => 'Cognitive Behavioral Therapy for substance use typically focuses on:',
                'type' => 'choice',
                'scored' => true,
                'required' => true,
                'choices' => [
                    'A' => 'Changing thoughts and behaviors that support substance use',
                    'B' => 'Only prescribing medication',
                    'C' => 'Avoiding all discussion of triggers',
                ],
                'correct' => 'A',
            ],
            [
                'id' => 'q2',
                'prompt' => 'A common CBT skill used with substance-using clients is:',
                'type' => 'choice',
                'scored' => true,
                'required' => true,
                'choices' => [
                    'A' => 'Identifying and coping with high-risk situations',
                    'B' => 'Ignoring cravings until they pass on their own',
                    'C' => 'Confronting the client about every slip immediately',
                ],
                'correct' => 'A',
            ],
            [
                'id' => 'q3',
                'prompt' => 'Placeholder item: select the keyed answer to pass.',
                'type' => 'choice',
                'scored' => true,
                'required' => true,
                'choices' => [
                    'A' => 'This is not the keyed answer',
                    'B' => 'This is the keyed answer',
                    'C' => 'Also not keyed',
                ],
                'correct' => 'B',
            ],
            [
                'id' => 'q4',
                'prompt' => 'Roleplays in this webinar are intended to help clinicians:',
                'type' => 'choice',
                'scored' => true,
                'required' => true,
                'choices' => [
                    'A' => 'Practice easy-to-use CBT methods with substance-using clients',
                    'B' => 'Replace clinical judgment entirely',
                    'C' => 'Avoid talking about substance use',
                ],
                'correct' => 'A',
            ],
        ];

        $cbt = Course::query()->updateOrCreate(
            ['slug' => 'essential-cbt-sud'],
            [
                'title' => 'Essential Cognitive Behavioral Therapy for Substance Use Disorders',
                'description' => 'Cognitive Behavioral Therapy is one of the most effective and frequently used techniques to facilitate client growth and change. Video roleplays of easy-to-use methods for substance-using clients will assist you to improve your skills. This course has been updated for 2025 with the latest substance use and mental health information.',
                'price_cents' => 1,
                'requires_payment' => true,
                'pass_percent' => 75,
                'video_placeholder' => 'Essential CBT for Substance Use Disorders webinar',
                'video_url' => 'https://www.connectionscounseling.org/bpti/Webinars/Essential Cognitive Behavioral Therapy for Substance Use Disorders/W_CBT.mp4',
                'is_active' => true,
            ]
        );

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $cbt->id, 'kind' => CourseQuizKind::Pretest],
            [
                'title' => 'Essential CBT pretest',
                'items' => $cbtPretestItems,
            ]
        );

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $cbt->id, 'kind' => CourseQuizKind::Posttest],
            [
                'title' => 'Essential CBT posttest',
                'items' => EssentialCbtPosttestItems::all(),
            ]
        );

        $learner = User::query()->updateOrCreate(
            ['email' => 'learner@connectionscounseling.test'],
            [
                'name' => 'Demo Learner',
                'password' => Hash::make('password'),
                'role' => UserRole::Learner,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $learner->grantRole(UserRole::Learner);
    }
}
