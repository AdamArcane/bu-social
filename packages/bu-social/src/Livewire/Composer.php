<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Support\ImageStore;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * bu's post composer. Drives the upstream publishing actions; it replaces the
 * module composer rather than editing it.
 */
final class Composer extends Component
{
    use WithFileUploads;

    public string $body = '';

    public ?UploadedFile $photo = null;

    public string $photoAlt = '';

    public string $audience = 'friends';

    public function mount(GetProfile $profiles, PrivacySettings $settings): void
    {
        $this->audience = $settings->postDefault($profiles->forUser((int) auth()->id()))->value;
    }

    /** How the writer would like people to respond: a ReplyWish value, or null for no preference. */
    public ?string $wish = null;

    /** The largest photo, in kilobytes; an animated GIF is kept as uploaded, so it gets more room. */
    private const PHOTO_KB = 5120;

    private const GIF_KB = 8192;

    public function publish(GetProfile $profiles, CreatePublication $create, PublishPublication $publish, ReplyWishes $wishes, ImageStore $images): void
    {
        $this->body = trim($this->body);
        $this->photoAlt = trim($this->photoAlt);

        $this->validate([
            'body' => [$this->photo === null ? 'required' : 'nullable', 'string', 'max:'.$this->maxLength()],
            'audience' => ['required', 'in:'.implode(',', array_keys(self::audiences()))],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:'.self::GIF_KB, 'dimensions:max_width=8000,max_height=8000', $this->photoWithinItsLimit(...)],
            // 'photoAlt' => ['required_with:photo', 'string', 'max:500'],
            'wish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], [
            'body.required' => __('Write something first.'),
            'body.max' => __('That is a little long. Try trimming it to :max characters.', ['max' => number_format($this->maxLength())]),
            'photo.image' => __('That file is not a photo we can show. Try a JPEG, PNG, WebP or GIF.'),
            'photo.mimetypes' => __('That file is not a photo we can show. Try a JPEG, PNG, WebP or GIF.'),
            'photo.max' => self::tooBig(),
            // 'photoAlt.required_with' => __('Describe the photo in a few words, so everyone can enjoy it.'),
        ]);

        $author = $profiles->forUser((int) auth()->id());
        $attributes = ['kind' => 'post', 'audience' => $this->audience, 'body' => $this->body];

        // Resized and re-encoded, then kept on the private disk: the photo route serves it
        // only to people the post is for. The upload itself is never kept.
        $path = null;
        if ($this->photo !== null) {
            $path = $images->store($this->photo, 'following-photos', 'photo', private: true, keepAnimation: true);
            if ($path === null) {
                throw ValidationException::withMessages(['photo' => __('The photo could not be saved. Try again.')]);
            }
        }

        try {
            DB::transaction(function () use ($author, $attributes, $path, $create, $publish, $wishes): void {
                $post = $path === null
                    ? $create->handle($author, $attributes)
                    : $create->withPhoto($author, $attributes, $path, $this->photoAlt);

                $publish->handle($author, $post);

                // A note to yourself invites no replies, so it carries no wish.
                $wishes->set(ReplyWishes::POST, (string) $post->getKey(), Level::read($this->audience) === Level::OnlyMe ? null : ReplyWish::tryFromInput($this->wish));
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                $images->disk(private: true)->delete($path);
            }

            throw $exception;
        }

        // The audience stays as chosen, so a run of posts to the same people needs one choice.
        $this->reset('body', 'photo', 'photoAlt', 'wish');
        $this->dispatch('bu-post-published');
    }

    /** Still photos are shrunk and re-encoded, so they stay at 5 MB; only a GIF may go up to 8. */
    private function photoWithinItsLimit(string $attribute, mixed $photo, Closure $fail): void
    {
        if ($photo instanceof UploadedFile && $photo->getMimeType() !== 'image/gif' && $photo->getSize() > self::PHOTO_KB * 1024) {
            $fail(self::tooBig());
        }
    }

    private static function tooBig(): string
    {
        return __('That file is too big. Photos can be up to 5 MB, and GIFs up to 8 MB.');
    }

    public function removePhoto(): void
    {
        $this->reset('photo', 'photoAlt');
        $this->resetValidation(['photo', 'photoAlt']);
    }

    public function render(): View
    {
        $audiences = self::audiences();
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());

        if (app(Circle::class)->count($viewer) === 0) {
            $audiences[Level::Circle->value]['hint'] = __('No one yet. Choose your people in Privacy.');
        }

        return view('bu::livewire.composer', [
            'audiences' => $audiences,
            'privacyUrl' => Route::has('bu.privacy') ? route('bu.privacy') : null,
            'maxLength' => $this->maxLength(),
        ]);
    }

    /** @return array<string, array{label: string, hint: string, icon: string}> */
    public static function audiences(): array
    {
        return collect(Level::forPosts())->mapWithKeys(fn (Level $level): array => [
            $level->value => ['label' => $level->label(), 'hint' => $level->hint(), 'icon' => $level->icon()],
        ])->all();
    }

    private function maxLength(): int
    {
        return max(1, (int) config('bu.compose.max_length', 5000));
    }
}
