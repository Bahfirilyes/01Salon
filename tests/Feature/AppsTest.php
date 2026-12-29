<?php

namespace Tests\Feature;

use App\Models\AppLink;
use App\Models\User;
use App\Services\SalonFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AppsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['apps.token' => 'jeton-apps', 'apps.self' => 'salon', 'apps.catalog.fidelite.url' => 'https://fid.test', 'salon.fidelite_url' => 'https://fid.test']);
    }

    private function salon()
    {
        return app(SalonFactory::class)->create(['salon' => 'Barber Nour', 'name' => 'Nour', 'email' => 'nour@ex.dz', 'password' => 'motdepasse1', 'whatsapp' => '0555123466']);
    }

    public function test_activation_de_01fidelite_relie_la_carte(): void
    {
        $salon = $this->salon();
        Http::fake(['fid.test/api/apps/provision' => function ($req) use ($salon) {
            $this->assertSame('coiffeur', $req['extra']['activity']);
            $this->assertSame($salon->publicUrl(), $req['extra']['salon_url']);

            return Http::response(['account_id' => 3, 'name' => 'Barber Nour', 'url' => 'https://fid.test/sso/4?sig', 'extra' => ['fidelite_key' => 'fid_abc', 'fidelite_name' => 'Barber Nour', 'fidelite_join' => 'https://fid.test/c/barber-nour']], 201);
        }]);

        $this->actingAs($salon->owner)->get('/applications')->assertOk()->assertSee('01Fidélité');
        $this->actingAs($salon->owner)->post('/applications/fidelite/activer')->assertRedirect('https://fid.test/sso/4?sig');
        $salon->refresh();
        $this->assertTrue($salon->fideliteOn());
        $this->assertSame('https://fid.test/c/barber-nour', $salon->qrUrl());
        $this->assertSame(3, AppLink::where('app', 'fidelite')->value('account_id'));

        Http::fake(['fid.test/api/apps/sso' => Http::response(['url' => 'https://fid.test/sso/4?sig2'])]);
        $this->actingAs($salon->owner)->post('/applications/fidelite/ouvrir')->assertRedirect('https://fid.test/sso/4?sig2');
    }

    public function test_api_creation_depuis_01fidelite(): void
    {
        $res = $this->withToken('jeton-apps')->postJson('/api/apps/provision', [
            'from' => 'fidelite', 'account_id' => 8, 'name' => 'Lina', 'email' => 'lina@ex.dz', 'password_hash' => Hash::make('secret-fid'),
            'business' => 'Institut Lina', 'extra' => ['kind' => 'women', 'fidelite_key' => 'fid_xyz', 'fidelite_name' => 'Institut Lina', 'fidelite_join' => 'https://fid.test/c/lina'],
        ])->assertCreated()->assertJsonPath('extra.booking', true);

        $user = User::where('email', 'lina@ex.dz')->firstOrFail();
        $this->assertTrue(Hash::check('secret-fid', $user->password));
        $this->assertSame('booking', $user->salon->mode);
        $this->assertSame('fid_xyz', $user->salon->fidelite_key);
        $this->withToken('jeton-apps')->postJson('/api/apps/sso', ['from' => 'fidelite', 'from_account_id' => 8, 'account_id' => $res->json('account_id')])->assertOk();
    }

    public function test_liaison_par_cle_relie_aussi_les_applis(): void
    {
        $salon = $this->salon();
        Http::fake(['fid.test/api/salon/link' => Http::response(['name' => 'Barber Nour', 'join_url' => 'https://fid.test/c/nour', 'account_id' => 12])]);
        $this->actingAs($salon->owner)->post(route('settings.fidelite.link'), ['key' => 'fid_'.str_repeat('c', 40)])->assertRedirect();
        $this->assertSame(12, AppLink::where('app', 'fidelite')->value('account_id'));

        Http::fake(['fid.test/*' => Http::response(['ok' => true])]);
        $this->actingAs($salon->owner)->delete(route('settings.fidelite.unlink'))->assertRedirect();
        $this->assertSame(0, AppLink::count());
    }
}
