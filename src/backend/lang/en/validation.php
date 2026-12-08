<?php

// Merged over Laravel's built-in validation messages. The `phone` messages
// belong to App\Rules\InternationalPhoneNumber.
return [
    'phone' => [
        'missing_plus' => 'The :attribute number must start with + and the country code, e.g. +255 712 345 678.',
        'not_a_number' => 'The :attribute number must be a + followed by digits, e.g. +255 712 345 678.',
        'unknown_country_code' => 'The :attribute number does not start with a known country code, e.g. +255 for Tanzania.',
        'too_short' => 'The :attribute number is too short for a +:code number, e.g. :example.',
        'too_long' => 'The :attribute number is too long for a +:code number, e.g. :example.',
        'invalid_length' => 'The :attribute number has the wrong number of digits for a +:code number, e.g. :example.',
        'invalid' => 'The :attribute number is not a valid +:code number. Check the digits after +:code, e.g. :example.',
    ],
];
