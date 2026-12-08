<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Embeds\Embed;
use bu\Social\Embeds\EmbedThumbnails;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Feed\Edits;
use bu\Social\Livewire\Forms\VideoField;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Support\ImageStore;
use bu\Social\Video\InvalidVideo;
use bu\Social\Video\StoredVideo;
use bu\Social\Video\VideoStore;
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
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * bu's post composer. Drives the upstream publishing actions; it replaces the
 * module composer rather than editing it. Given a post of the writer's own it edits that post
 * instead, with the same rules for the words, the audience, the photo's description and the video.
 */
final class Composer extends Component
{
    use WithFileUploads;

    public string $body = '';

    public ?UploadedFile $photo = null;

    public string $photoAlt = '';

    public string $audience = 'friends';

    /** The post being edited, when this is not a new one. */
    #[Locked]
    public ?string $editing = null;

    /** Where the edited post's current photo is shown from, and what describes it. */
    #[Locked]
    public ?string $existingPhoto = null;

    #[Locked]
    public string $existingAlt = '';

    public bool $removeExisting = false;

    /** A video from another site, pasted as a link. */
    public VideoField $video;

    /** A video file the writer chose. Its length is read when it arrives, so a wrong one is refused at once. */
    public ?UploadedFile $videoFile = null;

    #[Locked]
    public ?int $videoSeconds = null;

    /** The edited post's uploaded video, shown from the app's own address. */
    #[Locked]
    public ?string $existingVideo = null;

    #[Locked]
    public ?int $existingVideoSeconds = null;

    public bool $removeExistingVideo = false;

    public function mount(GetProfile $profiles, PrivacySettings $settings, ?string $post = null): void
    {
        $author = $profiles->forUser((int) auth()->id());
        $this->audience = $settings->postDefault($author)->value;

        if ($post === null) {
            return;
        }

        // Looked up among the writer's own posts: upstream's gate does not check who wrote one.
        $publication = Publication::query()->where('kind', 'post')->where('author_profile_id', $author->getKey())->findOrFail($post);
        $this->editing = (string) $publication->getKey();
        $this->body = (string) $publication->body;
        $this->audience = Level::read((string) $publication->audience)->value;

        $this->video->load(Embed::fromModel($publication));

        if ($publication->video_path !== null) {
            $this->existingVideo = route('bu.post.video', ['post' => $this->editing]);
            $this->existingVideoSeconds = (int) $publication->video_seconds;
        }

        if ($publication->photo_path !== null) {
            $this->existingPhoto = route('bu.post.photo', ['post' => $this->editing]);
            $this->existingAlt = (string) $publication->photo_alt;
            $this->photoAlt = $this->existingAlt;
        }
    }

    /** How the writer would like people to respond: a ReplyWish value, or null for no preference. */
    public ?string $wish = null;

    /** The largest photo, in kilobytes; an animated GIF is kept as uploaded, so it gets more room. */
    private const PHOTO_KB = 5120;

    private const GIF_KB = 8192;

    public function publish(GetProfile $profiles, CreatePublication $create, PublishPublication $publish, ReplyWishes $wishes, ImageStore $images, EmbedThumbnails $thumbnails, VideoStore $videos): void
    {
        $this->validateInput();

        $author = $profiles->forUser((int) auth()->id());
        $attributes = ['kind' => 'post', 'audience' => $this->audience, 'body' => $this->body];

        $path = $this->storedPhoto($images);
        $embed = $this->video->embed();
        $thumbnail = $thumbnails->fetch($embed);
        $video = $this->storedVideo($videos);

        try {
            DB::transaction(function () use ($author, $attributes, $path, $embed, $thumbnail, $video, $create, $publish, $wishes): void {
                $post = $path === null
                    ? $create->handle($author, $attributes)
                    : $create->withPhoto($author, $attributes, $path, $this->photoAlt);

                if ($embed !== null) {
                    $post->forceFill(Embed::columns($embed, $thumbnail))->save();
                }

                if ($video !== null) {
                    $post->forceFill(['video_path' => $video->path, 'video_seconds' => $video->seconds])->save();
                }

                $publish->handle($author, $post);

                // A note to yourself invites no replies, so it carries no wish.
                $wishes->set(ReplyWishes::POST, (string) $post->getKey(), Level::read($this->audience) === Level::OnlyMe ? null : ReplyWish::tryFromInput($this->wish));
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                $images->disk(private: true)->delete($path);
            }

            $thumbnails->forget($thumbnail);

            if ($video !== null) {
                $images->disk(private: true)->delete($video->path);
            }

            throw $exception;
        }

        // The audience stays as chosen, so a run of posts to the same people needs one choice.
        $this->reset('body', 'photo', 'photoAlt', 'wish', 'videoFile', 'videoSeconds');
        $this->video->reset();
        $this->dispatch('bu-post-published');
    }

    /** Save the changes to the post being edited, then go back to it. Nobody is told. */
    public function update(GetProfile $profiles, Edits $edits, ImageStore $images, VideoStore $videos): void
    {
        $post = $this->editing ?? abort(404);
        $this->validateInput();

        $path = $this->storedPhoto($images);
        $video = $this->storedVideo($videos);

        try {
            $edits->post($profiles->forUser((int) auth()->id()), $post, $this->body, $this->audience, $this->photoAlt, $path, $this->removeExisting, $this->video->embed(), $video, $this->removeExistingVideo);
        } catch (Throwable $exception) {
            $images->disk(private: true)->delete(array_filter([$path, $video?->path]));

            throw $exception;
        }

        $this->redirectRoute('bu.post', ['post' => $post], navigate: true);
    }

    private function validateInput(): void
    {
        $this->body = trim($this->body);
        $this->photoAlt = trim($this->photoAlt);
        $hasPhoto = $this->hasPhoto();
        $hasVideoFile = $this->hasVideoFile();

        $this->validate([
            'body' => [$hasPhoto ? 'nullable' : 'required', 'string', 'max:'.$this->maxLength()],
            'audience' => ['required', 'in:'.implode(',', array_keys(self::audiences()))],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:'.self::GIF_KB, 'dimensions:max_width=8000,max_height=8000', $this->photoWithinItsLimit(...)],
            'photoAlt' => [$hasPhoto ? 'required' : 'nullable', 'string', 'max:500'],
            'wish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], array_merge([
            'body.required' => __('Write something first.'),
            'body.max' => __('That is a little long. Try trimming it to :max characters.', ['max' => number_format($this->maxLength())]),
            'photo.image' => __('That file is not a photo we can show. Try a JPEG, PNG, WebP or GIF.'),
            'photo.mimetypes' => __('That file is not a photo we can show. Try a JPEG, PNG, WebP or GIF.'),
            'photo.max' => self::tooBig(),
            'photoAlt.required' => __('Describe the photo in a few words, so everyone can enjoy it.'),
        ], $hasVideoFile ? ['body.required' => __('Say a few words about your video. They also describe it for people who cannot watch it.')] : []));

        // One kind of media per post: an uploaded video does not share a post with a photo or a video link.
        if ($hasVideoFile && ($hasPhoto || $this->video->embed() !== null)) {
            throw ValidationException::withMessages(['videoFile' => __('A video file cannot go with a photo or a video link. Remove one to continue.')]);
        }
    }

