<?php

use VanDmade\Cuztomisable\Http\Controllers\OrganizationController;
use VanDmade\Cuztomisable\Http\Controllers\SettingsController;
use VanDmade\Cuztomisable\Http\Controllers\TermsController;
use VanDmade\Cuztomisable\Http\Controllers\PermissionController;
use VanDmade\Cuztomisable\Http\Controllers\PushController;
use VanDmade\Cuztomisable\Http\Controllers\QuestionnaireController;
use VanDmade\Cuztomisable\Http\Controllers\RoleController;
use VanDmade\Cuztomisable\Http\Controllers\FormController;
use VanDmade\Cuztomisable\Http\Controllers\Users\AccessController;
use VanDmade\Cuztomisable\Http\Controllers\Users\PasswordController;
use VanDmade\Cuztomisable\Http\Controllers\Users\IpAddressController;
use VanDmade\Cuztomisable\Http\Controllers\Users\PhoneController;
use VanDmade\Cuztomisable\Http\Controllers\Users\AddressController;
use VanDmade\Cuztomisable\Http\Controllers\Authentication\RegistrationController;
use VanDmade\Cuztomisable\Http\Controllers\Authentication\LoginController;
use VanDmade\Cuztomisable\Http\Controllers\Users\UserController;
use VanDmade\Cuztomisable\Http\Controllers\Users\LogController;
use VanDmade\Cuztomisable\Http\Controllers\Authentication\MFAController;
use VanDmade\Cuztomisable\Http\Controllers\Authentication\SocialiteController;
use VanDmade\Cuztomisable\Http\Controllers\Authentication\PasswordController as RegistrationPasswordController;

