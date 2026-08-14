<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /notes/{note}/window — the standalone single-note page opened in its own
 * browser window by double-clicking a card.
 */
class NoteWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_their_note_in_a_window(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create(['title' => 'Shopping list']);

        $this->actingAs($user)
            ->get("/notes/{$note->id}/window")
            ->assertOk()
            ->assertViewIs('notes.window')
            ->assertViewHas('note', fn ($viewNote) => $viewNote->id === $note->id)
            ->assertSee('Shopping list', escape: false);
    }

    /**
     * The window route must authorize in its own right. The page it renders
     * prints the note's title, so relying on the /json fetch it makes
     * afterwards would leak that title to a stranger first.
     */
    public function test_a_foreign_note_is_forbidden(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $note = Note::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->get("/notes/{$note->id}/window")
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $note = Note::factory()->create();

        $this->get("/notes/{$note->id}/window")
            ->assertRedirect('/login');
    }

    /**
     * The window page must not drag the grid chrome along — a sidebar or a
     * second copy of the editor modal inside a 420px popup would be broken,
     * and two #tiptap-editor elements on one page would fight over the mount.
     */
    public function test_window_page_omits_the_app_chrome(): void
    {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create();

        $response = $this->actingAs($user)->get("/notes/{$note->id}/window");

        $response->assertDontSee('id="note-editor-modal"', escape: false);
        $response->assertSee('data-note-window', escape: false);
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'id="tiptap-editor"'),
            'The window page must mount exactly one Tiptap editor.'
        );
    }
}
