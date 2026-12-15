<?php

use App\Jobs\SendKitchenPush;
use App\Livewire\Service\Kitchen;
use App\Livewire\Service\Waiter;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\KitchenTicket;
use App\Models\Product;
use App\Models\PushSubscription;
use App\Models\Room;
use App\Models\User;
use App\Services\PushNotifier;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

beforeEach(function () {
    config(['webpush.public_key' => 'cle-publique-test', 'webpush.private_key' => 'cle-privee-test']);

    $this->establishment = Establishment::factory()->create(['slug' => 'le-test']);
    $this->waiter = User::factory()->waiter()->of($this->establishment)->create(['name' => 'Sarah Serveuse']);
    $this->otherWaiter = User::factory()->waiter()->of($this->establishment)->create();
    $this->cook = User::factory()->kitchen()->of($this->establishment)->create();

    $category = Category::factory()->create(['establishment_id' => $this->establishment->id, 'sends_to_kitchen' => true]);
    $this->dish = Product::factory()->create(['establishment_id' => $this->establishment->id, 'category_id' => $category->id, 'name' => 'Poulet mayo']);
    $room = Room::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Terrasse']);
    $this->table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $room->id, 'name' => 'T3']);
});

function pushBody(string $context, string $endpoint = 'https://fcm.googleapis.com/fcm/send/appareil-1'): array
{
    return ['context' => $context, 'endpoint' => $endpoint, 'keys' => ['p256dh' => 'cle-p256dh', 'auth' => 'cle-auth'], 'contentEncoding' => 'aes128gcm'];
}

function subscribe(User $user, string $context, string $endpoint): PushSubscription
{
    return PushSubscription::create([
        'establishment_id' => $user->establishment_id, 'user_id' => $user->id, 'context' => $context,
        'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'cle-p256dh', 'auth_token' => 'cle-auth',
    ]);
}

/** Remplace le client Web Push et note les adresses visées. */
function fakeWebPush(array $expired = []): ArrayObject
{
    $sent = new ArrayObject;
    $mock = Mockery::mock(WebPush::class);
    $mock->shouldReceive('queueNotification')->andReturnUsing(function (Subscription $subscription, string $payload) use ($sent) {
        $sent[] = ['endpoint' => $subscription->getEndpoint(), 'payload' => json_decode($payload, true)];
    });
    $mock->shouldReceive('flush')->andReturnUsing(function () use ($sent, $expired) {
        foreach ($sent as $message) {
            $gone = in_array($message['endpoint'], $expired, true);
            yield new MessageSentReport(new Request('POST', $message['endpoint']), new Response($gone ? 410 : 201), ! $gone, $gone ? 'Gone' : 'OK');
        }
    });
    app()->instance(WebPush::class, $mock);

    return $sent;
}

test('un appareil s’abonne depuis son écran et passe à la personne suivante sur un appareil partagé', function () {
    $this->actingAs($this->waiter)->postJson(route('service.push.store'), pushBody('waiter'))->assertOk()->assertJson(['status' => 'on']);
    expect(PushSubscription::count())->toBe(1)->and(PushSubscription::first()->user_id)->toBe($this->waiter->id);

    $this->actingAs($this->otherWaiter)->postJson(route('service.push.store'), pushBody('waiter'))->assertOk();
    expect(PushSubscription::count())->toBe(1)->and(PushSubscription::first()->user_id)->toBe($this->otherWaiter->id);

    $this->deleteJson(route('service.push.destroy'), ['endpoint' => pushBody('waiter')['endpoint']])->assertOk();
    expect(PushSubscription::count())->toBe(0);
});

test('l’abonnement refuse un service inconnu, un écran non autorisé et l’absence de clés', function () {
    $this->actingAs($this->waiter);
    $this->postJson(route('service.push.store'), pushBody('waiter', 'https://evil.example.com/push'))->assertJsonValidationErrors('endpoint');
    $this->postJson(route('service.push.store'), pushBody('waiter', 'http://fcm.googleapis.com/fcm/send/x'))->assertJsonValidationErrors('endpoint');
    $this->postJson(route('service.push.store'), pushBody('kitchen'))->assertForbidden();

    config(['webpush.public_key' => null]);
    $this->postJson(route('service.push.store'), pushBody('waiter'))->assertNotFound();
    expect(PushSubscription::count())->toBe(0);
});

