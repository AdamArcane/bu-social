<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Filament\Http;

use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Feed\Actions\GetFollowingPosts;
use Liberu\SocialNetwork\Feed\Filament\Pages\Entries;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShowFollowingPhoto
{
    public function __invoke(string $postId, GetProfile $get, GetFollowingPosts $posts): StreamedResponse
    {
        abort_unless(Entries::canAccess(), 403);
        $viewer = $get->forUser(auth()->id());
        $post = $posts->query($viewer)->whereNotNull('photo_path')->findOrFail($postId);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($post->photo_path), 404);
        $contentType = $disk->mimeType($post->photo_path);
        abort_unless(in_array($contentType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($post->photo_path, headers: [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
