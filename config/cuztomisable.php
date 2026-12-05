<?php

use VanDmade\Cuztomisable\Models\Organizations\Organization;
use VanDmade\Cuztomisable\Http\Resources\UserResource;
use VanDmade\Cuztomisable\Sms\AwsSnsSmsProvider;

return [
    // SmsProviderInterface implementation used to send text messages.
    'sms_provider' => AwsSnsSmsProvider::class,
    // .env values are read here rather than with env() in the code - once `php artisan config:cache`
    // (or optimize) runs, env() returns null everywhere outside config files.
    // Address for admin notifications and the default admin login seeded by cuztomisable:install.
    'admin_email' => env('CUZTOMISABLE_ADMIN'),
    // Credentials for the AWS SNS text message provider.
    'aws' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    // API Resource classes used to shape outgoing JSON - override with a host app's own
    // subclass to include/exclude different fields, resolved via UserResource::forUser().
    'resources' => [
        'user' => UserResource::class,
    ],
    'app' => [
        // The route authenticated users land on after login or when they visit a guest-only
        // page (e.g. /login) while already authenticated.
        'home' => env('APP_HOME', '/portal'),
        // Public endpoint the frontend boots its settings from. The JS side reads the same value
        // through VITE_CUZTOMISABLE_SETTINGS="${CUZTOMISABLE_SETTINGS}" in the host .env.
        'settings_url' => env('CUZTOMISABLE_SETTINGS', 'cuztomisable/settings'),
        // User-agent checks for requests from mobile apps. Example UA: AppName/v1.0 (Android)
        'mobile_agent' => [
            // Require user-agent matching for X-App-Platform: mobile requests
            'enabled' => true,
            // Optional API key to validate mobile clients bypassing CSRF
            'api_key' => null,
            'api_key_header' => 'X-App-Key',
            // Allowed apps — name must match the UA string, min_version is optional
            'apps' => [
                ['name' => 'Mixing Maverick', 'min_version' => '1.0.0'],
                ['name' => 'Cuztomisable',    'min_version' => '1.0.0'],
            ],
            // Allowed platform labels in the UA string
            'platforms' => ['Android', 'iOS', 'Other'],
            // Log requests that fail agent validation (useful for debugging)
            'log_invalid' => false,
        ],
        // Sidebar/navbar links shown to authenticated users. Each entry supports:
        // route (Vue Router route name), path (fallback href), text (label), icon (Material Icons ligature)
        'navigation' => [],
    ],
    'login' => [
        // How users identify themselves on the login form. If both are false, username is used.
        'login_with' => [
            'email' => true,
            'phone' => false,
        ],
        // Whether usernames have to be unique. Set to false and anyone can share one ("Mv91" for any number of people) -
        // and IF this is set to false, usernames CANNOT be logged in with: each is stored as "{id}-{username}-{id}"
        // ("1-Mv91-1" for user 1) so the column stays unique, and a login with the plain username never matches it (the
        // login form turns a username away too). login_with must then have email or phone on. The model reads and
        // writes just the username (Models\Users\User::username()).
        'unique_usernames' => true,
        // Lets a user stay logged in across sessions. When true, session_length is ignored.
        'remember' => false,
        // Name of the cookie used to store the web auth token.
        'cookie_name' => 'api_token',
        // Only admins may sign in on the website; everyone else is turned away there (the mobile app is unaffected)
        'admins_only_on_web' => false,
        // Seconds before the session expires. Null for no limit.
        'session_length' => 900,
        'attempts' => [
            // Number of failed attempts before the account is restricted
            'total' => 5,
            // If true, the account is permanently locked until manually unlocked
            'locked' => false,
            // Seconds the account is restricted before login is allowed again (ignored if locked = true)
            'timer' => 300,
        ],
        // Require email/phone verification before allowing login.
        'verification' => [
            'email' => true,
            'phone' => false,
        ],
        'multi_factor_authentication' => [
            // Determines if the system allows users to set up and use MFA
            'allowed' => true,
            // Seconds before the user can resend the code
            'resend_after' => 60,
            // Regenerate the code each time it is resent
            'recreate_code_on_resend' => true,
            // Maximum allowed code attempts before invalidation
            'attempts' => [
                'max' => 5,
            ],
            // Channels the MFA code can be delivered through (email and/or phone)
            'send_via' => [
                'phone' => true,
                'email' => true,
            ],
        ],
    ],
    'account' => [
        // Passwords: see config/passwords.php, merged in here as account.passwords.
        'code' => [
            // Number of digits/characters in generated codes
            'length' => 6,
            // Seconds before a code expires
            'expires_in' => 300,
        ],
        // When true, new accounts are locked by default and need an admin to unlock them.
        'locked_by_default' => true,
        // Used for a new user's timezone when none is given at registration/creation.
        'default_timezone' => 'America/New_York',
        'registration' => [
            // Disable open registration (invite-only when true), per platform.
            // Identified via the X-App-Platform request header ('mobile' or otherwise treated as 'web').
            'disabled' => [
                'web' => false,
                'mobile' => false,
            ],
            // Length of the invitation/registration code
            'length' => 6,
            // Seconds before the registration code expires
            'expires_in' => 3600,
            // Maximum verification attempts before the code is invalidated
            'attempts' => [
                'max' => 5,
            ],
            // Send a notification to the administrator when a new user registers
            'send_notification' => true,
            // Seconds before the user can request another registration code
            'resend_after' => 300,
        ],
        // Address fields in the user registration/profile form. Set to false to hide entirely.
        'address' => [
            'required' => false,
            'address_two' => true,
            'address_three' => false,
        ],
        'administrator' => [
            'temporary_password' => [
                // Seconds before a temporary password expires
                'expires_in' => 300,
                // Seconds before an admin can issue another temporary password
                'resend_after' => 300,
            ],
        ],
        // Length of URL tokens (max 64).
        'token_length' => 16,
    ],
    'mobile' => [
        'refresh' => [
            // The token will be updated and returned anytime it is reset
            'reset_token' => false,
            // Total days the token will be usable without refresh.
            'expires_in' => 30,
        ],
    ],
    'notifications' => [
        // Email/text delivery settings live in config/email.php and config/text.php, merged in
        // here as notifications.emails / notifications.texts. To customize a template, publish
        // it (`php artisan vendor:publish --tag=cuztomisable-emails`) and edit the copy under
        // resources/views/vendor/cuztomisable - this section only holds delivery settings.
        // Sent when a user logs in from an unrecognised IP address
        'new_ip_address' => [
            'enabled' => true,
            // Which channel(s) this alert goes out on - independent toggles (not either/or),
            // since a security alert may legitimately warrant both at once.
            'send_via' => [
                'email' => true,
                'phone' => false,
            ],
            // Skip notification for recognised device fingerprints
            'skip_known_devices' => false,
            // CIDR ranges that skip new IP notifications
            'trusted_ip_ranges' => [],
        ],
        // Email address verification
        'email_verification' => [
            'enabled' => true,
        ],
        // Phone number verification
        'phone_verification' => [
            'enabled' => true,
        ],
        // Confirmation sent to the user after their password is reset
        'reset' => [
            'enabled' => true,
        ],
    ],
    'locations' => [
        // Default country that will be selected when filling out the form, set to null if you want them to choose.
        'default_country' => 'USA',
        /* List of all allowed countries and their states/provinces. If the states/provinces are left blank then that
         * dropdown will be removed. If you only have one option, then they will not be able to select a country and it
         * will be defaulted */
        'countries' => [
            [
                'value' => 'USA',
                'text' => 'United States',
                // Whether the city input should exist
                'city' => true,
                // List of all states / provinces to be displayed when a country is picked
                'states_or_provinces' => [
                    ['value' => 'AL', 'text' => 'Alabama'],
                    ['value' => 'AK', 'text' => 'Alaska'],
                    ['value' => 'AZ', 'text' => 'Arizona'],
                    ['value' => 'AR', 'text' => 'Arkansas'],
                    ['value' => 'CA', 'text' => 'California'],
                    ['value' => 'CO', 'text' => 'Colorado'],
                    ['value' => 'CT', 'text' => 'Connecticut'],
                    ['value' => 'DE', 'text' => 'Delaware'],
                    ['value' => 'DC', 'text' => 'District Of Columbia'],
                    ['value' => 'FL', 'text' => 'Florida'],
                    ['value' => 'GA', 'text' => 'Georgia'],
                    ['value' => 'HI', 'text' => 'Hawaii'],
                    ['value' => 'ID', 'text' => 'Idaho'],
                    ['value' => 'IL', 'text' => 'Illinois'],
                    ['value' => 'IN', 'text' => 'Indiana'],
                    ['value' => 'IA', 'text' => 'Iowa'],
                    ['value' => 'KS', 'text' => 'Kansas'],
                    ['value' => 'KY', 'text' => 'Kentucky'],
                    ['value' => 'LA', 'text' => 'Louisiana'],
                    ['value' => 'ME', 'text' => 'Maine'],
                    ['value' => 'MD', 'text' => 'Maryland'],
                    ['value' => 'MA', 'text' => 'Massachusetts'],
                    ['value' => 'MI', 'text' => 'Michigan'],
                    ['value' => 'MN', 'text' => 'Minnesota'],
                    ['value' => 'MS', 'text' => 'Mississippi'],
                    ['value' => 'MO', 'text' => 'Missouri'],
                    ['value' => 'MT', 'text' => 'Montana'],
                    ['value' => 'NE', 'text' => 'Nebraska'],
                    ['value' => 'NV', 'text' => 'Nevada'],
                    ['value' => 'NH', 'text' => 'New Hampshire'],
                    ['value' => 'NJ', 'text' => 'New Jersey'],
                    ['value' => 'NM', 'text' => 'New Mexico'],
                    ['value' => 'NY', 'text' => 'New York'],
                    ['value' => 'NC', 'text' => 'North Carolina'],
                    ['value' => 'ND', 'text' => 'North Dakota'],
                    ['value' => 'OH', 'text' => 'Ohio'],
                    ['value' => 'OK', 'text' => 'Oklahoma'],
                    ['value' => 'OR', 'text' => 'Oregon'],
                    ['value' => 'PA', 'text' => 'Pennsylvania'],
                    ['value' => 'RI', 'text' => 'Rhode Island'],
                    ['value' => 'SC', 'text' => 'South Carolina'],
                    ['value' => 'SD', 'text' => 'South Dakota'],
                    ['value' => 'TN', 'text' => 'Tennessee'],
                    ['value' => 'TX', 'text' => 'Texas'],
                    ['value' => 'UT', 'text' => 'Utah'],
                    ['value' => 'VT', 'text' => 'Vermont'],
                    ['value' => 'VA', 'text' => 'Virginia'],
                    ['value' => 'WA', 'text' => 'Washington'],
                    ['value' => 'WV', 'text' => 'West Virginia'],
                    ['value' => 'WI', 'text' => 'Wisconsin'],
                    ['value' => 'WY', 'text' => 'Wyoming'],
                ],
            ]
        ],
        'default_country_code' => 1,
        // List of allowed country codes and the country they belong to. The format will be used to replace X with digits
        'country_codes' => [
            ['text' => '(+1) USA', 'value' => 1, 'format' => '(XXX) XXX-XXXX', 'required_length' => 10],
            ['text' => '(+44) UK', 'value' => 44, 'format' => '(XX) XXXX-XXXX', 'required_length' => 10],
        ],
    ],
    'images' => [
        // Uploaded images are scaled down to this width (in pixels) before storage.
        'default_width' => 1200,
        // Starting WebP encoding quality (0-100), lowered in steps until it fits default_size.
        'default_quality' => 80,
        // Maximum encoded file size in bytes.
        'default_size' => 300 * 1024,
    ],
    // Response formatting (see Support\ResponseService)
    'respondify' => [
        // Debug code that will be returned when using the debug method
        'debugging_response_code' => 500,
        // Size of the debug code within the error
        'debug_code_size' => 6,
        'errors' => [
            // Determines if the errors should be logged
            'log' => false,
            // Default response code when an error occurs
            'code' => 500,
            // The model used for logging
            'model' => null,
            // Columns used to store the error information, if any are set to null, they will be placed within the parameters
            'columns' => [
                'message' => 'message',
                'line' => 'line',
                'file' => 'file',
                'code' => 'code',
                // If this is set to null, no additional information will be stored
                'parameters' => 'parameters',
            ],
            // Code that will output if there is a SQL error
            'sql_error_code' => 500,
        ],
    ],
    // Paginated table queries (see Services\TableService)
    'tablelify' => [
        // References whether the filtered total will need to be displayed along with the base query's total
        'filtered' => true,
        // Whether to return the next/previous page parameter in the table response
        'page_details' => true,
        // Max page size for any table request
        'max_size' => 100,
        'default' => [
            // Default page size, if for some reason the page size is not sent in
            'size' => 10,
            'order_by' => 'id',
            'order_direction' => 'desc',
        ],
    ],
    // Keys that are admin-editable settings (SettingsController::get()/save(), stored in the
    // settings table). Add a key here to make it manageable. Reading a value is always open;
    // saving is permission-gated via a `settings-{key}` slug or the manage-settings permission.
    'settings' => [
        'cookie_message',
    ],
    // Multi-tenancy - off by default. Users can still belong to organizations and switch
    // between them either way, but OrganizationScope only filters queries once enabled.
    'organizations' => [
        'enabled' => false,
        // The Organization model class - swap this if your app brings its own instead of
        // using the one Cuztomisable ships by default.
        'organization_model' => Organization::class,
    ],
    // Social login - filled in from config/social.php by the service provider.
    'social' => [],
    // Terms & conditions acceptance is off by default - flip 'enabled' to true to require it.
    // Currently set to true so the acceptance flow can be tested; set back to false before shipping.
    'terms' => [
        'enabled' => true,
    ],
];
