<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\MetalRate;
use App\Models\User;
use App\Services\LiveMetalRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LiveMetalRateGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sanity_guard_refuses_garbage_against_fresh_live_rate(): void
    {
        MetalRate::create([
            'metal_type' => 'Gold', 'purity' => '24K', 'rate_per_gram' => 13102,
            'effective_at' => now(), 'status' => 'approved',
            'notes' => 'Live Rate: All India (Indian Retail Market Feed)',
        ]);
        MetalRate::create([
            'metal_type' => 'Silver', 'purity' => '999', 'rate_per_gram' => 170,
            'effective_at' => now(), 'status' => 'approved',
            'notes' => 'Live Silver: All India (Indian Retail Market Feed)',
        ]);

        // Within ±10% passes.
        LiveMetalRateService::validateAgainstLatest(13500, 175);

        // Parser glitch / zero / implausible values are refused.
        foreach ([[5000, 170], [13102, 0], [0, 170], [13102, 900]] as [$gold, $silver]) {
            try {
                LiveMetalRateService::validateAgainstLatest((float) $gold, (float) $silver);
                $this->fail("Expected refusal for gold={$gold} silver={$silver}");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        // Nothing was published by the guard itself.
        $this->assertEquals(13102.0, MetalRate::latestRate('Gold', '24K'));
    }

    public function test_sanity_guard_allows_revival_from_seeded_baseline(): void
    {
        // Seeded baseline (notes = null) is far from market after a long
        // scheduler outage; the sync must still be able to recover.
        LiveMetalRateService::validateAgainstLatest(13102, 170);
        $this->addToAssertionCount(1);
    }

    public function test_non_manager_pos_rate_is_forced_to_latest_approved(): void
    {
        $salesperson = User::where('email', 'ananya@sarafaerp.in')->firstOrFail(); // salesperson
        $this->actingAs($salesperson);
        $item = InventoryItem::with('product')->where('status', 'available')->firstOrFail();
        $approvedRate = MetalRate::latestRate($item->product->metal_type ?? 'Gold', $item->purity, Branch::firstOrFail()->id);

        $response = $this->post(route('pos.store'), $this->posPayload($item, 1.0));
        $response->assertRedirect();

        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertEquals($approvedRate, (float) $invoice->items->first()->metal_rate);
    }

    public function test_manager_pos_rate_override_is_recorded_on_invoice_notes(): void
    {
        $manager = User::where('email', 'vikram@sarafaerp.in')->firstOrFail(); // manager
        $this->actingAs($manager);
        $item = InventoryItem::with('product')->where('status', 'available')->firstOrFail();

        $response = $this->post(route('pos.store'), $this->posPayload($item, 7000));
        $response->assertRedirect();

        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertEquals(7000.0, (float) $invoice->items->first()->metal_rate);
        $this->assertStringContainsString('Rate override:', (string) $invoice->notes);
    }

    private function posPayload(InventoryItem $item, float $metalRate): array
    {
        return [
            'branch_id' => Branch::firstOrFail()->id,
            'invoice_type' => 'sale',
            'gst_type' => 'intra',
            'payment_method' => 'upi',
            'paid_amount' => 100000,
            'items' => [[
                'inventory_item_id' => $item->id,
                'product_name' => $item->product->name,
                'metal_type' => $item->product->metal_type,
                'purity' => $item->purity,
                'gross_weight' => $item->gross_weight,
                'stone_weight' => $item->stone_weight,
                'net_weight' => $item->net_weight,
                'metal_rate' => $metalRate,
                'making_charge_type' => 'per_gram',
                'making_charge_rate' => 600,
                'wastage_pct' => 2,
                'stone_charge' => 0,
                'diamond_charge' => 0,
                'hallmark_charge' => 45,
                'other_charge' => 0,
                'discount' => 0,
                'gst_rate' => 3,
            ]],
        ];
    }
}
