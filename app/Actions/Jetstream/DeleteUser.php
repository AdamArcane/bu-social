<?php

namespace App\Actions\Jetstream;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesUsers;
use Liberu\Foundation\Organizations\Models\Team;

/**
 * Deletes a member. The rows that hang off their profile go through foreign keys, and their uploaded
 * files go with the `User::deleting` hook; this removes what neither reaches: teams, sign-in
 * connections, API tokens and open sessions, none of which point at the user through a foreign key.
 */
final class DeleteUser implements DeletesUsers
{
    /**
     * @param  User  $user
     */
    public function delete($user): void
    {
        DB::transaction(function () use ($user): void {
            $user->teams()->detach();
            Team::query()->where('user_id', $user->getKey())->each(fn (Team $team) => $team->purge());
            $user->deleteProfilePhoto();
            $user->connectedAccounts->each->delete();
            $user->tokens->each->delete();
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
            $user->delete();
        });
    }
}
