<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace Global Configuration
    |--------------------------------------------------------------------------
    |
    | Configurable delay thresholds and business rule parameters as required
    | by the UAS project rubric and group scenario definitions.
    |
    */

    'default_group_scenario' => env('CARGOTRACE_GROUP_SCENARIO', 'A'), // 'A', 'B', 'C'

    'delay_threshold_hours' => [
        'scenario_a' => 12, // Group A (Southeast Asia -> Europe, threshold 12h)
        'scenario_b' => 18, // Group B (Asia -> North America, threshold 18h)
        'scenario_c' => 24, // Group C (Southeast Asia -> Australia, threshold 24h)
        'active' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 12),
    ],

    'delay_severity_levels' => [
        'low_max_hours' => 6,
        'medium_max_hours' => 24,
    ],

    'allowed_status_transitions' => [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT', 'CANCELLED'],
        'IN_TRANSIT' => ['DELIVERED', 'CANCELLED'],
        'DELIVERED' => [], // Terminal status: cannot revert
        'CANCELLED' => [], // Terminal status
    ],

    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_severities' => ['LOW', 'MEDIUM', 'HIGH'],
    'exception_statuses' => ['OPEN', 'INVESTIGATING', 'RESOLVED'],

    'cargo_types' => [
        'GENERAL',
        'PERISHABLE',
        'ELECTRONICS',
        'HAZMAT',
        'PHARMA',
        'AUTOMOTIVE',
    ],
];
