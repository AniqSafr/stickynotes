<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'color',
        'is_pinned',
        'is_archived',
    ];

    /**
     * Cast content from JSON string to PHP array automatically.
     * So when you do $note->content you get an array, not a raw JSON string.
     */
    protected $casts = [
        'content' => 'array',
        'is_pinned' => 'boolean',
        'is_archived' => 'boolean',
    ];

    /**
     * Relationships
     */

    // A note belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // A note belongs to many labels (via note_labels pivot)
    public function labels()
    {
        return $this->belongsToMany(Label::class, 'note_labels');
    }

    /**
     * Query Scopes
     * Scopes let you chain reusable query conditions cleanly.
     * Usage: Note::active()->pinned()->get()
     */

    // Only return non-archived notes
    public function scopeActive($query)
    {
        return $query->where('is_archived', false);
    }

    // Only return archived notes
    public function scopeArchived($query)
    {
        return $query->where('is_archived', true);
    }

    // Only return pinned notes
    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Search notes by keyword in title or content.
     * Handles both SQLite (local) and PostgreSQL (production) syntax
     * because JSON casting differs between the two databases.
     *
     * Usage: Note::active()->search('keyword')->get()
     */
    public function scopeSearch($query, string $keyword)
    {
        $keyword = trim($keyword);

        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function ($q) use ($keyword) {

            // Always search in title — works the same on all databases
            $q->where('title', 'like', "%{$keyword}%");

            // Search inside content JSON — syntax differs per database
            $connection = config('database.default');

            if ($connection === 'pgsql') {
                // PostgreSQL: cast JSON column to text using :: operator
                $q->orWhereRaw("content::text ilike ?", ["%{$keyword}%"]);
            } else {
                // SQLite: use CAST() standard SQL syntax
                $q->orWhereRaw("CAST(content AS TEXT) LIKE ?", ["%{$keyword}%"]);
            }
        });
    }
}