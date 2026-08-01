<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     * Only these columns can be filled via create() or update()
     * This protects against mass assignment attacks.
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'provider',
        'provider_id',
    ];

    /**
     * Relationships
     */

    // A user has many notes
    public function notes()
    {
        return $this->hasMany(Note::class);
    }

    // A user has many labels
    public function labels()
    {
        return $this->hasMany(Label::class);
    }
}