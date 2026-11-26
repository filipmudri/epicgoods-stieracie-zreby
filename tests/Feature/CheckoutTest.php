<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ScratchTicket;
use App\Services\ScratchCard\ScratchCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** Uloží nastavenie, kde vždy padne zadaná výhra. */
    private function alwaysWin(string $type = 'discount', ?float $value = 2): void
    {
        app(ScratchCardService::class)->savePrizes([
            ['emoji' => '🍋', 'name' => $type === 'gift' ? 'Darček' : "Zľava {$value} €", 'type' => $type, 'value' => $value, 'probability' => 100],
        ]);
    }

    /** Monster 2,49 € × 6 + Takis 5,49 € × 2 + Mystery box 24,90 € = 50,82 € */
    private function defaultCart(array $override = []): array
    {
        return array_merge(['monster-mango' => 6, 'takis-fuego' => 2, 'mystery-box' => 1], $override);
    }

    /** Vytvorí objednávku so žrebom, zotrie ho a vráti kód kupónu. */
    private function winCoupon(): string
    {
        $this->post('/objednavka', ['qty' => $this->defaultCart()]);
        $ticket = Order::latest('id')->first()->scratchTicket;
        $this->postJson(route('scratch.tickets.reveal', $ticket))->assertOk();

        return $ticket->fresh()->coupon_code;
    }

    public function test_checkout_page_renders(): void
    {
        $this->get('/objednavka')->assertOk()->assertSee('Dokončiť objednávku');
    }

    public function test_order_over_50_eur_gets_a_ticket(): void
    {
        $this->alwaysWin();

        $response = $this->post('/objednavka', ['qty' => $this->defaultCart()]);

        $order = Order::first();
        $response->assertRedirect(route('checkout.thanks', $order));
        $this->assertSame(5082, $order->total);
        $this->assertMatchesRegularExpression('/^EG-\d{4}-\d{5}$/', $order->number);
        $this->assertNotNull($order->scratchTicket);
        $this->assertFalse($order->scratchTicket->is_preview);

        $this->get(route('checkout.thanks', $order))->assertOk()->assertSee($order->number);
    }

    public function test_order_of_50_eur_or_less_gets_no_ticket(): void
    {
        $this->alwaysWin();

        // 50,82 € − 2,49 € = 48,33 €
        $this->post('/objednavka', ['qty' => $this->defaultCart(['monster-mango' => 5])]);

        $this->assertSame(4833, Order::first()->total);
        $this->assertSame(0, ScratchTicket::count());
    }

    public function test_one_ticket_per_order_is_returned_again_after_reload(): void
    {
        $this->alwaysWin();
        $this->post('/objednavka', ['qty' => $this->defaultCart()]);
        $order = Order::first();

        $this->get(route('checkout.thanks', $order))->assertOk();
        $this->get(route('checkout.thanks', $order))->assertOk();

        $this->assertSame(1, ScratchTicket::count());
    }

    public function test_won_discount_coupon_can_be_used_once(): void
    {
        $this->alwaysWin('discount', 2);
        $code = $this->winCoupon();

        $this->getJson('/kupony/'.$code)->assertOk()->assertJsonPath('coupon.value', 200);

        $this->post('/objednavka', ['qty' => $this->defaultCart(), 'coupon' => $code])->assertRedirect();
        $second = Order::latest('id')->first();
        $this->assertSame(200, $second->discount);
        $this->assertSame(4882, $second->total);
        // po zľave je suma 48,82 € => za túto objednávku už žreb nie je
        $this->assertNull($second->scratchTicket);

        // druhé použitie
        $this->getJson('/kupony/'.$code)->assertUnprocessable()->assertJsonPath('message', "Kupón už bol použitý v objednávke {$second->number}.");
        $this->post('/objednavka', ['qty' => $this->defaultCart(), 'coupon' => $code])->assertSessionHasErrors('coupon');
    }

    public function test_gift_coupon_is_recorded_on_order(): void
    {
        $this->alwaysWin('gift', null);
        $code = $this->winCoupon();

        $this->post('/objednavka', ['qty' => $this->defaultCart(), 'coupon' => strtolower($code)])->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertSame('gift', $order->coupon_type);
        $this->assertSame(0, $order->discount);
        $this->assertSame(5082, $order->total);
    }

    public function test_preview_and_unknown_coupons_are_rejected(): void
    {
        $preview = $this->postJson('/marketing/stieracie-zreby/nahlad', ['prizes' => [
            ['emoji' => '🍋', 'name' => 'Zľava 2 €', 'type' => 'discount', 'value' => 2, 'probability' => 100],
        ]])->json('ticket');
        $this->postJson($preview['reveal_url']);
        $code = ScratchTicket::first()->coupon_code;

        $this->getJson('/kupony/'.$code)->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'testovacieho'));
        $this->getJson('/kupony/EPIC-NIC-123456')->assertUnprocessable();
    }

    public function test_unrevealed_coupon_cannot_be_guessed(): void
    {
        $this->alwaysWin();
        $this->post('/objednavka', ['qty' => $this->defaultCart()]);
        $code = ScratchTicket::first()->coupon_code;

        $this->getJson('/kupony/'.$code)->assertUnprocessable();
    }

    public function test_expired_coupon_is_rejected(): void
    {
        $this->alwaysWin();
        $code = $this->winCoupon();
        ScratchTicket::where('coupon_code', $code)->update(['expires_at' => now()->subDay()]);

        $this->getJson('/kupony/'.$code)->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'vypršala'));
    }

    public function test_empty_cart_is_rejected(): void
    {
        $this->post('/objednavka', ['qty' => ['monster-mango' => 0]])->assertSessionHasErrors('qty');
        $this->post('/objednavka', ['qty' => ['neexistuje' => 1]])->assertSessionHasErrors('qty');
        $this->assertSame(0, Order::count());
    }
}
