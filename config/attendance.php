<?php

return [

    /*
    | Minutes after scheduled work_start before an employee is marked late.
    */
    'grace_minutes' => env('ATTENDANCE_GRACE_MINUTES', 15),

    /*
    | Fallback schedule used when an employee has no work_schedule_id and no
    | schedule is flagged is_default. Working days are ISO-8601 day numbers
    | (1 = Monday ... 7 = Sunday).
    */
    'default_working_days' => [1, 2, 3, 4, 5],
    'default_work_start' => '09:00',
    'default_work_end' => '17:00',

];
