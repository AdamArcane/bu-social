<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Digest\DigestPreferences;
use bu\Social\Digest\DigestSettings;
use bu\Social\Profile\CoverEdit;
use bu\Social\Livewire\Forms\AboutForm;
use bu\Social\Profile\ProfileAbout;
use bu\Social\Profile\ProfileDetails;
use bu\Social\Support\Avatar;
use bu\Social\Support\Navigation;
use bu\Social\Support\ProfileCover;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Edit profile, inside the shell at /settings/profile: photo, name, handle and a line about
 * you. Everything else about the account lives on Settings.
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

    /** @var TemporaryUploadedFile|null */
    public $coverPhoto = null;

    /** The current cover is to go on save. */
    public bool $removeCover = false;

    /** Where the cover sits in its band, in percent from the top left, and how far it is zoomed in. */
    public float|int $coverX = 50;

    public float|int $coverY = 50;

    public float|int $coverZoom = 1;

    public AboutForm $about;

    public bool $saved = false;

    /** Whether the digest email is on. Saved the moment it is switched. */
    public bool $digest = true;

    public function mount(DigestPreferences $digests, ProfileAbout $about): void
    {
        $this->fillFromProfile();
        $this->about->load($about, $this->viewer());
        $this->digest = $digests->wants((string) $this->viewer()->getKey());
    }

    public function updatedDigest(DigestPreferences $digests): void
    {
        $digests->set((string) $this->viewer()->getKey(), $this->digest);
    }

    public function updated(string $property): void
    {
        $this->saved = false;

        if ($property === 'photo') {
            $this->removePhoto = false;
            $this->validateOnly('photo', app(ProfileDetails::class)->rules($this->viewer()), app(ProfileDetails::class)->messages());
        }

        if ($property === 'coverPhoto') {
            $this->removeCover = false;
            $this->resetCoverPosition();

            try {
                $this->validateOnly('coverPhoto', ProfileCover::rules(), ProfileCover::messages());
            } catch (ValidationException $invalid) {
                // A file that cannot be a cover is not left sitting in the band.
                $this->coverPhoto = null;

                throw $invalid;
            }
        }
    }

    public function save(ProfileDetails $details, ProfileAbout $about): void
    {
        $this->name = trim($this->name);
        $this->handle = ProfileDetails::normalHandle($this->handle);
        $this->bio = trim($this->bio);
        $profile = $this->viewer();

        $this->validate([...$details->rules($profile), ...ProfileCover::rules()], [...$details->messages(), ...ProfileCover::messages()]);
        $this->about->check($about);


        $details->save(
            $profile,
            auth()->user(),
            $this->name,
            $this->handle,
            $this->bio,
            $this->photo instanceof TemporaryUploadedFile ? $this->photo : null,
            $this->removePhoto,
            new CoverEdit(
                $this->coverPhoto instanceof TemporaryUploadedFile ? $this->coverPhoto : null,
                $this->removeCover,
                (float) $this->coverX,
                (float) $this->coverY,
                (float) $this->coverZoom,
            ),
        );

        $this->about->save($about, $profile);

        $this->photo = null;
        $this->removePhoto = false;
        $this->coverPhoto = null;
        $this->removeCover = false;
        $this->fillFromProfile();
        $this->about->load($about, $profile->refresh());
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

    /** Drop a chosen cover and go back to the saved one, or mark the saved one to be taken off. */
    public function clearCover(): void
    {
        $this->saved = false;

        if ($this->coverPhoto !== null) {
            $this->coverPhoto = null;
            $this->resetErrorBag('coverPhoto');
            $this->fillCoverFromProfile();

            return;
        }

        $this->removeCover = true;
    }

    public function render(DigestSettings $digestSettings, ProfileAbout $about): View
    {
        $profile = $this->viewer();
        $current = $this->removePhoto ? null : Avatar::url($profile, auth()->user());
        $cover = $this->removeCover ? null : ProfileCover::for($profile);
        $chosenCover = $this->coverPhoto instanceof TemporaryUploadedFile && $this->coverPhoto->isPreviewable() ? $this->coverPhoto->temporaryUrl() : null;

        return view('bu::livewire.edit-profile', [
            'currentAvatar' => $current,
            'hasPhoto' => $this->photo !== null || $current !== null,
            'coverUrl' => $chosenCover ?? $cover['url'] ?? null,
            'bioLimit' => ProfileDetails::BIO_LIMIT,
            'aboutChoices' => ['reason' => $about->reasons(), 'seeking' => $about->seeking()],
            'aboutLevels' => $about->levelChoices(),
            'aboutQuestion' => $about->question(),
            'interestsMax' => (int) config('bu.profile.interests_max'),
            'profileUrl' => Navigation::ownProfileUrl(),
            'digestPeriod' => $digestSettings->cadence()->word(),
        ])->layout('bu::layouts.app', ['title' => __('Edit profile')]);
    }

    private function fillFromProfile(): void
    {
        $profile = $this->viewer();
        $this->name = (string) auth()->user()->getAttribute('name');
        $this->handle = (string) $profile->handle;
        $this->bio = is_string($profile->bio) ? $profile->bio : '';
        $this->fillCoverFromProfile();
    }

    private function fillCoverFromProfile(): void
    {
        $cover = ProfileCover::for($this->viewer());
        $this->coverX = $cover['x'] ?? 50;
        $this->coverY = $cover['y'] ?? 50;
        $this->coverZoom = $cover['zoom'] ?? 1;
    }

    private function resetCoverPosition(): void
    {
        $this->coverX = 50;
        $this->coverY = 50;
        $this->coverZoom = 1;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
