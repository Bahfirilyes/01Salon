<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Ticket;
use App\Services\SalonFactory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SalonTest extends TestCase
{
    use RefreshDatabase;

    private function salon(array $data = []): Salon
    {
        return app(SalonFactory::class)->create($data + [
            'salon' => 'Barber Yacine', 'name' => 'Yacine', 'email' => 'y@test.dz', 'password' => 'password123', 'whatsapp' => '0555 12 34 56',
        ]);
    }

    /** Ouvert tous les jours 09:00–19:00 (les tests ne dépendent pas du jour de la semaine). */
    private function openEveryDay(Salon $salon): void
    {
        $salon->forceFill(['hours' => array_fill_keys(array_map('strval', range(0, 6)), [['09:00', '19:00']])])->save();
    }

    public function test_inscription_cree_salon_prestations_et_coiffeur(): void
    {
        $this->post('/register', [
            'salon' => 'Salon Lina', 'kind' => 'women', 'name' => 'Lina', 'whatsapp' => '0661 00 11 22',
            'email' => 'lina@test.dz', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('settings.edit'));

        $salon = Salon::firstOrFail();
        $this->assertSame('booking', $salon->mode);
        $this->assertSame('213661001122', $salon->whatsapp);
        $this->assertCount(4, $salon->services);
        $this->assertCount(1, $salon->staff);
        $this->assertTrue($salon->expires_at->isFuture());
    }

    public function test_connexion_par_numero_whatsapp(): void
    {
        $this->salon();
        $this->post('/login', ['login' => '+213 555 12 34 56', 'password' => 'password123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_file_attente_ticket_position_appel_et_fin(): void
    {
        $salon = $this->salon();
        $salon->forceFill(['queue_open' => true])->save();

        $this->post(route('ticket.store', $salon->slug), ['name' => 'Amine', 'phone' => '0770 11 22 33'])->assertRedirect();
        $this->post(route('ticket.store', $salon->slug), ['name' => 'Karim', 'phone' => '0770 44 55 66'])->assertRedirect();
        // même téléphone : on retrouve son ticket, pas de doublon
        $this->post(route('ticket.store', $salon->slug), ['name' => 'Karim', 'phone' => '0770445566'])->assertRedirect();
        $this->assertSame(2, Ticket::count());

        $karim = Ticket::where('name', 'Karim')->first();
        $this->getJson(route('ticket.status', [$salon->slug, $karim->token]))->assertJson(['status' => 'waiting', 'ahead' => 1]);

        $this->actingAs($salon->owner)->post(route('queue.next'))->assertRedirect();
        $amine = Ticket::where('name', 'Amine')->first();
        $this->assertSame('called', $amine->status);
        $this->getJson(route('ticket.status', [$salon->slug, $karim->token]))->assertJson(['ahead' => 0]);

        $this->post(route('queue.update', [$amine, 'done']))->assertRedirect();
        $this->assertSame('done', $amine->fresh()->status);

        $this->get(route('dashboard'))->assertOk()->assertSee('Karim');
    }

    public function test_file_fermee_refuse_les_tickets_en_ligne(): void
    {
        $salon = $this->salon();
        $this->post(route('ticket.store', $salon->slug), ['name' => 'Amine', 'phone' => '0770 11 22 33'])->assertSessionHas('error');
        $this->assertSame(0, Ticket::count());
    }

    public function test_reservation_creneaux_et_double_reservation_refusee(): void
    {
        $salon = $this->salon();
        $this->openEveryDay($salon);
        $service = $salon->services()->first(); // 20 min
        $date = CarbonImmutable::tomorrow()->toDateString();

        $slots = $this->getJson(route('booking.slots', [$salon->slug, 'service' => $service->id, 'date' => $date]))->assertOk()->json('slots');
        $this->assertSame('09:00', $slots[0]);
        $this->assertContains('18:30', $slots);
        $this->assertNotContains('18:45', $slots); // 18:45 + 20 min dépasse 19:00

        $payload = ['service' => $service->id, 'date' => $date, 'time' => '10:00', 'name' => 'Sofiane', 'phone' => '0550 00 00 01'];
        $this->post(route('booking.store', $salon->slug), $payload)->assertRedirect();
        $booking = Booking::firstOrFail();
        $this->assertSame('213550000001', $booking->phone);
        $this->assertSame('10:20', $booking->ends_at->format('H:i'));

        // un seul coiffeur : 10:00 et 10:15 ne sont plus libres
        $slots = $this->getJson(route('booking.slots', [$salon->slug, 'service' => $service->id, 'date' => $date]))->json('slots');
        $this->assertNotContains('10:00', $slots);
        $this->assertNotContains('10:15', $slots);
        $this->assertContains('10:30', $slots);

        $this->post(route('booking.store', $salon->slug), ['name' => 'Autre', 'phone' => '0550 00 00 02'] + $payload)->assertSessionHasErrors('time');
        $this->assertSame(1, Booking::count());

        // deuxième coiffeur : le créneau redevient libre
        $salon->staff()->create(['name' => 'Walid']);
        $this->post(route('booking.store', $salon->slug), ['name' => 'Autre', 'phone' => '0550 00 00 02'] + $payload)->assertRedirect();
        $this->assertSame(2, Booking::count());
        $this->assertNotSame(Booking::first()->staff_id, Booking::latest('id')->first()->staff_id);
    }

    public function test_client_annule_son_rendez_vous(): void
    {
        $salon = $this->salon();
        $this->openEveryDay($salon);
        $service = $salon->services()->first();
        $this->post(route('booking.store', $salon->slug), ['service' => $service->id, 'date' => CarbonImmutable::tomorrow()->toDateString(), 'time' => '11:00', 'name' => 'Sofiane', 'phone' => '0550000001']);
        $booking = Booking::firstOrFail();

        $this->get($booking->url())->assertOk()->assertSee('11:00');
        $this->post(route('booking.cancel', [$salon->slug, $booking->token]))->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('client', $booking->fresh()->cancelled_by);
    }

    public function test_pages_client_et_espace_salon_s_affichent(): void
    {
        $salon = $this->salon();
        $salon->forceFill(['queue_open' => true])->save();
        $this->get($salon->publicUrl())->assertOk()->assertSee('Barber Yacine');
        $this->get(route('booking.create', $salon->slug))->assertOk();

        $this->actingAs($salon->owner);
        foreach (['dashboard', 'bookings.index', 'services.index', 'staff.index', 'settings.edit', 'settings.poster'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_liaison_fidelite_tampon_au_client_servi_et_qr_commun(): void
    {
        Http::fake([
            '*/api/salon/link' => Http::response(['name' => 'Barber Yacine', 'join_url' => 'https://fid.test/c/barber-yacine']),
            '*/api/salon/stamp' => Http::response(['stamps' => 3]),
        ]);
        $salon = $this->salon();
        $salon->forceFill(['queue_open' => true])->save();

        $this->actingAs($salon->owner)->post(route('settings.fidelite.link'), ['key' => str_repeat('k', 32)])->assertRedirect();
        $salon->refresh();
        $this->assertTrue($salon->fideliteOn());
        $this->assertSame('https://fid.test/c/barber-yacine', $salon->qrUrl());

        $ticket = app(\App\Services\Queue::class)->take($salon, ['name' => 'Amine', 'phone' => '213770112233']);
        $this->post(route('queue.update', [$ticket, 'done']));
        $this->assertNotNull($ticket->fresh()->stamped_at);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/salon/stamp') && $r['phone'] === '213770112233' && $r->hasHeader('Authorization', 'Bearer '.str_repeat('k', 32)));

        // formule Essentiel : la liaison reste active (décision du 29/12/2026)
        $salon->forceFill(['plan' => 'essentiel'])->save();
        $this->assertTrue($salon->fresh()->fideliteOn());

        $this->assertNotSame($salon->publicUrl(), $salon->fresh()->qrUrl());
    }

    public function test_un_salon_ne_touche_pas_aux_tickets_d_un_autre(): void
    {
        $a = $this->salon();
        $b = $this->salon(['salon' => 'Autre', 'email' => 'b@test.dz', 'whatsapp' => '0666 00 00 00']);
        $ticket = app(\App\Services\Queue::class)->take($b, ['name' => 'X', 'phone' => null]);

        $this->actingAs($a->owner)->post(route('queue.update', [$ticket, 'done']))->assertNotFound();
        $this->assertSame('waiting', $ticket->fresh()->status);
    }

    public function test_abonnement_aux_notifications_salon_et_client(): void
    {
        $salon = $this->salon();
        $salon->forceFill(['queue_open' => true])->save();
        $sub = fn (string $e) => ['endpoint' => "https://fcm.googleapis.com/fcm/send/$e", 'keys' => ['p256dh' => str_repeat('p', 87), 'auth' => str_repeat('a', 22)]];

        // le salon dans son espace (bug du 29/12/2026 : subscriber_type absent de $fillable)
        $this->actingAs($salon->owner)->postJson(route('dashboard.push'), $sub('salon'))->assertSuccessful();
        $this->actingAs($salon->owner)->postJson(route('dashboard.push'), $sub('salon'))->assertSuccessful(); // pas de doublon
        $this->assertSame(1, $salon->owner->pushSubscriptions()->count());

        // le client qui attend son tour
        auth()->logout();
        $this->post(route('ticket.store', $salon->slug), ['name' => 'Amine', 'phone' => '0770 11 22 33']);
        $ticket = Ticket::sole();
        $this->postJson(route('ticket.push', [$salon->slug, $ticket->token]), $sub('client'))->assertSuccessful();
        $this->assertSame(1, $ticket->pushSubscriptions()->count());
    }
}
