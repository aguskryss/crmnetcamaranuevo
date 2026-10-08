<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ResendMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_prospect_assignment_notifies_all_active_admins_even_when_one_admin_is_the_actor(): void
    {
        config()->set('services.resend.from_email', 'test@example.com');
        config()->set('services.resend.from_name', 'CRM');

        $actorAdmin = User::factory()->create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $otherAdmin = User::factory()->create([
            'name' => 'Martin Kryss',
            'email' => 'martin@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $contact = Contact::create([
            'category' => 'cliente_final',
            'name' => 'Prospecto Web',
            'user_id' => $actorAdmin->id,
        ]);

        $mailer = Mockery::mock(ResendMailer::class);
        $mailer->shouldReceive('send')
            ->twice()
            ->withArgs(function (string $from, string $to) use ($actorAdmin, $otherAdmin): bool {
                $this->assertSame('CRM <test@example.com>', $from);
                $this->assertContains($to, [$actorAdmin->email, $otherAdmin->email]);

                return true;
            })
            ->andReturn(['id' => 'test-email']);

        $this->app->instance(ResendMailer::class, $mailer);

        app(NotificationService::class)->prospectAssigned($contact, $actorAdmin, $actorAdmin);
    }
}
