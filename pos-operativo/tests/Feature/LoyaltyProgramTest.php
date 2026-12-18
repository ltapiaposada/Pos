<?php

namespace Tests\Feature;

use App\Models\CashRegisterSession;
use App\Models\CompanySubscription;
use App\Models\Customer;
use App\Models\CustomerReferral;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyStar;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReturnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyProgramTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $haircut;

    private Product $beard;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($this->user);
        CashRegisterSession::create([
            'branch_id' => $this->user->branch_id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_amount' => 0,
            'status' => 'open',
        ]);
        $this->haircut = $this->service('Corte clásico', 'SRV-CORTE', 20000);
        $this->beard = $this->service('Barba', 'SRV-BARBA', 10000);
        $this->customer = Customer::create(['name' => 'Cliente Fiel', 'document' => '1001', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);
        LoyaltySetting::forCompany($this->user->company_id)->update([
            'stars_enabled' => true,
            'stars_required' => 3,
            'star_reward_title' => 'Corte gratis',
            'star_reward_product_id' => $this->haircut->id,
            'stars_validity_days' => 90,
            'star_reward_validity_days' => 30,
            'qualifying_product_ids' => [$this->haircut->id],
            'referrals_enabled' => true,
            'referrer_reward_title' => 'Barba gratis',
            'referrer_reward_product_id' => $this->beard->id,
            'referred_reward_title' => '10% en su primer corte',
            'referral_validity_days' => 15,
            'referral_reward_validity_days' => 20,
        ]);
    }

    public function test_this_commerce_pos_never_gives_stars_even_if_they_were_enabled(): void
    {
        $this->sell($this->customer, [[$this->haircut, 5]]);

        $this->assertSame(0, LoyaltyStar::query()->count());
        $this->assertSame(0, LoyaltyReward::query()->where('source', 'stars')->count());
        $this->getJson(route('pos.customers.loyalty', $this->customer))->assertOk()->assertJsonPath('stars_enabled', false);
        $this->get(route('loyalty.settings.edit'))->assertOk()->assertDontSee('Estrellas por servicio');
    }

    public function test_final_consumer_does_not_earn_stars(): void
    {
        $finalConsumer = Customer::query()->where('document', Customer::FINAL_CONSUMER_DOCUMENT)->firstOrFail();

        $this->sell($finalConsumer, [[$this->haircut, 3]]);

        $this->assertSame(0, LoyaltyStar::query()->count());
    }

    public function test_the_referral_form_creates_the_friend_or_reuses_the_contact_by_phone(): void
    {
        $this->post(route('loyalty.referrals.store'), [
            'referrer_customer_id' => $this->customer->id,
            'referred_name' => 'Pedro Amigo',
            'referred_phone' => '3009998877',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $friend = Customer::query()->where('phone', '3009998877')->firstOrFail();
        $this->assertSame('Pedro Amigo', $friend->name);
        $this->assertSame($friend->id, CustomerReferral::query()->value('referred_customer_id'));

        $existing = Customer::create(['name' => 'Ana Existente', 'phone' => '3110001122', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);
        $this->post(route('loyalty.referrals.store'), [
            'referrer_customer_id' => $this->customer->id,
            'referred_name' => 'Ana',
            'referred_phone' => '3110001122',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Customer::query()->where('phone', '3110001122')->count());
        $this->assertTrue(CustomerReferral::query()->where('referred_customer_id', $existing->id)->exists());

        $this->post(route('loyalty.referrals.store'), ['referrer_customer_id' => $this->customer->id])
            ->assertSessionHasErrors('referred_name');

        $this->get(route('loyalty.index', ['tab' => 'referidos']))
            ->assertOk()
            ->assertSee('¿Cómo funciona?')
            ->assertSee('recomendó a')
            ->assertSee('Esperando su primera compra');
    }

    public function test_referral_rewards_the_referrer_after_the_first_paid_visit(): void
    {
        $newCustomer = Customer::create(['name' => 'Amigo Nuevo', 'document' => '2001', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);

        $this->post(route('loyalty.referrals.store'), [
            'referrer_customer_id' => $this->customer->id,
            'referred_customer_id' => $newCustomer->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $referral = CustomerReferral::query()->firstOrFail();
        $this->assertSame(CustomerReferral::STATUS_PENDING, $referral->status);
        $this->assertTrue($referral->expires_at->between(now()->addDays(14), now()->addDays(16)));
        $this->assertSame('10% en su primer corte', LoyaltyReward::query()->where('customer_id', $newCustomer->id)->value('title'));

        $this->sell($newCustomer, [[$this->beard, 1]]);

        $this->assertSame(CustomerReferral::STATUS_COMPLETED, $referral->fresh()->status);
        $referrerReward = LoyaltyReward::query()->where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertSame('Barba gratis', $referrerReward->title);
        $this->assertSame(LoyaltyReward::SOURCE_REFERRER, $referrerReward->source);
        $this->assertSame($this->beard->id, $referrerReward->product_id);
    }

    public function test_expired_referral_gives_no_reward_and_existing_customers_cannot_be_referred(): void
    {
        $newCustomer = Customer::create(['name' => 'Amigo Tardío', 'document' => '2002', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);
        $this->post(route('loyalty.referrals.store'), [
            'referrer_customer_id' => $this->customer->id,
            'referred_customer_id' => $newCustomer->id,
        ]);
        CustomerReferral::query()->update(['expires_at' => now()->subDay()]);

        $this->sell($newCustomer, [[$this->beard, 1]]);

        $this->assertSame(0, LoyaltyReward::query()->where('customer_id', $this->customer->id)->count());

        $this->sell($this->customer, [[$this->beard, 1]]);
        $this->post(route('loyalty.referrals.store'), [
            'referrer_customer_id' => $newCustomer->id,
            'referred_customer_id' => $this->customer->id,
        ])->assertSessionHasErrors('referred_customer_id');
    }

    public function test_settings_and_pages_are_available_to_the_administrator(): void
    {
        $this->put(route('loyalty.settings.update'), [
            'stars_enabled' => 1,
            'stars_required' => 8,
            'star_reward_title' => 'Barba gratis',
            'star_reward_product_id' => $this->beard->id,
            'stars_validity_days' => 120,
            'star_reward_validity_days' => '',
            'qualifying_product_ids' => [$this->haircut->id, $this->beard->id],
            'referrals_enabled' => 0,
            'referrer_reward_title' => 'Corte gratis',
            'referrals_required' => 3,
            'referred_discount_type' => 'percent',
            'referred_discount_value' => 15,
        ])->assertRedirect(route('loyalty.settings.edit'))->assertSessionHasNoErrors();

        $settings = LoyaltySetting::forCompany($this->user->company_id);
        $this->assertFalse($settings->referrals_enabled);
        $this->assertNull($settings->referred_reward_title);
        $this->assertSame(3, $settings->referrals_required);
        $this->assertSame('percent', $settings->referred_discount_type);
        $this->assertSame('15% de descuento de bienvenida', app(\App\Services\LoyaltyService::class)->referredRewardTitle($settings));

        $this->get(route('loyalty.index'))->assertOk()->assertSee('Referidos');
        $this->get(route('loyalty.index', ['tab' => 'premios']))->assertOk();
        $this->get(route('loyalty.index', ['tab' => 'referidos']))->assertOk();
        $this->get(route('loyalty.settings.edit'))->assertOk()->assertDontSee('Estrellas por servicio');
        $this->get(route('loyalty.customers.show', $this->customer))->assertOk();
    }

    public function test_customers_without_document_show_in_the_lists_and_new_settings_use_defaults(): void
    {
        // Cliente creado desde la tienda: sin documento.
        $storeCustomer = Customer::create(['name' => 'Cliente Tienda', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);
        $this->sell($storeCustomer, [[$this->haircut, 1]]);

        $this->get(route('loyalty.index', ['tab' => 'referidos']))->assertOk()
            ->assertSee('Cliente Tienda')
            ->assertDontSee(Customer::FINAL_CONSUMER_DOCUMENT);

        // Primera visita de una empresa sin configuración: la página abre con los valores por defecto.
        LoyaltySetting::withoutGlobalScopes()->where('company_id', $this->user->company_id)->delete();
        $this->get(route('loyalty.index'))->assertOk()->assertDontSee('estrellas el cliente gana');
    }

    public function test_store_api_exposes_the_program_and_the_customer_account_without_a_logged_in_user(): void
    {
        config()->set('integration.internal_token', 'test-token');
        $this->customer->update(['external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f99']);
        $this->sell($this->customer, [[$this->haircut, 2]]);
        $tenantUuid = \App\Models\Company::query()->whereKey($this->user->company_id)->value('tenant_uuid');
        auth()->logout();

        $this->getJson("/api/v1/tenants/{$tenantUuid}/loyalty-program")->assertUnauthorized();

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$tenantUuid}/loyalty-program")
            ->assertOk()
            ->assertJsonPath('stars', null)
            ->assertJsonPath('referrals.referrer_reward_title', 'Barba gratis');

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$tenantUuid}/customers/018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f99/loyalty")
            ->assertOk()
            ->assertJsonPath('program.stars', null)
            ->assertJsonPath('program.referrals.referrer_reward_title', 'Barba gratis');
    }

    public function test_cashier_cannot_manage_loyalty(): void
    {
        $this->actingAs(User::where('email', 'cashier@pos.test')->firstOrFail())
            ->get(route('loyalty.index'))
            ->assertForbidden();
    }

    private function service(string $name, string $sku, float $price): Product
    {
        return Product::create([
            'name' => $name,
            'sku' => $sku,
            'unit' => 'service',
            'product_type' => Product::TYPE_SERVICE,
            'cost_price' => 0,
            'sale_price' => $price,
            'is_active' => true,
            'is_visible_ecommerce' => false,
        ]);
    }

    private function issueStarReward(): LoyaltyReward
    {
        $this->sell($this->customer, [[$this->haircut, 3]]);

        return LoyaltyReward::query()->where('customer_id', $this->customer->id)->firstOrFail();
    }

    public function test_the_referrer_reward_needs_the_configured_number_of_friends_who_bought(): void
    {
        LoyaltySetting::forCompany($this->user->company_id)->update(['referrals_required' => 2]);
        $friends = collect(['Amigo Uno', 'Amigo Dos', 'Amigo Tres'])->map(fn (string $name, int $i) => Customer::create([
            'name' => $name, 'document' => '30'.$i, 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true,
        ]));
        $loyalty = app(\App\Services\LoyaltyService::class);
        $friends->each(fn (Customer $friend) => $loyalty->registerReferral($this->customer, $friend));
        $referrerRewards = fn () => LoyaltyReward::query()->where('customer_id', $this->customer->id)->where('source', LoyaltyReward::SOURCE_REFERRER)->count();

        $this->sell($friends[0], [[$this->beard, 1]]);
        $this->assertSame(0, $referrerRewards());
        $this->assertSame(1, $loyalty->pendingReferralsTowardsReward($this->customer));

        $this->sell($friends[1], [[$this->beard, 1]]);
        $this->assertSame(1, $referrerRewards());
        $this->assertSame(0, $loyalty->pendingReferralsTowardsReward($this->customer));

        $this->sell($friends[2], [[$this->beard, 1]]);
        $this->assertSame(1, $referrerRewards());
        $this->assertSame(1, $loyalty->pendingReferralsTowardsReward($this->customer));
    }

    public function test_the_friend_welcome_discount_is_taken_off_the_first_invoice(): void
    {
        LoyaltySetting::forCompany($this->user->company_id)->update([
            'referred_reward_title' => null,
            'referred_discount_type' => 'percent',
            'referred_discount_value' => 10,
        ]);
        $friend = Customer::create(['name' => 'Amigo Nuevo', 'document' => '2001', 'contact_type' => Customer::TYPE_PERSON, 'is_active' => true]);
        app(\App\Services\LoyaltyService::class)->registerReferral($this->customer, $friend);
        $welcome = LoyaltyReward::query()->where('customer_id', $friend->id)->firstOrFail();
        $this->assertSame('10% de descuento de bienvenida', $welcome->title);

        $summary = $this->getJson(route('pos.customers.loyalty', $friend))->assertOk()->json('rewards.0');
        $this->assertTrue($summary['auto_apply']);
        $this->assertSame('percent', $summary['discount_type']);

        $sale = $this->sell($friend, [[$this->beard, 1]], null, $welcome->id);

        $this->assertEqualsWithDelta((float) $this->beard->sale_price * 0.10, (float) $sale->discount_total, 0.01);
        $this->assertSame(LoyaltyReward::STATUS_REDEEMED, $welcome->fresh()->status);
    }

    public function test_the_cashier_can_mark_any_service_as_a_gift_and_reward_lines_are_gifts(): void
    {
        $this->post(route('pos.checkout'), [
            'branch_id' => $this->user->branch_id,
            'customer_id' => $this->customer->id,
            'items' => json_encode([
                ['product_id' => $this->haircut->id, 'quantity' => 1, 'unit_price' => (float) $this->haircut->sale_price, 'is_gift' => true],
                ['product_id' => $this->beard->id, 'quantity' => 1, 'unit_price' => (float) $this->beard->sale_price],
            ]),
            'payments' => json_encode([['method' => 'cash', 'amount' => 100000]]),
        ])->assertSessionHasNoErrors();

        $sale = Sale::query()->latest('id')->firstOrFail();
        $gift = $sale->items->firstWhere('product_id', $this->haircut->id);
        $this->assertTrue($gift->is_gift);
        $this->assertSame(0.0, (float) $gift->line_total);
        $this->assertFalse($sale->items->firstWhere('product_id', $this->beard->id)->is_gift);
        $this->assertSame(0, LoyaltyStar::query()->where('customer_id', $this->customer->id)->count(), 'Un regalo no suma estrellas.');


        $this->get(route('sales.ticket', $sale))->assertOk()->assertSee('Regalo');
    }

    public function test_a_store_signup_with_an_invite_link_is_recorded_as_a_referral(): void
    {
        config()->set('integration.internal_token', 'test-token');
        $tenantUuid = \App\Models\Company::query()->whereKey($this->user->company_id)->value('tenant_uuid');
        $this->customer->update(['external_customer_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f77']);
        $code = app(\App\Services\LoyaltyService::class)->ensureReferralCode($this->customer);
        auth()->logout();

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$tenantUuid}/referrals/{$code}")
            ->assertOk()
            ->assertJsonPath('referrer_name', strtok($this->customer->name, ' '));
        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$tenantUuid}/referrals/NOEXISTE")
            ->assertNotFound();

        $this->withHeader('X-Internal-Token', 'test-token')->postJson("/api/v1/tenants/{$tenantUuid}/contacts", [
            'name' => 'Amiga Web', 'email' => 'amiga@example.test', 'password' => 'clave-segura', 'referral_code' => strtolower($code),
        ])->assertCreated();

        $friend = Customer::withoutGlobalScopes()->where('email', 'amiga@example.test')->firstOrFail();
        $referral = CustomerReferral::withoutGlobalScopes()->where('referred_customer_id', $friend->id)->firstOrFail();
        $this->assertSame($this->customer->id, (int) $referral->referrer_customer_id);

        $this->withHeader('X-Internal-Token', 'test-token')->postJson("/api/v1/tenants/{$tenantUuid}/contacts", [
            'name' => 'Sin Enlace', 'email' => 'otra@example.test', 'password' => 'clave-segura', 'referral_code' => 'MALO1234',
        ])->assertCreated();

        $this->withHeader('X-Internal-Token', 'test-token')
            ->getJson("/api/v1/tenants/{$tenantUuid}/customers/018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f77/loyalty")
            ->assertOk()
            ->assertJsonPath('referral.code', $code)
            ->assertJsonPath('referral.required', 1);
    }

    private function postSale(Customer $customer, array $lines, array $payments, ?int $rewardId = null)
    {
        return $this->post(route('pos.checkout'), [
            'branch_id' => $this->user->branch_id,
            'customer_id' => $customer->id,
            'loyalty_reward_id' => $rewardId,
            'items' => json_encode(collect($lines)->map(fn (array $line) => [
                'product_id' => $line[0]->id,
                'quantity' => $line[1],
                'unit_price' => (float) $line[0]->sale_price,
            ])->all()),
            'payments' => json_encode($payments),
        ]);
    }

    private function sell(Customer $customer, array $lines, ?array $payments = null, ?int $rewardId = null): Sale
    {
        $total = collect($lines)->sum(fn (array $line) => (float) $line[0]->sale_price * $line[1]) * 1.19;
        $payments ??= [['method' => 'cash', 'amount' => round($total, 2)]];
        $before = Sale::query()->max('id') ?? 0;

        $this->postSale($customer, $lines, $payments, $rewardId)->assertSessionHasNoErrors();

        return Sale::query()->where('id', '>', $before)->latest('id')->firstOrFail();
    }
}
