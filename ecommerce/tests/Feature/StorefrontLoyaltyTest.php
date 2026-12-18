<?php

namespace Tests\Feature;

use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StorefrontLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private AdministrativeTenant $tenant;

    private const CUSTOMER_UUID = '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f99';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->createAdministrativeSchema();
        $this->tenant = AdministrativeTenant::create([
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1d',
            'name' => 'Barbería de prueba',
            'status' => 'active',
        ]);
        $this->grantStorefrontAccess($this->tenant);
        $this->tenant->update(['domain' => 'localhost']);
        Storefront::create(['company_id' => $this->tenant->id, 'domain' => 'localhost']);
    }

    public function test_guests_see_the_configured_program_on_the_store_and_its_page(): void
    {
        $this->fakePos();

        $this->get('/')
            ->assertOk()
            ->assertSee('Cada 3 servicios, corte gratis')
            ->assertSee('Invita 2 amigos y gana barba gratis')
            ->assertSee('Mis estrellas');

        $this->get('/mis-estrellas')
            ->assertOk()
            ->assertSee('Ganas 1 estrella por cada servicio pagado: Corte de cabello.', false)
            ->assertSee('Cada estrella dura 90 días.')
            ->assertSee('El premio se puede usar durante 30 días.')
            ->assertSee('Tu amigo recibe en su primera compra: 10% en tu primer corte.')
            ->assertSee('Ingresa para ver tus estrellas')
            ->assertDontSee('Premios disponibles');
    }

    public function test_a_logged_in_customer_sees_stars_rewards_and_referrals(): void
    {
        $this->fakePos();

        $this->withSession(['ecommerce.contact.'.$this->tenant->id => [
            'external_customer_uuid' => self::CUSTOMER_UUID,
            'name' => 'Juan Fiel',
            'email' => 'juan@example.test',
        ]])->get('/mis-estrellas')
            ->assertOk()
            ->assertSee('2/3')
            ->assertSee('Te falta 1 estrella para ganar')
            ->assertSee('FID-ABC123')
            ->assertSee('Barba gratis')
            ->assertSee('Pedro')
            ->assertSee('Historial de referidos')
            ->assertSeeInOrder(['Laura', 'Cuenta para tu próximo premio', 'Premios disponibles', 'Historial de referidos', 'Pedro', 'Ya te dio un premio'])
            ->assertSee('Cuenta para tu próximo premio')
            ->assertSee('para tu próximo premio')
            ->assertSee('Tu enlace para invitar amigos')
            ->assertSee('http://localhost/registrate?ref=ABCD1234', false)
            ->assertSee('1/2')
            ->assertSee('Historial de premios')
            ->assertSee('Canjeado');
    }

    public function test_the_page_is_hidden_and_the_store_still_works_when_the_program_is_off_or_the_pos_fails(): void
    {
        Http::fake(fn (Request $request) => str_ends_with($request->url(), '/loyalty-program')
            ? Http::response(['stars' => null, 'referrals' => null])
            : Http::response(['products' => [], 'availability' => [], 'palette' => []]));

        $this->get('/mis-estrellas')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Mis estrellas');

        Cache::flush();
        Http::fake(['*' => Http::response(['message' => 'Error'], 500)]);
        $this->get('/')->assertOk()->assertDontSee('Ver mis estrellas');
    }

    public function test_an_invite_link_is_shown_on_signup_and_sent_to_the_pos(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();
            if (str_ends_with($url, '/referrals/ABCD1234')) {
                return Http::response(['referrer_name' => 'Juan', 'welcome' => '10% de descuento de bienvenida']);
            }
            if (str_contains($url, '/referrals/')) {
                return Http::response(['message' => 'No válido'], 404);
            }
            if (str_ends_with($url, '/contacts')) {
                $this->assertSame('ABCD1234', $request['referral_code']);

                return Http::response(['customer' => [
                    'external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f55',
                    'name' => 'Amiga Nueva', 'email' => 'amiga@example.test', 'phone' => null, 'address' => null,
                ]], 201);
            }

            return Http::response(['products' => [], 'availability' => [], 'palette' => [], 'stars' => null, 'referrals' => null]);
        });

        $this->get('/registrate?ref=ABCD1234')
            ->assertOk()
            ->assertSee('Juan te invitó.')
            ->assertSee('10% de descuento de bienvenida')
            ->assertSessionHas('ecommerce.referral.'.$this->tenant->id, 'ABCD1234');

        // El código se recuerda aunque el amigo vuelva al registro sin el enlace.
        $this->get('/registrate')->assertSee('Juan te invitó.');

        $this->post('/registrate', [
            'name' => 'Amiga Nueva', 'email' => 'amiga@example.test',
            'password' => 'compras-seguras', 'password_confirmation' => 'compras-seguras',
        ])->assertRedirect()->assertSessionMissing('ecommerce.referral.'.$this->tenant->id);

        $this->get('/registrate?ref=MALO0000')->assertOk()->assertDontSee('te invitó');
    }

    private function fakePos(): void
    {
        $program = [
            'stars' => [
                'required' => 3,
                'reward_title' => 'Corte gratis',
                'stars_validity_days' => 90,
                'reward_validity_days' => 30,
                'services' => ['Corte de cabello'],
                'all_services' => false,
            ],
            'referrals' => [
                'referrals_required' => 2,
                'referrer_reward_title' => 'Barba gratis',
                'referred_reward_title' => '10% en tu primer corte',
                'referral_validity_days' => 15,
                'reward_validity_days' => 30,
            ],
        ];

        Http::fake(function (Request $request) use ($program) {
            $url = $request->url();
            if (str_ends_with($url, '/loyalty-program')) {
                return Http::response($program);
            }
            if (str_ends_with($url, '/customers/'.self::CUSTOMER_UUID.'/loyalty')) {
                return Http::response([
                    'program' => $program,
                    'referral' => ['code' => 'ABCD1234', 'progress' => 1, 'required' => 2],
                    'stars' => 2,
                    'next_star_expiry' => '2027-03-16',
                    'rewards' => [
                        ['title' => 'Barba gratis', 'code' => 'FID-ABC123', 'source' => 'referrer', 'status' => 'available', 'expires_at' => '2027-01-15', 'redeemed_at' => null],
                        ['title' => 'Corte gratis', 'code' => 'FID-OLD001', 'source' => 'stars', 'status' => 'redeemed', 'expires_at' => '2027-01-15', 'redeemed_at' => '2026-12-16'],
                    ],
                    'referrals' => [
                        ['name' => 'Pedro', 'status' => 'completed', 'rewarded' => true, 'created_at' => '2026-12-16', 'expires_at' => '2026-12-31'],
                        ['name' => 'Laura', 'status' => 'completed', 'rewarded' => false, 'created_at' => '2026-12-17', 'expires_at' => '2027-01-01'],
                    ],
                ]);
            }

            return Http::response(['products' => [], 'availability' => [], 'palette' => []]);
        });
    }
}
