<?php

return [
    'unauthorized' => 'It looks like you\'ve wandered into a part of the site you don\'t have access to. Maybe it\'s top secret, maybe it\'s just above your pay grade — either way, no peeking!',
    'unauthenticated' => 'You need to be logged in to do that.',
    'invalid_user_agent' => 'Your browser is being a bit shy. Please try again with a more cooperative one.',
    'note_to_nosey' => 'All of these fields are validated in the server, these fields are just for ease of use within the GUI...',
    'server_broken' => 'Hang tight — we hit a snag. Try again shortly, and we\'ll be back on track.',
    'rate_limited' => 'Too many attempts. Please wait a bit before trying again.',
    'not_found' => 'We couldn\'t find what you were looking for.',
    'saved' => 'Saved.',
    'timezone' => [
        'updated' => 'Your timezone was updated.',
        'unchanged' => 'Your timezone is already up to date.',
    ],
    'form' => [
        'required' => 'This field is required.',
        'email' => 'This field must be an email address.',
        'exists' => 'The value entered doesn\'t match our requirements.',
        'in' => 'Please refresh and try again!',
        'boolean' => 'The value must be true or false.',
        'unique' => 'This field must be unique.',
        'string' => 'This field must be text.',
        'min' => 'This field is too short.',
        'max' => 'This field is too long.',
        'image' => 'Please upload a valid image file.',
        'mimes' => 'This file type isn\'t supported.',
        'profanity' => 'Please keep it clean - leave out the bad language.',
        'phone' => [
            'size' => 'Please enter a valid phone number.',
        ],
    ],
    'images' => [
        'default_width' => 1200,
        'default_quality' => 80,
        'default_size' => 300 * 1024, // 300KB
    ],
    // Middleware\Idempotent - a write sent again with the same Idempotency-Key
    'idempotency' => [
        'in_progress' => 'That request is still being worked on - try again in a moment.',
        'key_reused' => 'That Idempotency-Key was already used for a different request.',
        'invalid_key' => 'The Idempotency-Key is too long.',
    ],
];
