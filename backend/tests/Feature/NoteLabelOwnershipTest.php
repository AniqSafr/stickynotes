<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A note may only carry labels its own owner created.
 *
 * Store/UpdateNoteRequest used a bare `exists:labels,id`, which asks whether a
 * label exists ANYWHERE rather than whether it belongs to the requester. A
 * crafted request could therefore attach another user's label to your own note,
 * which rendered THEIR label name and colour on YOUR card (label names are
 * exactly the sensitive kind — "Job applications", "Medical") and inflated the
 * note count beside that label in their sidebar.
 *
 * Not reachable from the UI, which only ever offers your own labels — but label
 * ids are sequential integers, so guessing one is trivial. Harmless while this
 * is a single-account app; a real hole the day a second user exists.
 */
class NoteLabelOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_a_note_rejects_a_foreign_label(): void
    {
        $victim = User::factory()->create();
        $victimLabel = Label::factory()->for($victim)->create(['name' => 'Job applications']);

        $attacker = User::factory()->create();
        $note = Note::factory()->for($attacker)->create();

        $this->actingAs($attacker)
            ->patchJson("/notes/{$note->id}", [
                'title' => 'my note',
                'color' => 'yellow',
                'label_ids' => [$victimLabel->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('label_ids.0');

        $this->assertSame(0, $note->fresh()->labels()->count());
        $this->assertDatabaseMissing('note_labels', [
            'note_id' => $note->id,
            'label_id' => $victimLabel->id,
        ]);
    }

    public function test_creating_a_note_rejects_a_foreign_label(): void
    {
        $victim = User::factory()->create();
        $victimLabel = Label::factory()->for($victim)->create();

        $attacker = User::factory()->create();

        $this->actingAs($attacker)
            ->postJson('/notes', [
                'title' => 'my note',
                'color' => 'yellow',
                'label_ids' => [$victimLabel->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('label_ids.0');

        $this->assertDatabaseMissing('notes', ['user_id' => $attacker->id]);
    }

    /** Regression guard: the ordinary path must still work. */
    public function test_a_user_can_still_attach_their_own_labels(): void
    {
        $user = User::factory()->create();
        $mine = Label::factory()->for($user)->create();
        $alsoMine = Label::factory()->for($user)->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)
            ->patchJson("/notes/{$note->id}", [
                'title' => 'my note',
                'color' => 'yellow',
                'label_ids' => [$mine->id, $alsoMine->id],
            ])
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            [$mine->id, $alsoMine->id],
            $note->fresh()->labels->pluck('id')->all()
        );
    }

    public function test_a_note_can_still_be_saved_with_no_labels(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $this->actingAs($user)
            ->patchJson("/notes/{$note->id}", [
                'title' => 'my note',
                'color' => 'yellow',
                'label_ids' => [],
            ])
            ->assertOk();

        $this->assertSame(0, $note->fresh()->labels()->count());
    }
}
