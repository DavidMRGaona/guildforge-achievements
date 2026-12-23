<?php

declare(strict_types=1);

return [
    'categories' => [
        'section' => 'Achievements',
        'earned' => [
            'label' => 'Achievements I earn',
            'description' => 'A notice when you earn an achievement. Those granted at the same time arrive together, in a single notice.',
        ],
        'announcements' => [
            'label' => 'Rare achievements of other people',
            'description' => 'Once a month, a summary of the achievements few people hold, or of those from challenges, earned the month before by the people whose profile you can see, if they want them announced.',
        ],
        'recognitions' => [
            'label' => 'Recognitions',
            'description' => 'When somebody you have played with recognizes something in you, and an invitation to recognize other people after your games and campaigns. Only you get them.',
        ],
    ],

    'recognitions' => [
        'received' => ':person has recognized you: ":type"',
        'received_anonymous' => 'You have been recognized: ":type"',
        'subject_type' => 'Recognition',
        'prompt_one' => 'Would you like to recognize somebody from ":title"?',
        'prompt_many' => 'Would you like to recognize somebody from your latest games?',
        'prompt_grouped' => 'Would you like to recognize somebody from your latest games?',
        'prompt_body' => 'You can do it until :date.',
    ],

    'earned' => [
        'one' => 'You have earned :name',
        'many' => 'You have earned :count achievements',
        'grouped' => 'You have earned new achievements',
    ],

    'announced' => [
        'one' => ':person earned :what in :month',
        'two' => ':first and :second earned :what in :month',
        'many' => ':first, :second and :count more earned :what in :month|:first, :second and :count more earned :what in :month',
        'person' => ':person: :achievements',
        'what' => [
            'rare' => 'a rare achievement|rare achievements',
            'challenge' => 'a challenge achievement|challenge achievements',
            'mixed' => 'rare and challenge achievements|rare and challenge achievements',
        ],
    ],

    'account' => [
        'announcements_off' => 'Achievement announcements are off right now: this cannot be changed.',
    ],

    'list' => [
        'and' => 'and',
        'more' => ':count more|:count more',
        'secrets' => 'a secret achievement|:count secret achievements',
    ],
];
