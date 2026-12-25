<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class PaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $email): User
    {
        $user = User::create(['name' => 'Merchant', 'email' => $email, 'password' => 'test-password']);
        Business::forUser($user);

        return $user;
    }

    public function test_merchant_can_create_and_pause_a_payment_link(): void
    {
        $owner = $this->owner('owner@example.test');
        $this->actingAs($owner)->post(route('app.payment-links.store'), [
            'title' => 'Invoice',
            'amount_type' => 'fixed',
            'amount' => 125.50,
        ])->assertRedirect(route('app.payment-links'));

        $link = $owner->business->paymentLinks()->firstOrFail();
        $this->assertSame(12550, $link->amount);
        $this->get(route('payment-link.show', $link->code))->assertOk();
        $this->post(route('app.payment-links.toggle', $link->id))->assertRedirect();
        $this->assertFalse($link->fresh()->active);
        $this->get(route('payment-link.show', $link->code))->assertOk()->assertSee('no longer active');
    }

    public function test_another_business_cannot_change_the_link(): void
    {
        $owner = $this->owner('owner@example.test');
        $other = $this->owner('other@example.test');
        $link = $owner->business->paymentLinks()->create([
            'code' => 'testlink', 'title' => 'Invoice', 'amount_type' => 'fixed', 'amount' => 100,
        ]);

        $this->actingAs($other)->post(route('app.payment-links.toggle', $link->id))->assertNotFound();
        $this->assertTrue($link->fresh()->active);
    }

    public function test_public_and_dashboard_documentation_render(): void
    {
        $this->get('/docs')->assertOk()->assertSee('Payment links');
        $this->actingAs($this->owner('docs@example.test'))
            ->get(route('app.docs'))->assertOk()->assertSee('Payment links');
    }
}
