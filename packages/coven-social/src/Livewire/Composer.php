<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Encouragement\ReplyWish;
use Coven\Social\Encouragement\ReplyWishes;
use Coven\Social\Privacy\Circle;
use Coven\Social\Privacy\Level;
use Coven\Social\Privacy\PrivacySettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Coven's post composer. Drives the upstream publishing actions; it replaces the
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

    public function publish(GetProfile $profiles, CreatePublication $create, PublishPublication $publish, ReplyWishes $wishes): void
    {
        $this->body = trim($this->body);
        $this->photoAlt = trim($this->photoAlt);

        $this->validate([
            'body' => [$this->photo === null ? 'required' : 'nullable', 'string', 'max:'.$this->maxLength()],
            'audience' => ['required', 'in:'.implode(',', array_keys(self::audiences()))],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'photoAlt' => ['required_with:photo', 'string', 'max:500'],
            'wish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], [
            'body.required' => __('Write something first.'),
            'body.max' => __('That is a little long. Try trimming it to :max characters.', ['max' => number_format($this->maxLength())]),
            'photo.image' => __('That file is not a photo we can show. Try a JPEG, PNG or WebP.'),
            'photo.mimetypes' => __('That file is not a photo we can show. Try a JPEG, PNG or WebP.'),
            'photo.max' => __('That photo is over 5 MB. Try a smaller one.'),
            'photoAlt.required_with' => __('Describe the photo in a few words, so everyone can enjoy it.'),
        ]);

        $author = $profiles->forUser((int) auth()->id());
        $attributes = ['kind' => 'post', 'audience' => $this->audience, 'body' => $this->body];

        // Photos are stored the way the following feed stores them, so its photo route serves them.
        $path = null;
        if ($this->photo !== null) {
            $path = $this->photo->store('following-photos', ['disk' => 'local', 'visibility' => 'private']);
            if ($path === false) {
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
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        // The audience stays as chosen, so a run of posts to the same people needs one choice.
        $this->reset('body', 'photo', 'photoAlt', 'wish');
        $this->dispatch('coven-post-published');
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

        return view('coven::livewire.composer', [
            'audiences' => $audiences,
            'privacyUrl' => Route::has('coven.privacy') ? route('coven.privacy') : null,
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
        return max(1, (int) config('coven.compose.max_length', 5000));
    }
}
