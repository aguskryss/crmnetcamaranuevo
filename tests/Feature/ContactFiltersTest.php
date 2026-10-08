<?php

namespace Tests\Feature;

use App\Models\AcquisitionChannel;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_can_be_filtered_by_multiple_assigned_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $firstUser = User::factory()->create(['name' => 'Administrador', 'is_active' => true]);
        $secondUser = User::factory()->create(['name' => 'Leonel', 'is_active' => true]);
        $thirdUser = User::factory()->create(['name' => 'Otro vendedor', 'is_active' => true]);

        Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto Alfa', 'user_id' => $firstUser->id]);
        Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto Beta', 'user_id' => $secondUser->id]);
        Contact::create(['category' => 'cliente_final', 'name' => 'Prospecto Gamma', 'user_id' => $thirdUser->id]);

        $response = $this->actingAs($admin)->get(route('contacts.index', [
            'user_id' => [$firstUser->id, $secondUser->id],
        ]));

        $response->assertOk();
        $response->assertSee('Prospecto Alfa');
        $response->assertSee('Prospecto Beta');
        $response->assertDontSee('Prospecto Gamma');
    }

    public function test_multiple_values_are_or_within_a_filter_and_and_between_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $firstUser = User::factory()->create(['is_active' => true]);
        $secondUser = User::factory()->create(['is_active' => true]);
        $firstChannel = AcquisitionChannel::create(['name' => 'Canal A', 'is_active' => true]);
        $secondChannel = AcquisitionChannel::create(['name' => 'Canal B', 'is_active' => true]);

        Contact::create(['category' => 'cliente_final', 'name' => 'Cruce Uno', 'user_id' => $firstUser->id, 'acquisition_channel_id' => $firstChannel->id]);
        Contact::create(['category' => 'cliente_final', 'name' => 'Cruce Dos', 'user_id' => $secondUser->id, 'acquisition_channel_id' => $firstChannel->id]);
        Contact::create(['category' => 'cliente_final', 'name' => 'Fuera Por Canal', 'user_id' => $firstUser->id, 'acquisition_channel_id' => $secondChannel->id]);

        $response = $this->actingAs($admin)->get(route('contacts.index', [
            'user_id' => [$firstUser->id, $secondUser->id],
            'acquisition_channel_id' => [$firstChannel->id],
        ]));

        $response->assertOk();
        $response->assertSee('Cruce Uno');
        $response->assertSee('Cruce Dos');
        $response->assertDontSee('Fuera Por Canal');
    }

    public function test_legacy_scalar_filter_values_still_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $selectedTag = ContactTag::create(['name' => 'Etiqueta seleccionada', 'is_active' => true]);
        $otherTag = ContactTag::create(['name' => 'Etiqueta excluida', 'is_active' => true]);
        $selectedContact = Contact::create(['category' => 'cliente_final', 'name' => 'Legacy Visible']);
        $otherContact = Contact::create(['category' => 'cliente_final', 'name' => 'Legacy Oculto']);

        $selectedContact->contactTags()->attach($selectedTag);
        $otherContact->contactTags()->attach($otherTag);

        $response = $this->actingAs($admin)->get(route('contacts.index', [
            'tag_id' => $selectedTag->id,
        ]));

        $response->assertOk();
        $response->assertSee('Legacy Visible');
        $response->assertDontSee('Legacy Oculto');
    }

    public function test_tag_filter_can_include_contacts_without_tags(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $selectedTag = ContactTag::create(['name' => 'Etiqueta seleccionada', 'is_active' => true]);
        $otherTag = ContactTag::create(['name' => 'Etiqueta excluida', 'is_active' => true]);
        $taggedContact = Contact::create(['category' => 'cliente_final', 'name' => 'Con Etiqueta']);
        $otherContact = Contact::create(['category' => 'cliente_final', 'name' => 'Otra Etiqueta']);
        Contact::create(['category' => 'cliente_final', 'name' => 'Sin Ninguna']);

        $taggedContact->contactTags()->attach($selectedTag);
        $otherContact->contactTags()->attach($otherTag);

        $response = $this->actingAs($admin)->get(route('contacts.index', [
            'tag_id' => [$selectedTag->id, 'none'],
        ]));

        $response->assertOk();
        $response->assertSee('Con Etiqueta');
        $response->assertSee('Sin Ninguna');
        $response->assertDontSee('Otra Etiqueta');

        $response = $this->actingAs($admin)->get(route('contacts.index', [
            'tag_id' => ['none'],
        ]));

        $response->assertOk();
        $response->assertSee('Sin Ninguna');
        $response->assertDontSee('Con Etiqueta');
        $response->assertDontSee('Otra Etiqueta');
    }

    public function test_contact_filters_use_checkbox_dropdowns_instead_of_native_multiple_selects(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        User::factory()->create(['name' => 'Leonel', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('contacts.index'));

        $response->assertOk();
        $response->assertSee('class="dropdown filter-multiselect"', false);
        $response->assertSee('type="checkbox" name="user_id[]"', false);
        $response->assertSee('type="checkbox" name="tag_id[]"', false);
        $response->assertDontSee('name="user_id[]" class="form-select text-center" multiple', false);
        $response->assertDontSee('name="tag_id[]" class="form-select text-center" multiple', false);
    }

    public function test_contact_search_matches_multiple_words_against_assigned_user_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $moises = User::factory()->create(['name' => 'Moises Torres', 'is_active' => true]);
        $other = User::factory()->create(['name' => 'Moises Otro', 'is_active' => true]);

        Contact::create(['category' => 'cliente_final', 'name' => 'Visible por usuario', 'user_id' => $moises->id]);
        Contact::create(['category' => 'cliente_final', 'name' => 'Oculto', 'user_id' => $other->id]);

        $response = $this->actingAs($admin)->getJson(route('contacts.index', [
            'draw' => 1,
            'search' => 'moises torres',
        ]));

        $response->assertOk();
        $response->assertJsonPath('recordsFiltered', 1);
        $this->assertStringContainsString('Visible por usuario', $response->json('data.0.contact'));
    }

    public function test_contact_search_matches_multiple_words_across_name_and_last_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        Contact::create(['category' => 'cliente_final', 'name' => 'Moises', 'last_name' => 'Torres']);
        Contact::create(['category' => 'cliente_final', 'name' => 'Moises', 'last_name' => 'Otro']);

        $response = $this->actingAs($admin)->getJson(route('contacts.index', [
            'draw' => 1,
            'search' => 'moises torres',
            'search_field' => 'name',
        ]));

        $response->assertOk();
        $response->assertJsonPath('recordsFiltered', 1);
        $this->assertStringContainsString('Moises', $response->json('data.0.contact'));
    }

    public function test_contact_filters_are_saved_for_the_current_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin)->getJson(route('contacts.index', [
            'draw' => 1,
            'search' => 'moises torres',
            'search_field' => 'name',
            'user_id' => [$user->id],
            'sort' => 'name_asc',
        ]));

        $response->assertOk();

        $filters = $admin->fresh()->contact_filter_state;
        $this->assertSame('moises torres', $filters['search']);
        $this->assertSame('name', $filters['search_field']);
        $this->assertSame('name_asc', $filters['sort']);
        $this->assertSame([(string) $user->id], array_map('strval', $filters['user_id']));
    }

    public function test_saved_contact_filters_are_applied_when_opening_contacts_without_query_params(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'contact_filter_state' => [
                'search' => 'moises torres',
                'search_field' => 'name',
                'sort' => 'lead_desc',
                'category' => [],
                'user_id' => [],
                'contact_status_id' => [],
                'acquisition_channel_id' => [],
                'tag_id' => [],
                'quality' => [],
                'landing_page' => [],
                'date_from' => '',
                'date_to' => '',
            ],
        ]);

        Contact::create(['category' => 'cliente_final', 'name' => 'Moises', 'last_name' => 'Torres']);
        Contact::create(['category' => 'cliente_final', 'name' => 'Moises', 'last_name' => 'Otro']);

        $response = $this->actingAs($admin)->getJson(route('contacts.index', [
            'draw' => 1,
        ]));

        $response->assertOk();
        $response->assertJsonPath('recordsFiltered', 1);
        $this->assertStringContainsString('Moises', $response->json('data.0.contact'));
    }

    public function test_contact_filter_cache_can_be_cleared(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'contact_filter_state' => ['search' => 'guardado'],
        ]);

        $response = $this->actingAs($admin)->get(route('contacts.index', ['clear_filters' => 1]));

        $response->assertRedirect(route('contacts.index'));
        $this->assertNull($admin->fresh()->contact_filter_state);
    }
}
