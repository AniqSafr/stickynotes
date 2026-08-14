<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The notes grid means "most recently CHANGED first", not "most recently
 * created". These tests pin that, plus the two subtleties that make it real:
 * a label-only edit must still bump the note, and merely opening one must not.
 */
class NoteOrderingTest extends TestCase
{
    use RefreshDatabase;

    private function titlesFrom($response, string $key): array
    {
        return $response->viewData($key)->pluck('title')->all();
    }

    public function test_unpinned_notes_are_ordered_by_updated_at_not_created_at(): void
    {
        $user = User::factory()->create();

        // Deliberately inverted: the OLDEST note by created_at is the NEWEST by
        // updated_at, so a created_at sort would produce the opposite order.
        Note::factory()->for($user)->create([
            'title' => 'edited recently',
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subMinute(),
        ]);

        Note::factory()->for($user)->create([
            'title' => 'created recently',
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subDays(5),
        ]);

        $response = $this->actingAs($user)->get('/notes');

        $response->assertOk();
        $this->assertSame(
            ['edited recently', 'created recently'],
            $this->titlesFrom($response, 'unpinnedNotes')
        );
    }

    public function test_pinned_section_is_ordered_by_updated_at_too(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->pinned()->create([
            'title' => 'stale pin',
            'updated_at' => now()->subDays(3),
        ]);

        Note::factory()->for($user)->pinned()->create([
            'title' => 'fresh pin',
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/notes');

        $this->assertSame(
            ['fresh pin', 'stale pin'],
            $this->titlesFrom($response, 'pinnedNotes')
        );
    }

    public function test_editing_an_old_note_moves_it_to_the_top(): void
    {
        $user = User::factory()->create();

        $old = Note::factory()->for($user)->create([
            'title' => 'old',
            'updated_at' => now()->subYear(),
        ]);
        // A few minutes back, not now(): the PATCH below stamps now(), and
        // Laravel's second-precision timestamps would otherwise tie.
        Note::factory()->for($user)->create([
            'title' => 'new',
            'updated_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($user)->patchJson("/notes/{$old->id}", [
            'title' => 'old, now edited',
            'color' => 'blue',
        ])->assertOk();

        $response = $this->actingAs($user)->get('/notes');

        $this->assertSame(
            ['old, now edited', 'new'],
            $this->titlesFrom($response, 'unpinnedNotes')
        );
    }

    /**
     * sync() writes the note_labels pivot and never touches notes.updated_at,
     * so without the explicit touch() in NoteController::update() a label-only
     * edit would silently fail to reorder.
     */
    public function test_attaching_a_label_alone_bumps_updated_at(): void
    {
        $user = User::factory()->create();
        $label = Label::factory()->for($user)->create();

        $note = Note::factory()->for($user)->create([
            'title' => 'unchanged text',
            'color' => 'yellow',
            'updated_at' => now()->subYear(),
        ]);
        $before = $note->updated_at;

        // Same title and colour as the existing row — ONLY the label changes.
        $this->actingAs($user)->patchJson("/notes/{$note->id}", [
            'title' => 'unchanged text',
            'color' => 'yellow',
            'label_ids' => [$label->id],
        ])->assertOk();

        $this->assertTrue(
            $note->fresh()->updated_at->greaterThan($before),
            'A label-only edit should still move the note to the top of the grid.'
        );
    }

    public function test_detaching_a_label_alone_bumps_updated_at(): void
    {
        $user = User::factory()->create();
        $label = Label::factory()->for($user)->create();

        $note = Note::factory()->for($user)->create([
            'title' => 'unchanged text',
            'color' => 'yellow',
            'updated_at' => now()->subYear(),
        ]);
        $note->labels()->attach($label);
        $before = $note->fresh()->updated_at;

        $this->actingAs($user)->patchJson("/notes/{$note->id}", [
            'title' => 'unchanged text',
            'color' => 'yellow',
            'label_ids' => [],
        ])->assertOk();

        $this->assertTrue($note->fresh()->updated_at->greaterThan($before));
    }

    /**
     * The counterpart guard: a save that changes nothing must NOT reorder the
     * grid, or every note you merely opened would drift to the top. Eloquent's
     * dirty check handles this server-side; notes.js's snapshot comparison
     * stops the request being sent at all.
     */
    public function test_an_identical_update_does_not_bump_updated_at(): void
    {
        $user = User::factory()->create();

        $note = Note::factory()->for($user)->create([
            'title' => 'same',
            'color' => 'pink',
            'updated_at' => now()->subYear(),
        ]);
        $before = $note->updated_at;

        $this->actingAs($user)->patchJson("/notes/{$note->id}", [
            'title' => 'same',
            'content' => $note->content,
            'color' => 'pink',
            'is_pinned' => false,
            'label_ids' => [],
        ])->assertOk();

        $this->assertTrue(
            $note->fresh()->updated_at->equalTo($before),
            'A no-op save must leave updated_at alone.'
        );
    }

    /**
     * Laravel stores timestamps at second precision, so two notes touched in
     * the same second tie on updated_at. Without the id tiebreak the database
     * returns them in whatever order it likes and the grid visibly reshuffles
     * between reloads.
     */
    public function test_notes_sharing_an_updated_at_fall_back_to_newest_id(): void
    {
        $user = User::factory()->create();
        $sameMoment = now()->subHour();

        $first = Note::factory()->for($user)->create([
            'title' => 'first', 'updated_at' => $sameMoment,
        ]);
        $second = Note::factory()->for($user)->create([
            'title' => 'second', 'updated_at' => $sameMoment,
        ]);
        $this->assertGreaterThan($first->id, $second->id);

        $response = $this->actingAs($user)->get('/notes');

        $this->assertSame(
            ['second', 'first'],
            $this->titlesFrom($response, 'unpinnedNotes')
        );
    }

    public function test_archive_page_is_ordered_by_updated_at(): void
    {
        $user = User::factory()->create();

        Note::factory()->for($user)->archived()->create([
            'title' => 'archived long ago',
            'updated_at' => now()->subDays(9),
        ]);
        Note::factory()->for($user)->archived()->create([
            'title' => 'archived just now',
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/notes/archive');

        $response->assertOk();
        $this->assertSame(
            ['archived just now', 'archived long ago'],
            $this->titlesFrom($response, 'notes')
        );
    }
}
