<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use bu\Social\Support\ImageStore;
use bu\Social\Support\ProfileCover;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\UpdateProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * How a member is known: name, handle, a line about them and a photo. The welcome flow and
 * the Edit profile page both write these, so the rules and the save live in one place.
 */
final class ProfileDetails
{
    public const BIO_LIMIT = 280;

    public function __construct(private readonly UpdateProfile $update, private readonly ImageStore $images) {}

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(Profile $profile): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'handle' => [
                'required', 'regex:/^[a-z0-9_]{3,32}$/',
                Rule::unique($profile->getTable(), 'handle')->ignore($profile->getKey()),
            ],
            'bio' => ['nullable', 'string', 'max:'.self::BIO_LIMIT],
            'photo' => ['nullable', 'image', 'max:4096', 'dimensions:min_width=64,min_height=64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Please add a name, even a nickname.'),
            'handle.required' => __('Please choose a handle.'),
            'handle.regex' => __('Use 3 to 32 letters, numbers or underscores.'),
            'handle.unique' => __('Someone already has that handle. Try another?'),
            'photo.image' => __('That file is not a photo we can use. Try a JPG or PNG.'),
            'photo.max' => __('That photo is a little large. Please choose one under 4 MB.'),
            'photo.dimensions' => __('That photo is very small. Please choose one at least 64 pixels across.'),
        ];
    }

    /** The same tidy-up both forms apply before validating: trimmed, lower-case, no leading @. */
    public static function normalHandle(string $handle): string
    {
        return mb_strtolower(ltrim(trim($handle), '@'));
    }

    /**
     * @param  bool  $removePhoto  clear the current photo (ignored when a new one is given)
     * @param  CoverEdit|null  $cover  what was done to the cover photo; null leaves it alone
     */
    public function save(Profile $profile, Authenticatable&Model $user, string $name, string $handle, string $bio, ?TemporaryUploadedFile $photo, bool $removePhoto = false, ?CoverEdit $cover = null): void
    {
        $previous = is_string($profile->avatar_path) && $profile->avatar_path !== '' && ! str_starts_with($profile->avatar_path, 'http')
            ? $profile->avatar_path
            : null;

        $previousCover = ProfileCover::path($profile);
        $coverPath = $previousCover;

        DB::transaction(function () use ($profile, $user, $name, $handle, $bio, $photo, $removePhoto, $cover, &$coverPath): void {
            $attributes = ['handle' => $handle, 'bio' => $bio !== '' ? $bio : null];

            if ($photo instanceof TemporaryUploadedFile) {
                // Resized and re-encoded; the upload itself is never kept.
                $stored = $this->images->store($photo, 'avatars', 'avatar');

                if ($stored === null) {
                    throw ValidationException::withMessages(['photo' => __('That photo could not be saved. Try another one.')]);
                }

                $attributes['avatar_path'] = $stored;
            } elseif ($removePhoto) {
                $attributes['avatar_path'] = null;
            }

            if ($cover instanceof CoverEdit) {
                $coverPath = $this->coverPath($cover, $coverPath);
                $attributes['attributes'] = [...ProfileCover::withoutCover($profile), ...$this->coverAttributes($cover, $coverPath)];
            }

            $this->update->handle($profile, $attributes);
            $user->forceFill(['name' => $name])->save();
        });

        // A replaced or removed upload is no longer anyone's photo.
        if ($previous !== null && ($photo instanceof TemporaryUploadedFile || $removePhoto)) {
            $this->images->disk()->delete($previous);
        }

        if ($previousCover !== $coverPath) {
            ProfileCover::forget($previousCover);
        }
    }

    /**
     * The cover file after this edit: the new upload, none, or the one already kept.
     *
     * @throws ValidationException when the upload cannot be read as an image
     */
    private function coverPath(CoverEdit $cover, ?string $current): ?string
    {
        if ($cover->photo instanceof TemporaryUploadedFile) {
            // Resized and re-encoded, with no crop: the whole photo is kept and the position is only saved.
            return $this->images->store($cover->photo, ProfileCover::DIRECTORY, 'cover')
                ?? throw ValidationException::withMessages(['coverPhoto' => __('That photo could not be saved. Try another one.')]);
        }

        return $cover->remove ? null : $current;
    }

    /**
     * @return array<string, mixed>
     */
    private function coverAttributes(CoverEdit $cover, ?string $path): array
    {
        return $path === null ? [] : [
            'cover_path' => $path,
            'cover_x' => $cover->x,
            'cover_y' => $cover->y,
            'cover_zoom' => $cover->zoom,
        ];
    }
}
