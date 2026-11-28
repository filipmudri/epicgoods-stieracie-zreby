<?php

namespace Tests\Feature;

use App\Models\ScratchPrize;
use App\Models\ScratchTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScratchCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function validPayload(): array
    {
        return ['prizes' => [
            ['emoji' => '🍋', 'name' => 'Zľava 2 €', 'type' => 'discount', 'value' => 2, 'probability' => 32],
            ['emoji' => '🍭', 'name' => 'Zľava 5 €', 'type' => 'discount', 'value' => 5, 'probability' => 16],
            ['emoji' => '🎁', 'name' => 'Darček k objednávke', 'type' => 'gift', 'value' => null, 'probability' => 7],
            ['emoji' => '🛸', 'name' => 'Bez výhry', 'type' => 'none', 'value' => null, 'probability' => 45],
        ]];
    }

    private function onlyPrize(string $type, ?float $value = null): array
    {
        return ['prizes' => [
            ['emoji' => '🍋', 'name' => 'Výhra', 'type' => $type, 'value' => $value, 'probability' => 100],
        ]];
    }

    public function test_settings_page_renders(): void
    {
        $this->seed();

        $this->get('/marketing/stieracie-zreby')
            ->assertOk()
            ->assertSee('Nastavenie stieracieho žrebu')
            ->assertSee('Zobraziť žreb');
    }

    public function test_prizes_can_be_saved(): void
    {
        $this->putJson('/marketing/stieracie-zreby', $this->validPayload())
            ->assertOk()
            ->assertJsonCount(4, 'prizes')
            ->assertJsonPath('prizes.0.emoji', '🍋');

        $this->assertSame(4, ScratchPrize::count());
        $this->assertNull(ScratchPrize::where('emoji', '🎁')->first()->value);
    }

    public function test_probabilities_must_sum_to_100(): void
    {
        $payload = $this->validPayload();
        $payload['prizes'][3]['probability'] = 40;

        $this->putJson('/marketing/stieracie-zreby', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prizes' => 'presne 100 %']);
    }

    public function test_decimal_probabilities_are_supported(): void
    {
        $payload = $this->validPayload();
        $payload['prizes'][0]['probability'] = 32.5;
        $payload['prizes'][3]['probability'] = 44.5;

        $this->putJson('/marketing/stieracie-zreby', $payload)->assertOk();
    }

    public function test_emoji_must_be_unique_and_valid(): void
    {
        $payload = $this->validPayload();
        $payload['prizes'][1]['emoji'] = '🍋';
        $payload['prizes'][2]['emoji'] = 'A';

        $this->putJson('/marketing/stieracie-zreby', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prizes.1.emoji', 'prizes.2.emoji']);
    }

    public function test_discount_must_be_between_1_and_7_eur(): void
    {
        $payload = $this->validPayload();
        $payload['prizes'][1]['value'] = 8;

        $this->putJson('/marketing/stieracie-zreby', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prizes.1.value']);
    }

    public function test_preview_uses_unsaved_settings_and_does_not_save_them(): void
    {
        $this->seed();

        $ticket = $this->postJson('/marketing/stieracie-zreby/nahlad', $this->onlyPrize('discount', 3))
            ->assertCreated()
            ->assertJsonPath('ticket.symbols', ['🍋', '🍋', '🍋'])
            ->assertJsonPath('ticket.is_preview', true)
            ->assertJsonPath('ticket.result', null)
            ->json('ticket');

        $this->assertSame(4, ScratchPrize::count(), 'Náhľad nesmie prepísať uložené nastavenia.');

        $this->postJson($ticket['reveal_url'])
            ->assertOk()
            ->assertJsonPath('result.won', true)
            ->assertJsonPath('result.value', fn ($value) => (float) $value === 3.0)
            ->assertJsonPath('result.apply_url', null);
    }

    public function test_preview_is_validated(): void
    {
        $payload = $this->validPayload();
        $payload['prizes'][0]['probability'] = 10;

        $this->postJson('/marketing/stieracie-zreby/nahlad', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prizes']);
    }

    public function test_losing_ticket_has_no_coupon_and_no_triple(): void
    {
        $ticket = $this->postJson('/marketing/stieracie-zreby/nahlad', ['prizes' => [
            ['emoji' => '🍋', 'name' => 'Zľava 2 €', 'type' => 'discount', 'value' => 2, 'probability' => 0],
            ['emoji' => '🛸', 'name' => 'Bez výhry', 'type' => 'none', 'value' => null, 'probability' => 100],
        ]])->assertCreated()->json('ticket');

        $this->assertGreaterThan(1, count(array_unique($ticket['symbols'])));

        $this->postJson($ticket['reveal_url'])
            ->assertOk()
            ->assertJsonPath('result.won', false)
            ->assertJsonPath('result.coupon_code', null);
    }

    public function test_scratched_cells_are_remembered(): void
    {
        $ticket = $this->postJson('/marketing/stieracie-zreby/nahlad', $this->onlyPrize('gift'))->json('ticket');

        $this->postJson($ticket['progress_url'], ['cells' => [2]])->assertOk()->assertJsonPath('revealed_cells', [2]);
        $this->postJson($ticket['progress_url'], ['cells' => [0, 2]])->assertOk()->assertJsonPath('revealed_cells', [0, 2]);
        $this->postJson($ticket['progress_url'], ['cells' => [5]])->assertUnprocessable();

        $this->getJson('/zreby/'.$ticket['uuid'])
            ->assertOk()
            ->assertJsonPath('ticket.revealed_cells', [0, 2])
            ->assertJsonPath('ticket.result', null);
    }

    public function test_reveal_is_idempotent(): void
    {
        $ticket = $this->postJson('/marketing/stieracie-zreby/nahlad', $this->validPayload())->json('ticket');

        $first = $this->postJson($ticket['reveal_url'])->json('result');
        $second = $this->postJson($ticket['reveal_url'])->json('result');

        $this->assertSame($first, $second);
        $this->getJson('/zreby/'.$ticket['uuid'])->assertJsonPath('ticket.revealed_cells', [0, 1, 2]);
    }

    public function test_missing_ticket_returns_slovak_404(): void
    {
        $this->getJson('/zreby/neexistuje')
            ->assertNotFound()
            ->assertJsonPath('message', 'Žreb sa nenašiel.');
    }

    public function test_ticket_json_never_contains_coupon_before_reveal(): void
    {
        $ticket = $this->postJson('/marketing/stieracie-zreby/nahlad', $this->onlyPrize('discount', 2))->json('ticket');

        $this->assertStringNotContainsString('EPIC-', json_encode($ticket));
        $this->assertStringNotContainsString('EPIC-', $this->getJson('/zreby/'.$ticket['uuid'])->getContent());
    }
}
