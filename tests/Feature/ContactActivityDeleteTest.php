<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactActivityDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_task(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto']);
        $task = ContactActivity::create([
            'contact_id' => $contact->id,
            'type' => 'task',
            'subject' => 'Llamar',
            'activity_at' => now(),
        ]);

        $response = $this->actingAs($admin)->delete(route('contact-activities.destroy', $task));

        $response->assertRedirect();
        $this->assertDatabaseMissing('contact_activities', ['id' => $task->id]);
    }

    public function test_assigned_user_can_delete_their_task(): void
    {
        $user = User::factory()->create(['role' => 'usuario', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto', 'user_id' => $user->id]);
        $task = ContactActivity::create([
            'contact_id' => $contact->id,
            'assigned_user_id' => $user->id,
            'type' => 'task',
            'subject' => 'Llamar',
            'activity_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete(route('contact-activities.destroy', $task));

        $response->assertRedirect();
        $this->assertDatabaseMissing('contact_activities', ['id' => $task->id]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $owner = User::factory()->create(['role' => 'usuario', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'usuario', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto', 'user_id' => $owner->id]);
        $task = ContactActivity::create([
            'contact_id' => $contact->id,
            'assigned_user_id' => $owner->id,
            'type' => 'task',
            'subject' => 'Llamar',
            'activity_at' => now(),
        ]);

        $response = $this->actingAs($other)->delete(route('contact-activities.destroy', $task));

        $response->assertForbidden();
        $this->assertDatabaseHas('contact_activities', ['id' => $task->id]);
    }

    public function test_notes_cannot_be_deleted_through_the_task_delete_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $contact = Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto']);
        $note = ContactActivity::create([
            'contact_id' => $contact->id,
            'type' => 'note',
            'subject' => 'Nota',
            'body' => 'Detalle',
            'activity_at' => now(),
        ]);

        $response = $this->actingAs($admin)->delete(route('contact-activities.destroy', $note));

        $response->assertNotFound();
        $this->assertDatabaseHas('contact_activities', ['id' => $note->id]);
    }
}
