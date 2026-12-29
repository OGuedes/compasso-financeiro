<?php

namespace App\Policies;

use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    public function view(?User $user, Profile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    public function create(?User $user): bool
    {
        return (bool) $user;
    }

    public function update(?User $user, Profile $profile): bool
    {
        return $this->owns($user, $profile) && $profile->is_active;
    }

    public function delete(?User $user, Profile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    public function switch(?User $user, Profile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    protected function owns(?User $user, Profile $profile): bool
    {
        return (bool) $user && $user->id === $profile->user_id;
    }
}
