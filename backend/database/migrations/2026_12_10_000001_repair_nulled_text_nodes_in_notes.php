<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Repairs notes corrupted by TrimStrings (fixed in bootstrap/app.php): a
 * whitespace-only Tiptap text node was saved as "text": null, which makes the
 * editor discard the whole doc and open the note empty. The lost whitespace
 * was almost always one space, so that is what goes back.
 *
 * Writes through DB::table so updated_at is untouched and the grid order holds.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('notes')->whereNotNull('content')->orderBy('id')
            ->each(function ($note) {
                $doc = json_decode($note->content, true);
                if (! is_array($doc)) {
                    return;
                }

                $fixed = $this->repair($doc);
                if ($fixed !== $doc) {
                    DB::table('notes')->where('id', $note->id)->update(['content' => json_encode($fixed)]);
                }
            });
    }

    private function repair(array $node): array
    {
        if (($node['type'] ?? null) === 'text' && ($node['text'] ?? '') === '') {
            $node['text'] = ' ';
        }

        foreach ($node['content'] ?? [] as $i => $child) {
            if (is_array($child)) {
                $node['content'][$i] = $this->repair($child);
            }
        }

        return $node;
    }
};
