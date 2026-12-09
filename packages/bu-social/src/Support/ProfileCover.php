<?php

declare(strict_types=1);

namespace bu\Social\Support;

use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A member's cover photo, the wide picture above their name. The whole photo is kept; the crop is
 * only a saved position and zoom, so it can be moved again later. Both live in the profile's own
 * `attributes` column beside whatever else is kept there, and the file is on the public disk like
 * the avatar, resized and re-encoded by ImageStore.
 */
final class ProfileCover
{
    public const DIRECTORY = 'covers';

    /** Largest upload, in kilobytes. It is shrunk to a few hundred before it is kept. */
    public const MAX_KILOBYTES = 5120;

    /** Narrowest upload, in pixels: anything smaller blurs when stretched across the page. */
    public const MIN_WIDTH = 600;

    /** Largest edge of an upload, in pixels. */
    public const MAX_EDGE = 8000;

    public const MIN_ZOOM = 1;

    public const MAX_ZOOM = 3;

    /** @var list<string> */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** The keys this class owns inside the profile's attributes. */
    public const KEYS = ['cover_path', 'cover_x', 'cover_y', 'cover_zoom'];

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'coverPhoto' => ['nullable', 'image', 'mimetypes:'.implode(',', self::TYPES), 'max:'.self::MAX_KILOBYTES, 'dimensions:min_width='.self::MIN_WIDTH.',max_width='.self::MAX_EDGE.',max_height='.self::MAX_EDGE],
            'coverX' => ['required', 'numeric', 'between:0,100'],
            'coverY' => ['required', 'numeric', 'between:0,100'],
            'coverZoom' => ['required', 'numeric', 'between:'.self::MIN_ZOOM.','.self::MAX_ZOOM],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $unusable = __('That file is not a photo we can show. Try a JPEG, PNG or WebP.');
        $position = __('That position is outside the photo. Try moving it again.');

        return [
            'coverPhoto.image' => $unusable,
            'coverPhoto.mimetypes' => $unusable,
            'coverPhoto.max' => __('That photo is a little large. Covers can be up to 5 MB.'),
            'coverPhoto.dimensions' => __('Use a photo at least :min pixels wide and no more than :max pixels on any side.', ['min' => self::MIN_WIDTH, 'max' => self::MAX_EDGE]),
            'coverX.between' => $position,
            'coverY.between' => $position,
            'coverZoom.between' => __('Zoom between 100% and 300%.'),
        ];
    }

    /** The stored cover file, or null when the member has none. */
    public static function path(Profile $profile): ?string
    {
        $path = self::stored($profile)['cover_path'] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * What the cover component needs to draw it, or null when there is no cover.
     *
     * @return array{url: string, x: float|int, y: float|int, zoom: float|int}|null
     */
    public static function for(Profile $profile): ?array
    {
        $path = self::path($profile);

        if ($path === null) {
            return null;
        }

        $stored = self::stored($profile);

        return [
            'url' => Avatar::local(Storage::disk(ImageStore::diskName())->url($path)),
            'x' => $stored['cover_x'] ?? 50,
            'y' => $stored['cover_y'] ?? 50,
            'zoom' => $stored['cover_zoom'] ?? 1,
        ];
    }

    /**
     * Everything else in the profile's attributes, left as it is.
     *
     * @return array<string, mixed>
     */
    public static function withoutCover(Profile $profile): array
    {
        return array_diff_key(self::stored($profile), array_flip(self::KEYS));
    }

    /** Removes a replaced or discarded cover file. A missing file is not an error. */
    public static function forget(?string $path): void
    {
        if ($path !== null) {
            app(ImageStore::class)->disk()->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function stored(Profile $profile): array
    {
        $attributes = $profile->getAttribute('attributes');

        return is_array($attributes) ? $attributes : [];
    }
}
