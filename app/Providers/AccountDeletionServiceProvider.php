<?php

namespace App\Providers;

use App\Actions\Jetstream\DeleteUser;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;

final class AccountDeletionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Jetstream::deleteUsersUsing(DeleteUser::class);
    }
}
