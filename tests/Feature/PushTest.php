<?php

namespace VanDmade\Cuztomisable\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use RuntimeException;
use VanDmade\Cuztomisable\Jobs\CheckPushReceipts;
use VanDmade\Cuztomisable\Jobs\SendPush;
use VanDmade\Cuztomisable\Middleware\EnsureValidMobileAgent;
use VanDmade\Cuztomisable\Middleware\RequireCsrfUnlessMobile;
use VanDmade\Cuztomisable\Models\Logs\Push as PushLog;
use VanDmade\Cuztomisable\Models\Push\Device;
use VanDmade\Cuztomisable\Services\PushService;
use VanDmade\Cuztomisable\Tests\Concerns\ActsAsAdmin;
use VanDmade\Cuztomisable\Tests\TestCase;

/**
 * Push notifications - registering phones, the switches, and sending through Expo (faked - nothing's really sent).
 */
class PushTest extends TestCase
{

    use ActsAsAdmin;

    private const TOKEN = 'ExponentPushToken[one]';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cuztomisable.push.enabled' => true,
            'cuztomisable.push.types' => [
                'turn' => ['group' => 'Games', 'title' => 'Your turn', 'description' => 'When something needs you'],
                'results' => ['title' => 'Results', 'default' => false],
            ],
        ]);
        // As the app calls it - otherwise these need a CSRF token
        $this->withoutMiddleware([
            RequireCsrfUnlessMobile::class,
            EnsureValidMobileAgent::class,
        ]);
    }

    // Expo's answer to a send, one ticket for each message
    protected function expo(array ...$tickets): void
    {
        Http::fake(['exp.host/*/send' => Http::response(['data' => $tickets])]);
    }

    protected function push(): PushService
    {
        return app(PushService::class);
    }

    public function test_a_phone_is_registered_and_belongs_to_whoever_signed_in_last(): void
    {
        $first = $this->actingAsUserWithout();
        $this->postJson('/api/push/device', ['token' => self::TOKEN, 'platform' => 'android'])->assertOk();
        $this->postJson('/api/push/device', ['token' => self::TOKEN, 'platform' => 'android'])->assertOk();
        $this->assertSame([$first->id], Device::pluck('user_id')->all());
        $second = $this->actingAsUserWithout();
        $this->postJson('/api/push/device', ['token' => self::TOKEN])->assertOk();
        $this->assertSame([$second->id], Device::pluck('user_id')->all());
        $this->postJson('/api/push/device', [])->assertUnprocessable();
        $this->postJson('/api/push/device', ['token' => 'x', 'platform' => 'windows'])->assertUnprocessable();
    }

    public function test_only_the_phones_own_user_can_forget_it(): void
    {
        $owner = $this->createUser();
        $this->push()->register($owner, self::TOKEN);
        $this->actingAsUserWithout();
        $this->deleteJson('/api/push/device', ['token' => self::TOKEN])->assertOk();
        $this->assertSame(1, Device::count());
        $this->push()->forget($owner, self::TOKEN);
        $this->assertSame(0, Device::count());
    }

    public function test_signing_in_is_needed(): void
    {
        $this->getJson('/api/push')->assertUnauthorized();
        $this->postJson('/api/push/device', ['token' => self::TOKEN])->assertUnauthorized();
    }

    public function test_the_switches_start_at_their_default_and_keep_what_is_picked(): void
    {
        $this->actingAsUserWithout();
        $this->getJson('/api/push')->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('types.0', ['key' => 'turn', 'group' => 'Games', 'title' => 'Your turn', 'description' => 'When something needs you', 'parent' => null, 'enabled' => true])
            ->assertJsonPath('types.1.group', null)
            ->assertJsonPath('types.1.enabled', false);
        $this->postJson('/api/push/preference', ['type' => 'turn', 'enabled' => false])->assertOk()->assertJsonPath('types.0.enabled', false);
        $this->postJson('/api/push/preference', ['type' => 'results', 'enabled' => true])->assertOk()->assertJsonPath('types.1.enabled', true);
        $this->postJson('/api/push/preference', ['type' => 'nope', 'enabled' => true])->assertNotFound();
    }

    public function test_one_is_queued_for_each_user_with_a_phone(): void
    {
        Queue::fake();
        [$one, $two, $none] = [$this->createUser(), $this->createUser(), $this->createUser()];
        $this->push()->register($one, self::TOKEN);
        $this->push()->register($one, 'ExponentPushToken[tablet]');
        $this->push()->register($two, 'ExponentPushToken[two]');
        $this->assertSame(2, $this->push()->send([$one, $two->id, $none, $one], 'Hi', 'There', 'turn'));
        Queue::assertPushed(SendPush::class, 2);
    }

    public function test_nothing_goes_out_when_it_is_off_or_the_type_is_unknown(): void
    {
        Queue::fake();
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        config(['cuztomisable.push.enabled' => false]);
        $this->assertSame(0, $this->push()->send($user, 'Hi', 'There'));
        Queue::assertNothingPushed();
        $this->expectException(InvalidArgumentException::class);
        $this->push()->send($user, 'Hi', 'There', 'nope');
    }

    public function test_it_is_sent_through_expo_logged_and_checked_on_later(): void
    {
        Queue::fake([CheckPushReceipts::class]);
        $this->expo(['status' => 'ok', 'id' => 'ticket-1']);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $this->push()->send($user, 'Your turn', 'Go on', 'turn', ['url' => '/challenge/1'], 3600);
        Http::assertSent(fn(Request $request) => $request->data()[0]['to'] === self::TOKEN
            && $request->data()[0]['title'] === 'Your turn'
            && $request->data()[0]['data'] === ['url' => '/challenge/1']
            && $request->data()[0]['ttl'] > 3500
            && !$request->hasHeader('Authorization'));
        $this->assertDatabaseHas('push_logs', ['user_id' => $user->id, 'type' => 'turn', 'status' => PushLog::SENT, 'ticket' => 'ticket-1']);
        Queue::assertPushed(CheckPushReceipts::class);
    }

    public function test_a_type_they_turned_off_is_not_sent(): void
    {
        $this->expo(['status' => 'ok', 'id' => 'ticket-1']);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $this->push()->setPreference($user, 'turn', false);
        $this->push()->send($user, 'Your turn', 'Go on', 'turn');
        // Off unless they turn it on
        $this->push()->send($user, 'Results', 'In', 'results');
        Http::assertNothingSent();
    }

    public function test_a_parent_switch_turns_off_everything_under_it(): void
    {
        Queue::fake([CheckPushReceipts::class]);
        $this->expo(['status' => 'ok', 'id' => 'ticket-1']);
        config(['cuztomisable.push.types.games' => ['title' => 'Games'], 'cuztomisable.push.types.turn.parent' => 'games']);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $this->push()->setPreference($user, 'games', false);
        $this->push()->send($user, 'Your turn', 'Go on', 'turn');
        Http::assertNothingSent();
        $this->push()->setPreference($user, 'games', true);
        $this->push()->send($user, 'Your turn', 'Go on', 'turn');
        Http::assertSentCount(1);
    }

    public function test_one_that_waited_too_long_in_the_queue_is_dropped(): void
    {
        $this->expo(['status' => 'ok', 'id' => 'ticket-1']);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $job = new SendPush($user->id, 'Your turn', 'Go on', 'turn', [], 60);
        $this->travel(2)->minutes();
        $job->handle($this->push());
        Http::assertNothingSent();
    }

    public function test_a_phone_that_cannot_be_reached_is_forgotten(): void
    {
        Queue::fake([CheckPushReceipts::class]);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $tablet = $this->push()->register($user, 'ExponentPushToken[tablet]');
        $this->expo(
            ['status' => 'error', 'message' => 'Not registered', 'details' => ['error' => 'DeviceNotRegistered']],
            ['status' => 'ok', 'id' => 'ticket-2'],
        );
        $this->push()->send($user, 'Hi', 'There');
        $this->assertSame([$tablet->id], Device::pluck('id')->all());
        $this->assertDatabaseHas('push_logs', ['status' => PushLog::FAILED, 'error' => 'Not registered']);
    }

    public function test_receipts_say_what_was_delivered(): void
    {
        $user = $this->createUser();
        $good = $this->push()->register($user, self::TOKEN);
        $gone = $this->push()->register($user, 'ExponentPushToken[gone]');
        foreach (['a' => $good, 'b' => $gone, 'c' => $good] as $ticket => $device) {
            PushLog::create(['user_id' => $user->id, 'push_device_id' => $device->id, 'title' => 'Hi', 'body' => 'There', 'status' => PushLog::SENT, 'ticket' => $ticket]);
        }
        Http::fake(['exp.host/*/getReceipts' => Http::response(['data' => [
            'a' => ['status' => 'ok'],
            'b' => ['status' => 'error', 'message' => 'Gone', 'details' => ['error' => 'DeviceNotRegistered']],
        ]])]);
        $this->push()->checkReceipts(['a' => $good->id, 'b' => $gone->id, 'c' => $good->id]);
        // No answer for the last - it stays as sent
        $this->assertSame(['a' => 'delivered', 'b' => 'failed', 'c' => 'sent'], PushLog::pluck('status', 'ticket')->all());
        $this->assertSame([$good->id], Device::pluck('id')->all());
    }

    public function test_expo_being_down_throws_so_the_job_is_tried_again(): void
    {
        Http::fake(['exp.host/*' => Http::response('', 503)]);
        $user = $this->createUser();
        $this->push()->register($user, self::TOKEN);
        $this->expectException(RuntimeException::class);
        $this->push()->deliver($user->id, 'Hi', 'There');
    }

}
