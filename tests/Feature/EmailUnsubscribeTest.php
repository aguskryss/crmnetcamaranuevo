<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\EmailUnsubscribe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function recipient(): EmailCampaignRecipient
    {
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Lector', 'email' => 'lector@example.com', 'is_subscribed' => true]);
        $campaign = EmailCampaign::create([
            'name' => 'Campana test',
            'from_name' => 'Netcamara',
            'from_email' => 'info@example.com',
            'subject' => 'Hola',
            'html_body' => '<p>Hola</p>',
            'status' => 'sent',
        ]);

        return EmailCampaignRecipient::create([
            'email_campaign_id' => $campaign->id,
            'contact_id' => $contact->id,
            'email' => 'lector@example.com',
            'status' => 'sent',
            'unsubscribe_token' => 'token-de-prueba',
        ]);
    }

    public function test_opening_the_link_does_not_unsubscribe(): void
    {
        $recipient = $this->recipient();

        $this->get(route('mailing.unsubscribe', $recipient->unsubscribe_token))
            ->assertOk()
            ->assertSee('Confirmar baja');

        $this->assertNull($recipient->fresh()->unsubscribed_at);
        $this->assertTrue($recipient->contact->fresh()->is_subscribed);
        $this->assertFalse(EmailUnsubscribe::isUnsubscribed('lector@example.com'));
    }

    public function test_confirming_unsubscribes(): void
    {
        $recipient = $this->recipient();

        $this->post(route('mailing.unsubscribe.confirm', $recipient->unsubscribe_token))
            ->assertOk()
            ->assertSee('ya no vas a recibir mailings');

        $this->assertNotNull($recipient->fresh()->unsubscribed_at);
        $this->assertFalse($recipient->contact->fresh()->is_subscribed);
        $this->assertTrue(EmailUnsubscribe::isUnsubscribed('lector@example.com'));
    }
}
