<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Ticket;
use App\Services\Queue;
use App\Services\SalonFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** La carte 01Fidélité affiche la file et les rendez-vous du salon (applis liées). */
class CardApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'fid_cle_de_liaison_de_test_0123456789abcdef';

    private function linkedSalon(): Salon
    {
        $salon = app(SalonFactory::class)->create([
            'salon' => 'Barber Yacine', 'name' => 'Yacine', 'email' => 'y@test.dz', 'password' => 'password123', 'whatsapp' => '0555 12 34 56',
        ]);
        $salon->forceFill([
            'mode' => 'both', 'queue_open' => true,
            'hours' => array_fill_keys(array_map('strval', range(0, 6)), [['00:00', '23:59']]),
            'fidelite_key' => self::KEY, 'fidelite_url' => 'https://fid.test/c/barber-yacine', 'fidelite_linked_at' => now(),
        ])->save();

        return $salon->fresh();
    }

    private function api(string $method, string $path, array $data = [])
    {
        return $this->withToken(self::KEY)->json($method, '/api/card/barber-yacine'.$path, $data);
    }

    public function test_cle_obligatoire(): void
    {
        $this->linkedSalon();
        $this->getJson('/api/card/barber-yacine')->assertUnauthorized();
        $this->withToken('mauvaise')->getJson('/api/card/barber-yacine')->assertUnauthorized();
    }

    public function test_etat_du_salon_puis_ticket_depuis_la_carte(): void
    {
        $salon = $this->linkedSalon();
        app(Queue::class)->take($salon, ['name' => 'Avant', 'phone' => '213661000000']);

        $this->api('GET', '?phone=0770112233')->assertOk()
            ->assertJsonPath('name', 'Barber Yacine')
            ->assertJsonPath('queue.accepts', true)
            ->assertJsonPath('queue.waiting', 1)
            ->assertJsonPath('ticket', null)
            ->assertJsonStructure(['booking' => ['services' => [['id', 'name', 'duration', 'price']], 'staff', 'days']]);

        $this->api('POST', '/ticket', ['name' => 'Amine', 'phone' => '0770112233', 'locale' => 'ar'])->assertOk()
            ->assertJsonPath('ticket.number', 2)
            ->assertJsonPath('ticket.ahead', 1);
        $ticket = Ticket::where('phone', '213770112233')->sole();
        $this->assertSame('card', $ticket->source);

        // deuxième appui : le même ticket
        $this->api('POST', '/ticket', ['name' => 'Amine', 'phone' => '0770112233'])->assertJsonPath('ticket.number', 2);
        $this->assertSame(1, Ticket::where('phone', '213770112233')->count());

        $this->api('POST', '/ticket/cancel', ['phone' => '0770112233'])->assertOk()->assertJsonPath('ticket', null);
        $this->assertSame('cancelled', $ticket->fresh()->status);
    }

    public function test_file_fermee(): void
    {
        $salon = $this->linkedSalon();
        $salon->forceFill(['queue_open' => false])->save();

        $this->api('GET', '?phone=0770112233')->assertJsonPath('queue.accepts', false);
        $this->api('POST', '/ticket', ['name' => 'Amine', 'phone' => '0770112233'])->assertStatus(409)->assertJsonPath('error', 'closed');
    }

    public function test_rendez_vous_depuis_la_carte(): void
    {
        $salon = $this->linkedSalon();
        $service = $salon->services()->where('active', true)->first();
        $date = today()->addDay()->toDateString();

        $slots = $this->api('GET', '/slots?'.http_build_query(['service' => $service->id, 'date' => $date]))->assertOk()->json('slots');
        $this->assertNotEmpty($slots);

        $this->api('POST', '/bookings', ['service' => $service->id, 'date' => $date, 'time' => $slots[0], 'name' => 'Amine', 'phone' => '0770112233'])->assertOk()
            ->assertJsonPath('bookings.0.time', $slots[0])
            ->assertJsonPath('bookings.0.cancellable', true);
        $booking = Booking::sole();
        $this->assertSame('card', $booking->source);

        // un autre numéro ne peut pas l'annuler
        $this->api('POST', "/bookings/{$booking->id}/cancel", ['phone' => '0661000000'])->assertNotFound();
        $this->api('POST', "/bookings/{$booking->id}/cancel", ['phone' => '0770112233'])->assertOk()->assertJsonCount(0, 'bookings');
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_notification_d_un_ticket_de_la_carte_envoyee_a_la_carte(): void
    {
        config(['salon.push.public_key' => 'pub', 'salon.push.private_key' => 'priv']);
        Http::fake(['*/api/salon/notify' => Http::response(['ok' => true])]);
        $salon = $this->linkedSalon();

        $this->api('POST', '/ticket', ['name' => 'Amine', 'phone' => '0770112233', 'locale' => 'ar']);
        app(Queue::class)->callNext($salon);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/salon/notify') && $r['phone'] === '213770112233'
            && $r->hasHeader('Authorization', 'Bearer '.self::KEY));
    }

    public function test_salon_relie_les_pages_client_menent_a_la_carte_unique(): void
    {
        $salon = $this->linkedSalon();
        $this->get(route('salon.show', $salon->slug))->assertRedirect('https://fid.test/c/barber-yacine');
        $this->get(route('booking.create', $salon->slug))->assertRedirect('https://fid.test/c/barber-yacine');
        $this->actingAs($salon->owner)->get(route('dashboard'))->assertSee('href="https://fid.test/c/barber-yacine"', false);
        $this->get(route('settings.edit'))->assertSee('data-copy="https://fid.test/c/barber-yacine"', false);

        // sans liaison : l'ancienne page du salon
        $salon->forceFill(['fidelite_key' => null, 'fidelite_url' => null, 'fidelite_linked_at' => null])->save();
        $this->get(route('salon.show', $salon->slug))->assertOk();
        $this->assertSame(route('salon.show', $salon->slug), $salon->fresh()->clientUrl());
    }
}
