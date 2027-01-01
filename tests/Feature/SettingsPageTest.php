<?php

namespace Tests\Feature;

use App\Models\AppLink;
use App\Services\SalonFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Page « Paramètres » unique : le salon une fois, puis une section par appli (celle-ci et les applis reliées). */
class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['apps.token' => 'jeton-apps', 'apps.self' => 'salon', 'apps.catalog.fidelite.url' => 'https://fid.test']);
    }

    private function salon()
    {
        $salon = app(SalonFactory::class)->create(['salon' => 'Barber Yacine', 'name' => 'Yacine', 'email' => 'y@test.dz', 'password' => 'password123', 'whatsapp' => '0555 12 34 56']);
        $salon->owner->forceFill(['locale' => 'fr'])->saveQuietly();

        return $salon->refresh();
    }

    public function test_page_partie_commune_puis_reglages_de_01salon_et_de_01fidelite(): void
    {
        $salon = $this->salon();
        AppLink::create(['user_id' => $salon->owner->id, 'app' => 'fidelite', 'account_id' => 5, 'name' => 'Barber Yacine']);
        Http::fake(['fid.test/api/apps/settings' => Http::response(['sections' => [
            ['id' => 'carte', 'title' => 'Carte de fidélité', 'fields' => [['name' => 'color', 'type' => 'color', 'label' => 'Couleur de la carte', 'value' => '#068fd9']]],
        ], 'plan' => ['name' => 'Pro', 'until' => '31/12/2027', 'expired' => false, 'days_left' => 360]])]);

        $this->actingAs($salon->owner)->get(route('settings.edit'))->assertOk()
            ->assertSeeInOrder(['Mon commerce', '01Fidélité', 'Carte de fidélité', '01Salon', 'Fonctionnement', 'Horaires'])
            ->assertDontSee('Clé de liaison'); // déjà relié par « Mes applications »
    }

    public function test_partie_commune_puis_sections_de_01salon(): void
    {
        $salon = $this->salon();
        $this->actingAs($salon->owner)->put(route('settings.update'), ['name' => 'Barber Yacine 2', 'whatsapp' => '0770 11 22 33'])->assertRedirect(route('settings.edit').'#commerce');
        $this->assertSame('Barber Yacine 2', $salon->fresh()->name);

        $this->from(route('settings.edit'))->put(route('apps.settings', ['salon', 'fonctionnement']), [
            '_section' => 'salon-fonctionnement', 'mode' => 'both', 'avg_minutes' => 25, 'notify_before' => 2, 'slot_minutes' => 15, 'days_ahead' => 10, 'min_notice' => 30, 'default_locale' => 'fr', 'color' => '#112233',
        ])->assertRedirect(route('settings.edit').'#salon-fonctionnement');
        $salon->refresh();
        $this->assertSame('both', $salon->mode);
        $this->assertSame(25, $salon->avg_minutes);

        $this->put(route('apps.settings', ['salon', 'horaires']), ['hours' => [1 => ['open' => 1, 'ranges' => [['09:00', '12:00'], ['14:00', '18:00']]]]])->assertRedirect();
        $this->assertSame([['09:00', '12:00'], ['14:00', '18:00']], $salon->fresh()->weekHours()['1']);
        $this->assertSame([], $salon->fresh()->weekHours()['2']);

        $this->from(route('settings.edit'))->put(route('apps.settings', ['salon', 'horaires']), ['hours' => [1 => ['open' => 1, 'ranges' => [['12:00', '09:00']]]]])
            ->assertSessionHasErrors('hours', null, 'settings_salon_horaires');
    }

    public function test_api_reglages_pour_01fidelite(): void
    {
        $salon = $this->salon();
        AppLink::create(['user_id' => $salon->owner->id, 'app' => 'fidelite', 'account_id' => 5]);
        $ids = ['from' => 'fidelite', 'from_account_id' => 5, 'account_id' => $salon->id, 'locale' => 'fr'];

        $this->withToken('jeton-apps')->postJson('/api/apps/settings', $ids)->assertOk()
            ->assertJsonPath('sections.0.id', 'fonctionnement')->assertJsonPath('sections.1.id', 'horaires');
        $this->withToken('jeton-apps')->postJson('/api/apps/settings/save', $ids + ['section' => 'fonctionnement', 'values' => [
            'mode' => 'queue', 'avg_minutes' => 30, 'notify_before' => 1, 'slot_minutes' => 20, 'days_ahead' => 7, 'min_notice' => 0, 'default_locale' => 'ar', 'color' => '#000000',
        ]])->assertOk();
        $this->assertSame('queue', $salon->fresh()->mode);
        $this->withToken('jeton-apps')->postJson('/api/apps/settings/save', $ids + ['section' => 'fonctionnement', 'values' => ['mode' => 'x']])->assertStatus(422)->assertJsonValidationErrors('mode');
        $this->withToken('jeton-apps')->postJson('/api/apps/settings', ['account_id' => 999] + $ids)->assertForbidden();
    }
}
