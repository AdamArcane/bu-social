<?php

use App\Providers\AccountDeletionServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AppPanelProvider;
use App\Providers\RegistrationServiceProvider;
use App\Providers\SocialNetworkAuthorizationServiceProvider;
use App\Providers\StorageServiceProvider;
use bu\Social\buServiceProvider;
use Liberu\Foundation\ModuleManager\ModuleManagerServiceProvider;

return [
    ModuleManagerServiceProvider::class,
    RegistrationServiceProvider::class,
    AccountDeletionServiceProvider::class,
    SocialNetworkAuthorizationServiceProvider::class,
    StorageServiceProvider::class,
    AdminPanelProvider::class,
    AppPanelProvider::class,
    buServiceProvider::class,
];
