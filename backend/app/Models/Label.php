<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Label extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'color',
    ];

    /**
     * Relationships
     */

    // A label belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // A label belongs to many notes (via note_labels pivot)
    public function notes()
    {
        return $this->belongsToMany(Note::class, 'note_labels');
    }
}