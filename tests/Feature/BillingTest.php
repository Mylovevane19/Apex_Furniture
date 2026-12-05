<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsWorkshop;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use BuildsWorkshop, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 09:00');
    }

    public function test_accountant_issues_deposit_and_final_invoices_within_contract_value(): void
    {
        $accountant = $this->staff(Role::Accountant);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, ['contract_value' => 18400]);

        $this->actingAs($accountant)->post('/invoices', [
            'order_id' => $order->id, 'type' => 'deposit', 'amount' => 9200,
            'issued_on' => '2026-12-03', 'due_on' => '2026-12-17',
        ])->assertRedirect();
        $this->assertSame('INV-2026-001', Invoice::first()->number);

        // More than the remaining $9,200 is refused.
        $this->actingAs($accountant)->post('/invoices', [
            'order_id' => $order->id, 'type' => 'final', 'amount' => 9200.01,
            'issued_on' => '2026-12-03', 'due_on' => '2026-12-17',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($accountant)->post('/invoices', [
            'order_id' => $order->id, 'type' => 'final', 'amount' => 9200,
            'issued_on' => '2026-12-03', 'due_on' => '2026-12-17',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(0, $order->fresh()->uninvoiced());
    }

    public function test_partial_and_full_payments_update_invoice_status_and_issue_receipts(): void
    {
        $accountant = $this->staff(Role::Accountant);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40, ['contract_value' => 26900]);
        $invoice = Invoice::create(['order_id' => $order->id, 'type' => 'final', 'amount' => 26900, 'issued_on' => '2026-12-01', 'due_on' => '2026-12-31']);
        $this->assertSame('open', $invoice->status());

        $this->actingAs($accountant)->post('/payments', [
            'invoice_number' => $invoice->number, 'amount' => 13450, 'method' => 'ach', 'paid_on' => '2026-12-02',
        ])->assertSessionHasNoErrors();
        $this->assertSame('partial', $invoice->fresh()->status());
        $this->assertSame('RCPT-2026-0001', Payment::first()->receipt_number);

        // Overpayment is refused.
        $this->actingAs($accountant)->post('/payments', [
            'invoice_number' => $invoice->number, 'amount' => 13450.01, 'method' => 'wire', 'paid_on' => '2026-12-03',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($accountant)->post('/payments', [
            'invoice_number' => $invoice->number, 'amount' => 13450, 'method' => 'wire', 'paid_on' => '2026-12-03',
        ])->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->fresh()->status());
        $this->assertEquals(0, $invoice->fresh()->balance());
    }

    public function test_unpaid_invoice_past_due_date_is_overdue(): void
    {
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40);
        $invoice = Invoice::create(['order_id' => $order->id, 'type' => 'final', 'amount' => 500, 'issued_on' => '2026-11-01', 'due_on' => '2026-11-15']);

        $this->assertSame('overdue', $invoice->status());
    }

    public function test_payments_cannot_be_dated_in_the_future_and_only_finance_can_record(): void
    {
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40);
        $invoice = Invoice::create(['order_id' => $order->id, 'type' => 'deposit', 'amount' => 500, 'issued_on' => '2026-12-01', 'due_on' => '2026-12-15']);
        $payload = ['invoice_number' => $invoice->number, 'amount' => 100, 'method' => 'ach', 'paid_on' => '2026-12-04'];

        $this->actingAs($this->staff(Role::Accountant))->post('/payments', $payload)->assertSessionHasErrors('paid_on');
        $this->actingAs($this->staff(Role::SalesManager))->post('/payments', $payload)->assertForbidden();
    }

    public function test_invoice_and_receipt_pdfs_download(): void
    {
        $accountant = $this->staff(Role::Accountant);
        $order = $this->scheduledOrder($this->bay(), '2026-12-07', '2026-12-11', 40);
        $invoice = Invoice::create(['order_id' => $order->id, 'type' => 'deposit', 'amount' => 500, 'issued_on' => '2026-12-01', 'due_on' => '2026-12-15']);
        $payment = $invoice->payments()->create(['amount' => 500, 'method' => 'ach', 'paid_on' => '2026-12-02']);

        $this->actingAs($accountant)->get("/invoices/{$invoice->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($accountant)->get("/payments/{$payment->id}/receipt")->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
