<?php

declare(strict_types=1);

// What a person reads in the copy of their data (#75) and the administration in the panel
return [
    'yes' => 'Yes',
    'no' => 'No',
    'none' => 'None',
    'month' => ':month :year',

    'kinds' => [
        'game_session' => 'Game',
        'campaign' => 'Campaign',
        'tournament' => 'Tournament',
        'event' => 'Event',
        'forum_post' => 'Forum post',
        'forum_discussion' => 'Forum discussion',
        'membership_year' => 'Year as an association member',
        'survey_response' => 'Survey response',
        'venue_booking' => 'Venue booking',
        'account' => 'Account on the website',
        'profile_completed' => 'Profile completed',
        'proposal' => 'Proposal',
        'other' => 'Other activity',
    ],

    'roles' => [
        'player' => 'Player',
        'director' => 'Game master',
        'organizer' => 'Organizer',
        'creator' => 'Creator',
        'attendee' => 'Attendee',
        'author' => 'Author',
        'respondent' => 'Respondent',
        'booker' => 'Booker',
        'member' => 'Association member',
        'proposer' => 'Proposer',
        'owner' => 'Owner',
        'other' => 'Other role',
    ],

    'sources' => [
        'rule' => 'By rule',
        'manual' => 'By hand',
        'bulk' => 'In bulk',
        'challenge' => 'By challenge',
        'member_challenge' => 'By challenge for association members',
        'other' => 'Other origin',
    ],

    'activity' => [
        'label' => 'Activity that counts towards achievements',
        'categories' => [
            'facts' => 'Activities you have taken part in, with your role, the date and your placement',
            'facts_purpose' => 'Working out your achievements, your points and the challenges. Other people only see totals.',
            'mentor' => 'Who ran each person\'s first game',
            'mentor_purpose' => 'Granting the Mentor achievement. The copy says how many people you have welcomed, but not who they are or who ran your first game, because that is other people\'s data.',
        ],
        'records' => [
            'mentor' => 'Mentor achievement',
            'first_game' => 'Your first game',
        ],
        'fields' => [
            'when' => 'Date',
            'role' => 'Role',
            'details' => 'Details',
            'placement' => 'Placement',
            'welcomed' => 'People you have welcomed',
            'first_game_reviewed' => 'Reviewed for the Mentor achievement of whoever ran it',
        ],
    ],

    'challenges' => [
        'label' => 'Challenges',
        'categories' => [
            'taking_part' => 'What you have contributed to each challenge, whether you counted as an association member and whether you are on its list',
            'taking_part_purpose' => 'Adding up the total of each challenge and giving the reward to whoever has contributed.',
            'managing' => 'The challenges you have created or closed',
            'managing_purpose' => 'Knowing who on the team has created or closed each challenge.',
        ],
        'records' => [
            'challenge' => 'Challenge ":name"',
        ],
        'fields' => [
            'contribution' => 'Your contribution',
            'last_contribution' => 'Last contribution',
            'member' => 'You counted as an association member',
            'listed' => 'On the list of those who completed it since',
            'created' => 'You created it',
            'closed' => 'You closed it',
        ],
    ],

    'grants' => [
        'label' => 'Achievements',
        'categories' => [
            'held' => 'The achievements you have and the notices waiting to go out',
            'held_purpose' => 'Showing your achievements, your points and your level. For the Mentor achievement the copy only gives the month, so as not to point to the newcomer.',
            'history' => 'The history of your achievements, with the reason the team wrote',
            'history_purpose' => 'Knowing what has been granted or revoked, when and why.',
            'team' => 'The achievements you have granted to other people or revoked from them',
            'team_purpose' => 'Knowing who on the team did each thing. The copy does not say to whom or why, because that is those people\'s data.',
        ],
        'records' => [
            'held' => 'Achievement ":name"',
            'history_granted' => 'History: you were granted ":name"',
            'history_revoked' => 'History: ":name" was revoked from you',
            'team_granted' => 'You granted ":name" to somebody',
            'team_revoked' => 'You revoked ":name" from somebody',
        ],
        'fields' => [
            'granted' => 'Earned',
            'when' => 'Date',
            'source' => 'Origin',
            'season' => 'Season',
            'reason' => 'Reason',
            'notice' => 'Notice',
        ],
        'notice' => [
            'waiting' => 'Waiting to be notified or announced',
            'silent' => 'Without a notice',
            'told' => 'With a notice',
        ],
    ],

    'preferences' => [
        'label' => 'Achievement preferences',
        'categories' => [
            'choices' => 'Whether you hide your achievements, which ones you feature and whether you appear on the leaderboard',
            'choices_purpose' => 'Showing your achievements the way you have chosen.',
            'announcing' => 'Whether you announce your rare achievements',
            'announcing_purpose' => 'Including you in the monthly summary, only if you turn it on.',
        ],
        'fields' => [
            'hidden' => 'You hide your achievements',
            'featured' => 'Featured',
            'announce_rare' => 'You announce your rare achievements',
            'in_leaderboard' => 'You appear on the leaderboard',
            'saved_at' => 'Last change',
        ],
    ],

    'recognitions' => [
        'label' => 'Recognitions',
        'categories' => [
            'recognitions' => 'The recognitions you have given and received, with their game or campaign',
            'recognitions_purpose' => 'Recognizing the good in those who play together. The copy does not say who gave them to you or whom you gave them to, and for the ones you received it only gives the month, because that is other people\'s data.',
            'prompts' => 'The games and campaigns for which you have been invited to recognize somebody',
            'prompts_purpose' => 'Not inviting you twice for the same one.',
        ],
        'records' => [
            'received' => 'You have received ":type"',
            'given' => 'You have given ":type"',
            'invitation' => 'Invitation to recognize somebody',
        ],
        'fields' => [
            'month' => 'Month',
            'when' => 'Date',
            'kind' => 'For',
        ],
    ],
];