test('changer d’utilisateur coupe les notifications de cet appareil', function () {
    $this->actingAs($this->waiter)->postJson(route('service.push.store'), pushBody('waiter'))->assertOk();
    $this->post(route('service.leave'))->assertRedirect();
    expect(PushSubscription::count())->toBe(0);
});

test('envoyer, annoncer prêt ou refuser un bon déclenche une notification après la réponse', function () {
    Bus::fake();
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');
    $ticket = KitchenTicket::firstOrFail();
    Bus::assertDispatchedAfterResponse(SendKitchenPush::class, fn ($job) => $job->ticketId === $ticket->id && $job->event === SendKitchenPush::NEW);

    $this->actingAs($this->cook);
    Livewire::test(Kitchen::class)->call('ready', $ticket->id);
    Bus::assertDispatchedAfterResponse(SendKitchenPush::class, fn ($job) => $job->event === SendKitchenPush::READY);
});

test('un nouveau bon prévient la cuisine ; un bon prêt prévient seulement sa serveuse', function () {
    subscribe($this->cook, PushSubscription::KITCHEN, 'https://fcm.googleapis.com/fcm/send/cuisine');
    subscribe($this->waiter, PushSubscription::WAITER, 'https://web.push.apple.com/sarah');
    subscribe($this->otherWaiter, PushSubscription::WAITER, 'https://fcm.googleapis.com/fcm/send/autre');
    $outsider = Establishment::factory()->create();
    subscribe(User::factory()->kitchen()->of($outsider)->create(), PushSubscription::KITCHEN, 'https://fcm.googleapis.com/fcm/send/ailleurs');

    Bus::fake();
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('add', $this->dish->id)->call('send');
    $ticket = KitchenTicket::firstOrFail();

    $sent = fakeWebPush();
    expect(app(PushNotifier::class)->newTicket($ticket))->toBe(1);
    expect($sent[0]['endpoint'])->toBe('https://fcm.googleapis.com/fcm/send/cuisine')
        ->and($sent[0]['payload']['title'])->toBe('Nouveau bon · '.$ticket->reference())
        ->and($sent[0]['payload']['body'])->toContain('Table T3')->toContain('Sarah Serveuse')->toContain('2 articles')
        ->and($sent[0]['payload']['url'])->toBe(route('service.kitchen'));

    $sent = fakeWebPush();
    expect(app(PushNotifier::class)->ticketReady($ticket))->toBe(1);
    expect($sent)->toHaveCount(1)
        ->and($sent[0]['endpoint'])->toBe('https://web.push.apple.com/sarah')
        ->and($sent[0]['payload']['title'])->toBe($ticket->reference().' est prêt');
});

test('un abonnement expiré est supprimé et une erreur n’interrompt pas le service', function () {
    subscribe($this->cook, PushSubscription::KITCHEN, 'https://fcm.googleapis.com/fcm/send/expire');
    subscribe($this->cook, PushSubscription::KITCHEN, 'https://fcm.googleapis.com/fcm/send/actif');

    Bus::fake();
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');
    $ticket = KitchenTicket::firstOrFail();

    fakeWebPush(expired: ['https://fcm.googleapis.com/fcm/send/expire']);
    expect(app(PushNotifier::class)->newTicket($ticket))->toBe(1);
    expect(PushSubscription::pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/fcm/send/actif'])
        ->and(PushSubscription::first()->last_used_at)->not->toBeNull();

    $failing = Mockery::mock(WebPush::class);
    $failing->shouldReceive('queueNotification')->andThrow(new RuntimeException('réseau'));
    app()->instance(WebPush::class, $failing);
    expect(app(PushNotifier::class)->newTicket($ticket))->toBe(0);
});

test('la page cuisine propose les notifications seulement si les clés sont configurées', function () {
    $this->actingAs($this->cook)->get(route('service.kitchen'))->assertOk()
        ->assertSee('name="tuty-vapid"', false)->assertSee('Activer les notifications');

    config(['webpush.public_key' => null]);
    $this->get(route('service.kitchen'))->assertOk()->assertDontSee('name="tuty-vapid"', false);
});
