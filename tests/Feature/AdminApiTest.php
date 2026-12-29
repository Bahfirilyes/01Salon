<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Services\SalonFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.admin_api.token' => 'jeton-test']);
    }

    public function test_jeton_obligatoire(): void
    {
        $this->getJson('/api/admin/accounts')->assertUnauthorized();
        $this->withToken('faux')->getJson('/api/admin/meta')->assertUnauthorized();
    }

    public function test_contrat_commun_comptes(): void
    {
        $this->withToken('jeton-test')->getJson('/api/admin/meta')->assertOk()->assertJsonPath('product.key', 'salon');

        $res = $this->withToken('jeton-test')->postJson('/api/admin/accounts', [
            'account_name' => 'Barber Admin', 'kind' => 'men', 'name' => 'Nabil', 'email' => 'nabil@ex.dz', 'whatsapp' => '0555123400', 'plan' => 'pro', 'duration' => '12',
        ])->assertCreated()->assertJsonStructure(['account' => ['id', 'status', 'metrics'], 'credentials' => ['password']]);
        $id = $res->json('account.id');

        $this->withToken('jeton-test')->getJson('/api/admin/accounts?q=nabil@ex.dz')->assertOk()->assertJsonPath('data.0.owner.email', 'nabil@ex.dz');
        $this->withToken('jeton-test')->getJson("/api/admin/accounts/$id")->assertOk()->assertJsonPath('account.name', 'Barber Admin');
        $this->withToken('jeton-test')->putJson("/api/admin/accounts/$id", ['plan' => 'essentiel', 'expires_at' => null, 'is_active' => true])->assertOk()->assertJsonPath('account.plan', 'essentiel');

        $url = $this->withToken('jeton-test')->postJson("/api/admin/accounts/$id/impersonate", [])->assertOk()->json('url');
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue(session('impersonated'));

        $this->withToken('jeton-test')->deleteJson("/api/admin/accounts/$id", ['confirm' => 'barber-admin'])->assertOk();
        $this->assertSame(0, Salon::count());
    }

    public function test_reglages_formules(): void
    {
        app(SalonFactory::class)->create(['salon' => 'X', 'name' => 'Y', 'email' => 'x@ex.dz', 'password' => 'motdepasse1']);
        $this->withToken('jeton-test')->putJson('/api/admin/settings', ['plans' => ['essentiel' => ['name' => 'Essentiel', 'max_staff' => 3, 'fidelite' => true]]])->assertOk();
        $this->assertSame(3, config('salon.plans.essentiel.max_staff'));
        $this->assertTrue(config('salon.plans.essentiel.fidelite'));
    }
}
