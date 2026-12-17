<?php

namespace Modules\Member\Policies;

use App\Models\User;
use Modules\Member\Models\Person;

class PersonPolicy
{
    public function view(User $user, Person $person): bool
    {
        return Person::visibleTo($user)->whereKey($person->id)->exists();
    }

    /** Email, phone, UPI ID and travel details: whoever added them, or organises a trip they are on. */
    public function viewDetails(User $user, Person $person): bool
    {
        return $person->user_id === $user->id || $this->looksAfter($user, $person);
    }

    /** Account holders manage their own details. */
    public function update(User $user, Person $person): bool
    {
        return ! $person->hasAccount() && $this->looksAfter($user, $person);
    }

    public function delete(User $user, Person $person): bool
    {
        return ! $person->hasAccount() && $person->created_by === $user->id && $person->memberships()->doesntExist();
    }

    /** Merging moves every trip this person is on, so all of them must be the user's own. */
    public function merge(User $user, Person $person): bool
    {
        return ! $person->hasAccount()
            && $this->looksAfter($user, $person)
            && $person->memberships()->whereDoesntHave('trip', fn ($t) => $t->withTrashed()->where('user_id', $user->id))->doesntExist();
    }

    private function looksAfter(User $user, Person $person): bool
    {
        return once(fn () => $person->created_by === $user->id
            || $person->memberships()->whereHas('trip', fn ($t) => $t->where('user_id', $user->id))->exists());
    }
}