    /** A video file is chosen, or an edited post keeps the one it has. */
    private function hasVideoFile(): bool
    {
        return $this->videoFile !== null || ($this->existingVideo !== null && ! $this->removeExistingVideo);
    }

    /**
     * Checked here as well as when it arrived, because what arrived is only what the browser sent
     * and a component can be called with anything. Kept as uploaded, on the private disk.
     */
    private function storedVideo(VideoStore $videos): ?StoredVideo
    {
        if ($this->videoFile === null) {
            return null;
        }

        try {
            return $videos->store($this->videoFile);
        } catch (InvalidVideo $invalid) {
            throw ValidationException::withMessages(['videoFile' => $invalid->getMessage()]);
        }
    }

    /** Looked at the moment it arrives, so a file that is too long or not a video is refused before the writer types more. */
    public function updatedVideoFile(VideoStore $videos): void
    {
        $this->resetValidation('videoFile');

        if ($this->videoFile === null) {
            return;
        }

        try {
            $this->videoSeconds = $videos->inspect($this->videoFile)['seconds'];
        } catch (InvalidVideo $invalid) {
            $this->reset('videoFile', 'videoSeconds');
            $this->addError('videoFile', $invalid->getMessage());
        }
    }

    /** Drop the video file just chosen; with none chosen, drop the one the edited post has. */
    public function removeVideoFile(): void
    {
        $this->removeExistingVideo = $this->videoFile === null && $this->existingVideo !== null;
        $this->reset('videoFile', 'videoSeconds');
        $this->resetValidation('videoFile');
    }

    /** A photo is chosen, or an edited post keeps the one it has. */
    private function hasPhoto(): bool
    {
        return $this->photo !== null || ($this->existingPhoto !== null && ! $this->removeExisting);
    }

    /**
     * Resized and re-encoded, then kept on the private disk: the photo route serves it
     * only to people the post is for. The upload itself is never kept.
     */
    private function storedPhoto(ImageStore $images): ?string
    {
        if ($this->photo === null) {
            return null;
        }

        return $images->store($this->photo, 'following-photos', 'photo', private: true, keepAnimation: true)
            ?? throw ValidationException::withMessages(['photo' => __('The photo could not be saved. Try again.')]);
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

    public function addVideo(): void
    {
        $this->video->add();
    }

    public function removeVideo(): void
    {
        $this->video->load(null);
    }

    /** Drop the photo just chosen; with none chosen, drop the one the edited post has. */
    public function removePhoto(): void
    {
        $this->removeExisting = $this->photo === null && $this->existingPhoto !== null;
        $this->reset('photo');
        $this->photoAlt = $this->existingPhoto !== null && ! $this->removeExisting ? $this->existingAlt : '';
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
            'editing' => $this->editing !== null,
            'previewUrl' => $this->previewUrl(),
            'embed' => $this->video->embed(),
            'hasVideoFile' => $this->hasVideoFile(),
            'videoFileName' => $this->videoFile?->getClientOriginalName(),
            'videoFileSeconds' => $this->videoFile !== null ? $this->videoSeconds : ($this->removeExistingVideo ? null : $this->existingVideoSeconds),
            'hasOtherMedia' => $this->hasPhoto() || $this->video->embed() !== null,
        ]);
    }

    /** What the writer sees as the photo: the one just chosen, else the one the edited post keeps. */
    private function previewUrl(): ?string
    {
        if ($this->photo !== null && ! $this->getErrorBag()->has('photo')) {
            return $this->photo->temporaryUrl();
        }

        return $this->removeExisting ? null : $this->existingPhoto;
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
