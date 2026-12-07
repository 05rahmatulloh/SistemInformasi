<?php
namespace App\Policies;

use App\Models\User;

class UserPolicy {
    public function viewAny(User $u): bool { return $u->role === 'admin'; }
    public function create(User $u): bool  { return $u->role === 'admin'; }
    public function update(User $u, User $target): bool { return $u->role === 'admin'; }

    /** Admin tidak boleh menghapus akunnya sendiri. */
    public function delete(User $u, User $target): bool {
        return $u->role === 'admin' && $u->id !== $target->id;
    }
}
