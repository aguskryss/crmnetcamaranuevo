<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResendMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SendDailyTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_an_email_even_when_there_are_no_tasks_for_the_user(): void
    {
        config()->set('services.resend.from_email', 'test@example.com');
        config()->set('services.resend.from_name', 'CRM');

        $user = User::factory()->create([
            'is_active' => true,
            'email' => 'user@example.com',
        ]);

        $mailer = Mockery::mock(ResendMailer::class);
        $mailer->shouldReceive('send')
            ->once()
            ->withArgs(function (string $from, string $to, string $subject, string $html, string $text, array $metadata) use ($user): bool {
                $this->assertSame('CRM <test@example.com>', $from);
                $this->assertSame($user->email, $to);
                $this->assertSame('Tus tareas para hoy - '.now()->startOfDay()->format('d/m/Y'), $subject);
                $this->assertStringContainsString('No tenes tareas para hoy', $html);
                $this->assertStringContainsString('No tenes tareas para hoy', $text);
                $this->assertCount(2, $metadata);
                $this->assertSame('daily_tasks_date', $metadata[0]['name']);
                $this->assertSame('user_id', $metadata[1]['name']);

                return true;
            });

        $this->app->instance(ResendMailer::class, $mailer);

        $this->artisan('tasks:send-daily', [
            '--date' => now()->startOfDay()->toDateString(),
        ]);
    }
}
