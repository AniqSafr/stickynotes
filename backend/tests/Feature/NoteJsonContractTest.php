<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pins the JSON contract the autosave in notes.js depends on.
 *
 * A new note has no id until its first POST returns one. If store() ever went
 * back to returning a redirect for JSON requests, `this.noteId` would stay null
 * and every subsequent autosave would POST again — silently multiplying one
 * note into dozens as the user types. That failure is invisible in the editor,
 * so it is guarded here rather than left to manual testing.
 */
class NoteJsonContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_storing_a_note_as_json_returns_its_new_id(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/notes', [
            'title' => 'Autosaved note',
            'color' => 'yellow',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $noteId = $response->json('note_id');

        $this->assertIsInt($noteId, 'store() must return note_id for JSON requests.');
        $this->assertDatabaseHas('notes', [
            'id' => $noteId,
            'user_id' => $user->id,
            'title' => 'Autosaved note',
        ]);
    }

    public function test_updating_a_note_as_json_returns_its_id(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)
            ->patchJson("/notes/{$note->id}", [
                'title' => 'Renamed',
                'color' => 'green',
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'note_id' => $note->id]);
    }

    /**
     * openEditor() populates every field from this payload, so a missing key
     * would silently reset that field on the next autosave.
     */
    public function test_show_returns_every_field_the_editor_populates(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->pinned()->create(['color' => 'purple']);

        $this->actingAs($user)
            ->getJson("/notes/{$note->id}/json")
            ->assertOk()
            ->assertJsonStructure([
                'id', 'title', 'content', 'color', 'is_pinned', 'is_archived', 'label_ids',
            ])
            ->assertJson([
                'id' => $note->id,
                'color' => 'purple',
                'is_pinned' => true,
            ]);
    }

    public function test_a_foreign_note_cannot_be_updated(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $note = Note::factory()->for($owner)->create();

        $this->actingAs($intruder)
            // A valid colour on purpose: validation runs before the controller's
            // policy check, so an invalid one would 422 and never prove the 403.
            ->patchJson("/notes/{$note->id}", ['title' => 'hijacked', 'color' => 'blue'])
            ->assertForbidden();
    }
}
