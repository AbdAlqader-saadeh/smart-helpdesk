<?php

// Targets in calendar minutes per priority (business hours are not modelled yet).
return [
    'targets' => [
        'urgent' => ['response' => 60, 'resolution' => 8 * 60],
        'high' => ['response' => 4 * 60, 'resolution' => 24 * 60],
        'medium' => ['response' => 24 * 60, 'resolution' => 3 * 24 * 60],
        'low' => ['response' => 48 * 60, 'resolution' => 5 * 24 * 60],
    ],
];
