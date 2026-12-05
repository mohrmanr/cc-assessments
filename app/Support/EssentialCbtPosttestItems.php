<?php

namespace App\Support;

final class EssentialCbtPosttestItems
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $likert = [
            'A' => 'Strongly disagree',
            'B' => 'Disagree',
            'C' => 'Neutral',
            'D' => 'Agree',
            'E' => 'Strongly agree',
        ];

        return [
            [
                'id' => 'q1',
                'prompt' => 'Please enter the 6-character code that was sent to you to log into the training site.',
                'type' => 'text',
                'scored' => false,
                'required' => true,
            ],
            [
                'id' => 'q2',
                'prompt' => 'Please enter your email address so we can match your pretest and posttest answers.',
                'type' => 'email',
                'scored' => false,
                'required' => true,
            ],
            [
                'id' => 'q3',
                'prompt' => 'Please confirm your email address below.',
                'type' => 'email',
                'scored' => false,
                'required' => true,
            ],
            self::scored(
                'q4',
                'Clinicians understand that Cognitive Behavioral Therapy (CBT) is effective with _____________(fill in the blank) clients with SUDs :',
                'C',
                'Most'
            ),
            self::scored(
                'q5',
                'When a clinician engages a client who has an Opioid (e.g., Heroin) Use Disorder, current research suggests that the clinician\'s use of Cognitive Behavioral Therapy will result in:',
                'D',
                'At this time, there is not enough evidence about the effectiveness of CBT with opiate use to support any conclusion'
            ),
            self::scored(
                'q6',
                'When a clinician engages a client who has an Alcohol Use Disorder, current research suggests that the clinician\'s use of Cognitive Behavioral Therapy will result in :',
                'B',
                'The client\'s decreased alcohol use'
            ),
            self::scored(
                'q7',
                'Clinicians understand that their successful use of CBT with SUDs depends on :',
                'D',
                'All of the above'
            ),
            self::scored(
                'q8',
                'Cognitive Behavioral Therapy practice assumes that key cognitions :',
                'D',
                'All of the above'
            ),
            self::scored(
                'q9',
                'When a client holds a dysfunctional core belief, the practice of CBT advises a clinician to, first :',
                'B',
                'Help the client identify automatic thoughts'
            ),
            self::scored(
                'q10',
                'CBT advises counselors of clients with SUDs to :',
                'C',
                'Suggest that clients consider the effects of their beliefs on their own behavior'
            ),
            self::scored(
                'q11',
                'When a clinician engages a client who has a severe Stimulant (like cocaine) Use Disorder, current research suggests that the clinician\'s use of Cognitive Behavioral Therapy will result in :',
                'B',
                'The client\'s decreased stimulant use'
            ),
            self::scored(
                'q12',
                'When a client holds a dysfunctional core belief, the practice of CBT advises the client to :',
                'D',
                'A, B, and C'
            ),
            self::scored(
                'q13',
                'When a clinician engages a client who has a Marijuana Use Disorder, current research suggests that the clinician\'s use of Cognitive Behavioral Therapy will result in :',
                'B',
                'The client\'s decreased marijuana use'
            ),
            self::scored(
                'q14',
                'Clinicians understand that CBT is a successful mode of treatment with :',
                'A',
                'Substance-using youth with aggressive behavioral issues'
            ),
            self::scored(
                'q15',
                'Cognitive Behavioral Therapy practice instructs clients that cravings for drugs and alcohol :',
                'A',
                'Are time-limited'
            ),
            self::scored(
                'q16',
                'When a clinician engages a client with a severe Opioid Use Disorder, current research suggests :',
                'A',
                'CBT is successfully used as an adjunct to Medication-Assisted Treatment'
            ),
            [
                'id' => 'q17',
                'prompt' => 'On what date did you complete the training? (Today\'s date)',
                'type' => 'date',
                'scored' => false,
                'required' => true,
            ],
            [
                'id' => 'q18',
                'prompt' => 'I found this course useful for my needs or interests.',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q19',
                'prompt' => 'I found this course relevant for my practice.',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q20',
                'prompt' => 'The supporting materials (videos and teaching aids) for this course enhanced the content of the course.',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q21',
                'prompt' => 'If I had questions or concerns. Staff and administration was responsive to my needs.',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q22',
                'prompt' => 'I would recommend this course to others',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q23',
                'prompt' => 'I would recommend this clinical instructor (Richard Coleman) to others',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => $likert,
            ],
            [
                'id' => 'q24',
                'prompt' => 'Overall rating of the course:',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => [
                    'A' => 'Poor',
                    'B' => 'Fair',
                    'C' => 'Good',
                    'D' => 'Very good',
                    'E' => 'Excellent',
                ],
            ],
            [
                'id' => 'q25',
                'prompt' => 'Would you like to be informed of new trainings as they become available (be on our mailing list)?:',
                'type' => 'choice',
                'scored' => false,
                'required' => true,
                'choices' => [
                    'A' => 'Yes',
                    'B' => 'No',
                ],
            ],
            [
                'id' => 'q26',
                'prompt' => 'What other kinds of trainings would you find useful for your practice?',
                'type' => 'textarea',
                'scored' => false,
                'required' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function scored(string $id, string $prompt, string $correct, string $correctLabel): array
    {
        $choices = [];
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $choices[$letter] = $letter === $correct
                ? $correctLabel
                : "Choice {$letter} — replace with full SurveyMonkey option text";
        }

        return [
            'id' => $id,
            'prompt' => $prompt,
            'type' => 'choice',
            'scored' => true,
            'required' => true,
            'choices' => $choices,
            'correct' => $correct,
        ];
    }
}
