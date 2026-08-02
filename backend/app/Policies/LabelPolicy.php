<?php

namespace App\Policies;

use App\Models\Label;
use App\Models\User;

class LabelPolicy
{
    /**
     * Only the owner may delete a label.
     * Prevents one user from deleting another user's labels.
     */
    public function delete(User $user, Label $label): bool
    {
        return $user->id === $label->user_id;
    }
}
