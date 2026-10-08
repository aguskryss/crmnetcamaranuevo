<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ProspectContact;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class WebsiteLeadWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.website_lead.token' => 'test-token']);
    }

    private function postLead(array $payload)
    {
        return $this->postJson(route('webhooks.website-lead'), $payload, [
            'X-Webhook-Token' => 'test-token',
        ]);
    }

    public function test_rejects_requests_without_a_valid_token(): void
    {
        $response = $this->postJson(route('webhooks.website-lead'), [
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
        ]);

        $response->assertStatus(401);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_creates_a_new_contact_when_nothing_matches(): void
    {
        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
            'telefono' => '+54 9 11 1234-5678',
            'empresa' => 'Acme SA',
            'web' => 'https://acme.com',
            'mensaje' => 'Quiero cotizar camaras.',
        ]);

        $response->assertCreated();
        $response->assertJson(['ok' => true, 'created' => true, 'duplicate' => false]);

        $this->assertDatabaseCount('contacts', 1);
        $contact = Contact::first();
        $this->assertSame('Acme SA', $contact->company);
        $this->assertSame('juan@example.com', $contact->email);
        $this->assertSame('Web Netcamara', $contact->acquisitionChannel->name);
        $this->assertSame('Nuevo', $contact->status->name);
        $this->assertSame('https://acme.com', $contact->url);
    }

    public function test_assigns_new_web_leads_to_an_active_user_that_receives_leads(): void
    {
        $receiver = User::factory()->create([
            'is_active' => true,
            'receives_leads' => true,
        ]);

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
        ]);

        $response->assertCreated();

        $this->assertSame($receiver->id, Contact::first()->user_id);
    }

    public function test_notifies_when_a_new_web_lead_is_created_already_assigned(): void
    {
        User::factory()->create([
            'is_active' => true,
            'receives_leads' => true,
        ]);

        $this->mock(NotificationService::class, function ($mock): void {
            $mock->shouldReceive('handleNewProspect')
                ->once()
                ->with(Mockery::type(Contact::class));
        });

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
        ]);

        $response->assertCreated();
    }

    public function test_reuses_existing_company_and_adds_a_new_person(): void
    {
        $existing = Contact::create(['category' => 'cliente_final', 'name' => 'Maria Lopez', 'company' => 'Acme SA', 'email' => 'maria@acme.com']);

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
            'empresa' => 'acme sa',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true, 'created' => false, 'duplicate' => false]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertSame(1, $existing->prospectContacts()->count());
        $person = ProspectContact::first();
        $this->assertSame('Juan Perez', $person->name);
        $this->assertSame($existing->id, $person->contact_id);
        $this->assertSame(1, $existing->activities()->count());
    }

    public function test_logs_an_activity_instead_of_duplicating_an_existing_person(): void
    {
        $existing = Contact::create(['category' => 'cliente_final', 'name' => 'Juan Perez', 'company' => 'Acme SA', 'email' => 'juan@example.com']);

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'JUAN@example.com',
            'empresa' => 'Acme SA',
            'mensaje' => 'Sigo interesado.',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true, 'created' => false, 'duplicate' => true]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertSame(0, ProspectContact::count());
        $this->assertSame(1, $existing->activities()->count());
    }

    public function test_matches_existing_lead_by_email_when_no_company_is_sent(): void
    {
        $existing = Contact::create(['category' => 'cliente_final', 'name' => 'Juan Perez', 'email' => 'juan@example.com']);

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
            'mensaje' => 'Otra consulta.',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true, 'created' => false, 'duplicate' => true]);
        $this->assertDatabaseCount('contacts', 1);
        $this->assertSame(1, $existing->activities()->count());
    }

    public function test_assigns_existing_unassigned_lead_when_it_arrives_again_from_webhook(): void
    {
        $receiver = User::factory()->create([
            'is_active' => true,
            'receives_leads' => true,
        ]);

        $existing = Contact::create(['category' => 'cliente_final', 'name' => 'Juan Perez', 'email' => 'juan@example.com']);

        $response = $this->postLead([
            'nombre' => 'Juan Perez',
            'correo' => 'juan@example.com',
            'mensaje' => 'Otra consulta.',
        ]);

        $response->assertOk();

        $this->assertSame($receiver->id, $existing->fresh()->user_id);
    }

    public function test_requires_email_or_phone(): void
    {
        $response = $this->postLead([
            'nombre' => 'Juan Perez',
        ]);

        $response->assertStatus(422);
    }
}