Route::controller(SettingsController::class)->group(function() {
    Route::get('/'.ltrim(config('cuztomisable.app.settings_url', 'cuztomisable/settings'), '/'), 'all');
});
Route::controller(LoginController::class)->group(function() {
    Route::post('/login', 'login')
        ->middleware('throttler:login,ip,request=username');
    Route::post('/logout', 'logout');
});
Route::controller(SocialiteController::class)->group(function() {
    // Guest-accessible social login redirect/callback
    Route::get('/auth/{provider}/redirect', 'redirect')
        ->middleware('throttler:socialite.redirect,ip,params=provider');
    Route::get('/auth/{provider}/callback', 'callback')
        ->middleware('throttler:socialite.callback,ip,params=provider');
});
Route::controller(MFAController::class)->group(function() {
    Route::post('/login/mfa/{token}/send', 'send')
        ->middleware('throttler:mfa.send,ip,params=token');
    Route::get('/login/mfa/{token}/verify', 'verify')
        ->middleware('throttler:mfa.verify,ip,params=token');
    Route::post('/login/mfa/{token}', 'save')
        ->middleware('throttler:mfa.save,ip,params=token');
});
Route::controller(RegistrationPasswordController::class)->group(function() {
    Route::post('/password/forgot', 'forgot')
        ->middleware('throttler:passwords.forgot,ip,request=username');
    Route::get('/password/forgot/{token}/send', 'send')
        ->middleware('throttler:passwords.send,ip,params=token');
    Route::post('/password/forgot/{token}', 'save')
        ->middleware('throttler:passwords.reset,ip,params=token');
    Route::get('/password/forgot/{token}/verify/{code?}', 'verify')
        ->middleware('throttler:passwords.verify,ip,params=token');
});
Route::controller(RegistrationController::class)->group(function() {
    Route::get('/register/verify/{code}', 'verify')
        ->middleware('throttler:registration.verify,ip,params=code');
    Route::post('/register/{code?}', 'save')
        ->middleware('throttler:registration.save,ip,request=email,request=phone');
});
Route::controller(RegistrationPasswordController::class)->group(function() {
    Route::get('/lock/{user}/reset/{id}/{token}', 'lock');
});
Route::controller(UserController::class)->group(function() {
    Route::post('/refresh/token', 'refreshToken')
        ->middleware('throttler:users.refresh_token,ip');
});
Route::controller(TermsController::class)->group(function() {
    // Guest-accessible - e.g. a signup page linking to the current terms before an account exists
    Route::get('/terms/current', 'current');
});
Route::controller(SettingsController::class)->group(function() {
    // Guest-accessible when the config for that key marks it public (e.g. cookie_message) -
    // the controller itself checks auth/permission for anything not marked public.
    Route::get('/settings/{key}', 'get');
});
Route::controller(FormController::class)->group(function() {
    // Guest-accessible - lets someone save their in-progress registration/wizard form before
    // they have an account yet, so navigating away doesn't lose it. The controller itself
    // resolves the owner from Auth::id() (null for a guest, matching Form's own nullable
    // user_id), so this stays safe to expose without auth:sanctum here.
    Route::post('/form/{page}', 'save')
        ->middleware('throttler:form.save,ip,actor,params=page,request=current');
});
Route::group(['middleware' => ['auth:sanctum', 'require-current-terms']], function() {
    Route::controller(SettingsController::class)->group(function() {
        Route::patch('/settings/timezone', 'updateTimezone');
    });
    Route::controller(FormController::class)->group(function() {
        Route::get('/form/{page}', 'get')
            ->middleware('throttler:form.get,ip,actor,params=page');
    });
    Route::controller(AccessController::class)->group(function() {
        Route::get('/user/{id}/access', 'get')
            ->middleware('permission:view-user-roles-permissions|manage-user-roles-permissions');
        Route::post('/user/{id}/access', 'save')
            ->middleware(['permission:manage-user-roles-permissions', 'throttler:access.save,actor,params=id']);
    });
    Route::controller(UserController::class)->group(function() {
        Route::get('/me', 'get');
        Route::get('/refresh', 'refresh')
            ->middleware('throttler:users.refresh,ip,actor');
        Route::middleware(['permission:view-users|manage-users'])->group(function() {
            Route::get('/list/users', 'list');
            Route::get('/users', 'table');
            Route::get('/user/{id}', 'get');
        });
        // Route for specifically altering your own account
        Route::post('/profile', 'save')
            ->middleware('throttler:users.save,ip,actor,params=id')
            ->name('profile');
        Route::patch('/mfa', 'toggleMfa')
            ->middleware('throttler:users.toggle_mfa,actor,params=id')
            ->name('toggle.mfa');
        Route::middleware(['permission:manage-users'])->group(function() {
            Route::post('/user/{id?}', 'save')
                ->middleware('throttler:users.save,ip,actor,params=id')
                ->name('users.update');
            Route::delete('/user/{id}', 'toggleDelete')
                ->middleware('throttler:users.toggle_delete,actor,params=id');
            Route::patch('/user/{id}/locked', 'toggleLocked')
                ->middleware('throttler:users.toggle_locked,actor,params=id');
            Route::patch('/user/{id}/attempts', 'resetAttempts')
                ->middleware('throttler:users.reset_attempts,actor,params=id');
            Route::post('/user/{id}/verify/email', 'resendEmailVerification')
                ->middleware('throttler:users.resend_verification,actor,params=id');
            Route::post('/user/{id}/verify/phone', 'resendPhoneVerification')
                ->middleware('throttler:users.resend_verification,actor,params=id');
            Route::patch('/user/{id}/emails', 'enableEmails')
                ->middleware('throttler:users.enable_emails,actor,params=id');
            Route::patch('/user/{id}/messages', 'enablePhoneMessages')
                ->middleware('throttler:users.enable_messages,actor,params=id');
        });
        Route::patch('/user/{id}/mfa', 'toggleMfa')
            ->middleware(['permission:toggle-user-mfa', 'throttler:users.toggle_mfa,actor,params=id']);
    });
    Route::controller(LogController::class)
        ->middleware(['permission:manage-users'])
        ->group(function() {
            Route::get('/user/{id}/logs/user', 'userLogs');
            Route::get('/user/{id}/logs/email', 'emailLogs');
            Route::get('/user/{id}/logs/text', 'textLogs');
        });
    Route::get('/logs/error', [LogController::class, 'errorLogs'])
        ->middleware(['permission:view-logs']);
    Route::patch('/logs/error/{id}/close', [LogController::class, 'closeErrors'])
        ->middleware(['permission:view-logs']);
    Route::middleware(['permission:invite-users'])->group(function() {
        Route::controller(RegistrationController::class)->group(function() {
            Route::get('/invites', 'table');
            Route::post('/invite', 'invite')
                ->middleware('throttler:registration.invite,ip,request=email,request=phone');
            // withTrashed() - toggleDelete needs to find already-deleted registrations too, to restore them
            Route::delete('/invite/{registration}', 'toggleDelete')->withTrashed();
            Route::post('/invite/{registration}/send', 'send')
                ->middleware('throttler:registration.send,ip,params=registration');
        });
    });
    Route::controller(PasswordController::class)->group(function() {
        Route::post('/user/change/password', 'change')
            ->middleware('throttler:user_passwords.change,ip,actor');
        Route::post('/user/{id}/send/password', 'send')
            ->middleware(['permission:reset-user-passwords', 'throttler:user_passwords.send,actor,params=id']);
    });
    Route::controller(IpAddressController::class)->group(function() {
        Route::get('/ip/{id}', 'get');
        Route::get('/user/{id}/ips', 'table');
        Route::patch('/ip/{id}', 'save')
            ->middleware('throttler:ip_addresses.save,actor,params=id');
        Route::middleware(['permission:clear-user-logins'])->group(function() {
            Route::delete('/ip/{id}/forget', 'forget')
                ->middleware('throttler:ip_addresses.forget,actor,params=id');
            Route::delete('/ip/{id}', 'toggleDelete')
                ->middleware('throttler:ip_addresses.toggle_delete,actor,params=id');
        });
    });
    Route::controller(PhoneController::class)->group(function() {
        Route::get('/phone/{id}', 'get');
        Route::get('/phones', 'table');
        Route::get('/user/{id}/phones', 'table');
        Route::post('/phone/{id?}', 'save')
            ->middleware('throttler:phones.save,actor,params=id');
        Route::patch('/phone/{id}/default', 'makeDefault')
            ->middleware('throttler:phones.default,actor,params=id');
        Route::delete('/phone/{id}', 'toggleDelete')
            ->middleware('throttler:phones.toggle_delete,actor,params=id');
    });
    Route::controller(AddressController::class)->group(function() {
        Route::get('/address/{id}', 'get');
        Route::get('/addresses', 'table');
        Route::get('/user/{id}/addresses', 'table');
        Route::post('/address/{id?}', 'save')
            ->middleware('throttler:addresses.save,actor,params=id');
        Route::patch('/address/{id}/default', 'makeDefault')
            ->middleware('throttler:addresses.default,actor,params=id');
        Route::delete('/address/{id}', 'toggleDelete')
            ->middleware('throttler:addresses.toggle_delete,actor,params=id');
    });
    // Sign-up questionnaire - see docs/13-questionnaire.md
    Route::controller(QuestionnaireController::class)->group(function() {
        Route::get('/questionnaire', 'show');
        Route::get('/questionnaire/{key}/options', 'options')
            ->middleware('throttler:questionnaire.options,actor');
        Route::post('/questionnaire', 'save')
            ->middleware('throttler:questionnaire.save,actor');
        // Managing the questions - admin area
        Route::middleware(['permission:manage-questionnaire'])->group(function() {
            Route::get('/questionnaire/questions', 'adminList');
            Route::get('/questionnaire/answers', 'adminAnswers');
            Route::post('/questionnaire/questions/order', 'adminReorder');
            Route::get('/questionnaire/question/{id}', 'adminGet');
            Route::post('/questionnaire/question/{id?}', 'adminSave');
            Route::delete('/questionnaire/question/{id}', 'adminDelete');
        });
    });
    // Push notifications - see docs/14-push-notifications.md
    Route::controller(PushController::class)->group(function() {
        Route::get('/push', 'show');
        Route::post('/push/device', 'register')
            ->middleware('throttler:push.device,actor');
        Route::delete('/push/device', 'forget')
            ->middleware('throttler:push.device,actor');
        Route::post('/push/preference', 'preference')
            ->middleware('throttler:push.preference,actor');
    });
    Route::controller(TermsController::class)->group(function() {
        Route::get('/terms/status', 'status');
        Route::post('/terms/accept', 'accept')
            ->middleware('throttler:terms.accept,actor');
        Route::middleware(['permission:manage-terms'])->group(function() {
            Route::get('/terms/acceptances', 'acceptances');
            Route::get('/terms', 'table');
            Route::post('/terms', 'save')
                ->middleware('throttler:terms.save,actor');
            Route::get('/terms/{id}', 'get');
            Route::patch('/terms/{id}/publish', 'publish')
                ->middleware('throttler:terms.publish,actor,params=id');
        });
    });
    Route::controller(SettingsController::class)->group(function() {
        Route::get('/settings', 'list');
        // SettingsRequest::authorize() checks the permission configured for the given key -
        // any setting registered in cuztomisable.settings goes through this one route.
        Route::post('/settings', 'save')
            ->middleware('throttler:settings.save,actor');
    });
    Route::controller(OrganizationController::class)->group(function() {
        Route::get('/organizations', 'list');
        Route::get('/organizations/current', 'current');
        Route::patch('/organizations/{id}/switch', 'switch')
            ->middleware('throttler:organizations.switch,actor,params=id');
    });
    Route::controller(RoleController::class)->group(function() {
        Route::get('/list/roles', 'list');
    });
    Route::controller(PermissionController::class)->group(function() {
        Route::get('/list/permissions', 'list');
        Route::get('/list/role/{id}/permissions', 'list');
    });
    Route::middleware(['permission:manage-roles-permissions'])->group(function() {
        Route::controller(RoleController::class)->group(function() {
            Route::get('/role/{id}', 'get');
            Route::get('/roles', 'table');
            Route::post('/role/{id?}', 'save')
                ->middleware('throttler:roles.save,actor,params=id');
            Route::delete('/role/{id}', 'toggleDelete')
                ->middleware('throttler:roles.toggle_delete,actor,params=id');
            Route::delete('/role/{id}/permission/{permission}', 'removePermission')
                ->middleware('throttler:roles.remove_permission,actor,params=id,params=permission');
        });
        Route::controller(PermissionController::class)->group(function() {
            Route::get('/permission/{id}', 'get');
            Route::get('/permissions', 'table');
            Route::post('/permission/{id?}', 'save')
                ->middleware('throttler:permissions.save,actor,params=id');
            Route::delete('/permission/{id}', 'toggleDelete')
                ->middleware('throttler:permissions.toggle_delete,actor,params=id');
        });
    });
});
