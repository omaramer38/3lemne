<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Group Capacity & Abuse Protection Limits
    |--------------------------------------------------------------------------
    |
    | Caps the number of students inside a single group so concurrent quizzes
    | across multiple teachers do not overload shared hosting or VPS workers.
    | Also limits how many groups a teacher can create per subject.
    |
    */
    'max_students_per_group' => max(1, (int) env('MAX_STUDENTS_PER_GROUP', 100)),
    'max_groups_per_subject' => max(1, (int) env('MAX_GROUPS_PER_SUBJECT', 50)),
    'max_playlists_per_subject' => max(1, (int) env('MAX_PLAYLISTS_PER_SUBJECT', 100)),
];
