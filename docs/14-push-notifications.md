# Push Notifications

Notifications on a user's phone, through Expo's free push service. The package looks after the phones, each user's
switches, sending, and checking what got through. The host app only says what to send, and when.

## How it fits together

| Piece | Where | What it holds |
|---|---|---|
| Settings | `config/push.php` → `cuztomisable.push` | On/off, the provider, the kinds of notification |
| Phones | `push_devices` table | One row per phone, for whoever signed in on it last |
| Switches | `push_preferences` table | The kinds a user's turned on or off - no row means the kind's default |
| What's been sent | `push_logs` table | One row per phone: `sent`, then `delivered` or `failed` |
| Sending | `Services\PushService` | `send()` queues a `SendPush` job for each user |
| The app | `@vandmade/cuztomisable` | `<PushNotifications />`, Settings > Notifications, `push.service.ts` |

## Sending one

```php
app(PushService::class)->send(
    $user,                              // a user, an id, or several of either
    'You have the torch',
    'Do half a mile, then pass it on.',
    type: 'turn',                       // a key of 'types' - leave it out for one nobody can turn off
    data: ['url' => '/challenge/64'],   // the screen it opens when tapped
    ttl: 3600,                          // seconds it's still worth getting for - dropped after that
);
```

It's safe to call for anyone: a user with no phone registered, or who's turned that kind off, gets nothing. Inside a
database transaction it waits for the commit. A queue worker has to be running.

To check it's all set up, send one to yourself:

```
php artisan cuztomisable:push you@example.com --url=/home
```

## Configuration

Create `config/cuztomisable/push.php` in the host app with the keys it changes:

```php
return [
    'enabled' => true,
    'types' => [
        'turn' => ['title' => 'push.turn.title', 'description' => 'push.turn.description'],
        'results' => ['title' => 'push.results.title', 'default' => false],
    ],
];
```

`title` and `description` are language keys (or plain text). A description can link to a page in the app: `[words](/path)`.
`group` (a language key or
text) is the heading it's shown under - keep a group's types together. `default` is whether it's on for someone who's never touched
the switch - on, unless it says otherwise. `parent` is another type's key: with that one's switch off, nothing under it is
sent, and the app greys out their switches.

To send through something other than Expo, write a `Push\PushProviderInterface` and set it as `provider`.

## API

All signed in:

| Route | Does |
|---|---|
| `GET /api/push` | Whether it's on, and each kind with the user's switch |
| `POST /api/push/device` | Registers this phone - `token`, `platform` (`ios` / `android`) |
| `DELETE /api/push/device` | Takes this phone off - `token` |
| `POST /api/push/preference` | Turns a kind on or off - `type`, `enabled` |

## Setting up the app

Push notifications don't work in Expo Go - the app needs its own build. Until it has one, everything here quietly does
nothing, and Settings > Notifications says they aren't available.

1. `npx expo install expo-notifications`, and add `'expo-notifications'` to `plugins` in the app config.
2. Set `push: { enabled: true }` in `createConfig()`, and put `<PushNotifications />` inside `<AuthProvider>`.
3. Re-export the settings screen as `app/(settings)/notifications.tsx` (`postinstall` does this for a new app).
4. Android: add the app to a Firebase project, put its `google-services.json` in the app and point
   `android.googleServicesFile` at it. Then give Expo a service account key (Firebase > Project settings > Service
   accounts) with `eas credentials`. That key is a secret - never commit it.
5. iPhone: needs a paid Apple Developer account. `eas build` sets up the key when it asks.
6. Make a new build.

The app never asks for permission by itself. Call `enablePush()` when there's a reason they'd say yes to; they can also
turn it on in Settings. Logging out takes the phone off the user's list.

## Phones that stop working

Expo says when a phone can't be reached any more (the app was deleted, or notifications were turned off) - either straight
away or when its receipt's checked 15 minutes later (`CheckPushReceipts`). Its row is deleted, and the app registers it
again if it's ever opened with notifications allowed.
