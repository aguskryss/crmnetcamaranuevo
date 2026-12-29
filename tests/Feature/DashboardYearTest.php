<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_dated_next_year_show_up_in_the_statistics(): void
    {
        $this->travelTo('2026-12-27 12:00:00');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Ana', 'email' => 'ana@cliente.com']);
        Quote::create([
            'contact_id' => $contact->id,
            'title' => 'Venta 2027',
            'status' => 'approved',
            'currency' => 'USD',
            'amount' => 1500,
            'probability' => 100,
            'is_rental' => false,
            'sent_at' => '2027-01-10',
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('selectedYear', 2026)
            ->assertViewHas('availableYears', fn ($years) => $years->all() === [2027, 2026]);

        $this->actingAs($admin)->get(route('dashboard', ['year' => 2027]))
            ->assertOk()
            ->assertViewHas('selectedYear', 2027)
            ->assertViewHas('closedSalesAmount', fn ($amount) => (float) $amount === 1500.0)
            ->assertSee('Venta 2027');

        $this->actingAs($admin)->get(route('quotes.index'))
            ->assertOk()
            ->assertViewHas('availableYears', fn ($years) => $years->all() === [2027]);
    }

    public function test_rental_counts_in_each_year_it_was_collected(): void
    {
        $this->travelTo('2026-12-27 12:00:00');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Ana', 'email' => 'ana@cliente.com']);
        $quote = Quote::create([
            'contact_id' => $contact->id,
            'sent_by_user_id' => $admin->id,
            'title' => 'Renta',
            'status' => 'approved',
            'currency' => 'USD',
            'amount' => 100,
            'probability' => 100,
            'is_rental' => true,
            'rental_installments' => 12,
            'sent_at' => '2026-11-01',
        ]);
        $quote->syncInstallments();
        $quote->installments()->where('number', '<=', 3)->update(['paid_at' => now()]);

        foreach ([2026 => 200.0, 2027 => 100.0] as $year => $collected) {
            $this->actingAs($admin)->get(route('dashboard', ['year' => $year]))
                ->assertOk()
                ->assertViewHas('closedRentalAmount', fn ($amount) => (float) $amount === $collected)
                ->assertViewHas('wonRentalCount', 1)
                ->assertViewHas('wonQuoteCount', 1)
                ->assertViewHas('sellerRanking', fn ($rows) => (float) $rows->sum('amount') === $collected)
                ->assertViewHas('quotesByStatus', fn ($rows) => (float) $rows->sum('amount') === $collected);
        }

        // Nothing collected in 2028 yet, so the rental must not show up there.
        $this->actingAs($admin)->get(route('dashboard', ['year' => 2028]))
            ->assertOk()
            ->assertViewHas('wonRentalCount', 0);
    }
}
