<?php

return [
    // AI Care stays disabled until a vetted provider, safety policy, and privacy review are ready.
    'enabled' => filter_var(env('AI_CARE_ENABLED', false), FILTER_VALIDATE_BOOL),
    'provider' => env('AI_CARE_PROVIDER', 'disabled'),
    'api_key' => env('AI_CARE_API_KEY'),
    'timeout_seconds' => (int) env('AI_CARE_TIMEOUT', 12),
    'rate_limit_per_minute' => (int) env('AI_CARE_RATE_LIMIT', 10),
    'prompt_template_version' => env('AI_CARE_PROMPT_VERSION', 'unconfigured'),
];
