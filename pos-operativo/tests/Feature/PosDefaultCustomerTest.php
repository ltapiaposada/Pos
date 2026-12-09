<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosDefaultCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_preselects_the_final_consumer_customer(): void
    {
        $this->seed();
        $user = User::where('email', 'cashier@pos.test')->firstOrFail();
        $finalConsumer = Customer::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('document', Customer::FINAL_CONSUMER_DOCUMENT)
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertViewHas('defaultCustomerId', $finalConsumer->id)
            ->assertSee('defaultCustomerId', false);
    }

    public function test_pos_restores_the_final_consumer_when_it_was_removed(): void
    {
        $this->seed();
        $user = User::where('email', 'cashier@pos.test')->firstOrFail();
        Customer::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('document', Customer::FINAL_CONSUMER_DOCUMENT)
            ->firstOrFail()
            ->delete();

        $response = $this->actingAs($user)->get(route('pos.index'))->assertOk();

        $restored = Customer::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('document', Customer::FINAL_CONSUMER_DOCUMENT)
            ->firstOrFail();
        $this->assertTrue($restored->is_active);
        $response->assertViewHas('defaultCustomerId', $restored->id);
        $this->assertSame(1, Customer::withoutGlobalScopes()->withTrashed()
            ->where('company_id', $user->company_id)
            ->where('document', Customer::FINAL_CONSUMER_DOCUMENT)
            ->count());
    }
}
