<?php

// Targets in minutes per priority. Counted 24/7, or only during an organization's
// business hours once an admin configures them (BusinessCalendar).
return [
    'targets' => [
        'urgent' => ['response' => 60, 'resolution' => 8 * 60],
        'high' => ['response' => 4 * 60, 'resolution' => 24 * 60],
        'medium' => ['response' => 24 * 60, 'resolution' => 3 * 24 * 60],
        'low' => ['response' => 48 * 60, 'resolution' => 5 * 24 * 60],
    ],
];
