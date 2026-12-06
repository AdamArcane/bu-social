<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Profile\ProfileDetails;
use Coven\Social\Support\Avatar;
use Coven\Social\Support\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Edit profile, inside the shell at /settings/profile: photo, name, handle and a line about
 * you. Who can see the profile lives on Privacy; email, password and sessions on Account.
 */
final class EditProfile extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $handle = '';

    public string $bio = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    /** The current photo is to go on save. */
    public bool $removePhoto = false;

    public bool $saved = false;

    public function mount(): void
    {
        $this->fillFromProfile();
    }

    public function updated(string $property): void
    {
        $this->saved = false;

        if ($property === 'photo') {
            $this->removePhoto = false;
            $this->validateOnly('photo', app(ProfileDetails::class)->rules($this->viewer()), app(ProfileDetails::class)->messages());
        }
    }

    public function save(ProfileDetails $details): void
    {
        $this->name = trim($this->name);
        $this->handle = ProfileDetails::normalHandle($this->handle);
        $this->bio = trim($this->bio);
        $profile = $this->viewer();

        $this->validate($details->rules($profile), $details->messages());

        $details->save(
            $profile,
            auth()->user(),
            $this->name,
            $this->handle,
            $this->bio,
            $this->photo instanceof TemporaryUploadedFile ? $this->photo : null,
            $this->removePhoto,
        );

        $this->photo = null;
        $this->removePhoto = false;
        $this->fillFromProfile();
        $this->saved = true;
    }

    /** Drop a chosen photo, or mark the saved one to be taken off. */
    public function clearPhoto(): void
    {
        $this->saved = false;

        if ($this->photo !== null) {
            $this->photo = null;
            $this->resetErrorBag('photo');

            return;
        }

        $this->removePhoto = true;
    }

    public function render(): View
    {
        $profile = $this->viewer();
        $current = $this->removePhoto ? null : Avatar::url($profile, auth()->user());

        return view('coven::livewire.edit-profile', [
            'currentAvatar' => $current,
            'hasPhoto' => $this->photo !== null || $current !== null,
            'bioLimit' => ProfileDetails::BIO_LIMIT,
            'profileUrl' => Navigation::ownProfileUrl(),
            'privacyUrl' => Route::has('coven.privacy') ? route('coven.privacy') : null,
            'accountUrl' => Navigation::accountUrl(),
        ])->layout('coven::layouts.app', ['title' => __('Edit profile')]);
    }

    private function fillFromProfile(): void
    {
        $profile = $this->viewer();
        $this->name = (string) auth()->user()->getAttribute('name');
        $this->handle = (string) $profile->handle;
        $this->bio = is_string($profile->bio) ? $profile->bio : '';
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
