<?php

declare(strict_types=1);

namespace Liberu\SocialNetwork\Feed\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Throwable;

final readonly class PublishFollowingPost
{
    public function __construct(private CreatePublication $create, private PublishPublication $publish) {}

    public function handle(Profile $author, string $body, ?UploadedFile $photo, string $alt): void
    {
        $attributes = ['kind' => 'post', 'audience' => 'followers', 'body' => $body];
        $path = null;

        if ($photo !== null) {
            $path = $photo->store('following-photos', ['disk' => 'local', 'visibility' => 'private']);

            if ($path === false) {
                throw ValidationException::withMessages(['photo' => 'The photo could not be saved. Try again.']);
            }
        }

        try {
            DB::transaction(function () use ($author, $attributes, $path, $alt): void {
                $post = $path === null
                    ? $this->create->handle($author, $attributes)
                    : $this->create->withPhoto($author, $attributes, $path, $alt);

                $this->publish->handle($author, $post);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }
}
