<?php

namespace Tests\Feature;

use App\Invoices\InvoicePdf;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A client's purchase order number often comes after the invoice does, so it can be set on an issued one.
 */
class InvoicePurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    private const DIALOG = ['HX-Request' => 'true', 'HX-Target' => 'app-modal-content'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 02:00:00');
        $this->user = User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $set
     */
    private function issued(array $set = []): Invoice
    {
        $invoice = Invoice::factory()->for(Company::factory())->issued()->create(['notes' => 'As sent', 'discount' => 500]);
        $invoice->forceFill($set)->save();

        return $invoice;
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function issuedInvoices(): array
    {
        return ['unpaid' => [[]], 'paid' => [['paid_on' => '2026-06-12']]];
    }

    /**
     * @param  array<string, mixed>  $set
     */
    #[DataProvider('issuedInvoices')]
    public function test_it_is_set_on_an_issued_invoice_and_nothing_else_changes(array $set): void
    {
        $invoice = $this->issued($set);
        $before = $invoice->fresh()->getAttributes();

        $this->actingAs($this->user)->get("/invoices/{$invoice->id}")
            ->assertSee('hx-get="'.route('invoices.purchase-order.edit', $invoice).'" hx-target="#app-modal-content"', false);

        $this->actingAs($this->user)->get("/invoices/{$invoice->id}/purchase-order", self::DIALOG)
            ->assertOk()
            ->assertSee('hx-put="'.route('invoices.purchase-order.update', $invoice).'"', false)
            ->assertSee('name="purchase_order"', false)
            ->assertDontSee('name="discount"', false);

        $this->actingAs($this->user)
            ->put("/invoices/{$invoice->id}/purchase-order", ['purchase_order' => 'PO-4471', 'notes' => 'Changed', 'discount' => '50'], self::DIALOG)
            ->assertNoContent()
            ->assertHeader('HX-Refresh', 'true')
            ->assertSessionHas('success');

        $changed = array_diff_assoc($invoice->fresh()->getAttributes(), $before);
        unset($changed['updated_at']);

        $this->assertSame(['purchase_order' => 'PO-4471'], $changed);
        $this->assertStringContainsString('PO-4471', app(InvoicePdf::class)->html($invoice->fresh()));
    }

    public function test_it_can_be_taken_off_again(): void
    {
        $invoice = $this->issued(['purchase_order' => 'PO-1']);

        $this->actingAs($this->user)->put("/invoices/{$invoice->id}/purchase-order", ['purchase_order' => ''], self::DIALOG)->assertNoContent();

        $this->assertNull($invoice->fresh()->purchase_order);
    }

    public function test_one_that_is_too_long_comes_back_in_the_dialog_with_what_was_typed(): void
    {
        $invoice = $this->issued();
        $typed = str_repeat('9', 256);

        $this->actingAs($this->user)->put("/invoices/{$invoice->id}/purchase-order", ['purchase_order' => $typed], self::DIALOG)
            ->assertUnprocessable()
            ->assertSee('is-invalid', false)
            ->assertSee($typed);

        $this->assertNull($invoice->fresh()->purchase_order);
    }

    public function test_an_open_invoice_uses_its_details_form_and_a_cancelled_one_stays_as_it_is(): void
    {
        $open = Invoice::factory()->create();
        $cancelled = $this->issued(['cancelled_on' => '2026-06-12']);

        foreach ([$open, $cancelled] as $invoice) {
            $this->actingAs($this->user)->get("/invoices/{$invoice->id}")->assertOk()->assertDontSee(route('invoices.purchase-order.edit', $invoice), false);
            $this->actingAs($this->user)->get("/invoices/{$invoice->id}/purchase-order", self::DIALOG)->assertForbidden();
            $this->actingAs($this->user)->put("/invoices/{$invoice->id}/purchase-order", ['purchase_order' => 'PO-1'], self::DIALOG)->assertForbidden();
            $this->assertNull($invoice->fresh()->purchase_order);
        }
    }

    public function test_a_guest_is_sent_to_the_login_screen(): void
    {
        $invoice = $this->issued();

        $this->get("/invoices/{$invoice->id}/purchase-order")->assertRedirect(route('login'));
        $this->put("/invoices/{$invoice->id}/purchase-order", ['purchase_order' => 'PO-1'])->assertRedirect(route('login'));
    }
}
