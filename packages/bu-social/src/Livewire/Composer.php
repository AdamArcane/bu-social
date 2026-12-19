<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Embeds\Embed;
use bu\Social\Embeds\EmbedParser;
use bu\Social\Embeds\EmbedThumbnails;
use bu\Social\Embeds\InvalidEmbed;
use bu\Social\Embeds\LinkPreviews;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Feed\Edits;
use bu\Social\Feed\PostVideos;
use bu\Social\Livewire\Forms\VideoField;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Support\ImageStore;
use bu\Social\Support\Markup;
use bu\Social\Video\InvalidVideo;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Media\Models\MediaAsset;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Actions\CreatePublication;
use Liberu\SocialNetwork\Publishing\Actions\PublishPublication;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    public bool $expanded = false;

    /** The single photo or video upload, also used by image paste and drop. */
    public ?TemporaryUploadedFile $photo = null;

    public string $photoAlt = '';

    public string $audience = 'friends';

    /** The post being edited, when this is not a new one. */
    #[Locked]
    public ?string $editing = null;

    /** Where the edited post's current photo is shown from, and what describes it. */
    #[Locked]
    public ?string $existingPhoto = null;

    #[Locked]
    public ?string $existingVideoUrl = null;

    #[Locked]
    public string $existingAlt = '';

    public bool $removeExisting = false;

    /** A video from another site, pasted as a link. */
    public VideoField $video;

    /** @var array{url: string, title: string, description: ?string}|null */
    #[Locked]
    public ?array $linkPreview = null;

    #[Locked]
    public ?TemporaryUploadedFile $linkPreviewImage = null;

    #[Locked]
    public ?string $savedLinkPreviewImage = null;

    #[Locked]
    public bool $linkPreviewChanged = false;

    public function mount(GetProfile $profiles, PrivacySettings $settings, ?string $post = null): void
    {
        $author = $profiles->forUser((int) auth()->id());
        $this->audience = $settings->postDefault($author)->value;

        if ($post === null) {
            $this->prefillFromShare();

            return;
        }

        // Looked up among the writer's own posts: upstream's gate does not check who wrote one.
        $publication = Publication::query()->where('kind', 'post')->where('author_profile_id', $author->getKey())->findOrFail($post);
        $this->editing = (string) $publication->getKey();
        $this->expanded = true;
        $this->body = (string) $publication->body;
        $this->audience = Level::read((string) $publication->audience)->value;

        $this->video->load(Embed::fromModel($publication));
        $this->linkPreview = LinkPreviews::card($publication);
        $this->savedLinkPreviewImage = $publication->link_preview_image_path
            ? route('bu.post.link-preview-image', ['post' => $this->editing]) : null;

        if ($publication->video_asset_id !== null && MediaAsset::query()->whereKey($publication->video_asset_id)->exists()) {
            $this->existingVideoUrl = route('bu.post.video', ['post' => $this->editing]);
        }

        if ($publication->photo_path !== null) {
            $this->existingPhoto = route('bu.post.photo', ['post' => $this->editing]);
            $this->existingAlt = (string) $publication->photo_alt;
            $this->photoAlt = $this->existingAlt;
        }
    }

    /** Text shared into the app from another app arrives as ?share=; it opens the composer ready to post. */
    private function prefillFromShare(): void
    {
        $shared = request()->query('share');

        if (! is_string($shared) || trim($shared) === '') {
            return;
        }

        $this->body = mb_substr(trim($shared), 0, $this->maxLength());
        $this->expanded = true;
    }

    /** How the writer would like people to respond: a ReplyWish value, or null for no preference. */
    public ?string $wish = null;

    public function restoreAttachmentDraft(string $body, string $audience, ?string $wish, Markup $markup): string
    {
        $this->body = mb_substr($body, 0, $this->maxLength());
        $this->audience = Level::tryFrom($audience)?->value ?? $this->audience;
        $this->wish = $this->editing === null ? ReplyWish::tryFromInput($wish)?->value : null;
        $this->expanded = true;

        return $markup->html($this->body)->toHtml();
    }

    /** The largest photo, in kilobytes; an animated GIF is kept as uploaded, so it gets more room. */
    private const PHOTO_KB = 5120;

    private const GIF_KB = 8192;

    public function publish(GetProfile $profiles, CreatePublication $create, PublishPublication $publish, ReplyWishes $wishes, ImageStore $images, EmbedThumbnails $thumbnails, PostVideos $videos): void
    {
        $this->validateInput();

        $author = $profiles->forUser((int) auth()->id());
        $attributes = ['kind' => 'post', 'audience' => $this->audience, 'body' => $this->body];

        $embed = $this->video->embed();
        $path = $videoPath = $thumbnail = $link = null;

        try {
            $videoPath = $this->storedVideo($videos);
            $path = $this->storedPhoto($images);
            $thumbnail = $thumbnails->fetch($embed);
            $link = $this->storedLinkPreview($images);
            DB::transaction(function () use ($author, $attributes, $path, $videoPath, $embed, $thumbnail, $link, $create, $publish, $wishes, $videos): void {
                $post = $path === null
                    ? $create->handle($author, $attributes)
                    : $create->withPhoto($author, $attributes, $path, $this->photoAlt);

                if ($videoPath !== null) {
                    $asset = $videos->register($author, $videoPath);
                    $post->forceFill(['video_asset_id' => $asset->getKey()])->save();
                }

                if ($embed !== null) {
                    $post->forceFill(Embed::columns($embed, $thumbnail))->save();
                }

                if ($link !== null) {
                    $post->forceFill($link)->save();
                }

                $publish->handle($author, $post);

                // A note to yourself invites no replies, so it carries no wish.
                $wishes->set(ReplyWishes::POST, (string) $post->getKey(), Level::read($this->audience) === Level::OnlyMe ? null : ReplyWish::tryFromInput($this->wish));
            });
        } catch (Throwable $exception) {
            $this->discardUploads($images, $path, $videoPath, $link['link_preview_image_path'] ?? null);
            $thumbnails->forget($thumbnail);

            throw $exception;
        }

        // The audience stays as chosen, so a run of posts to the same people needs one choice.
        $this->reset('body', 'photo', 'photoAlt', 'wish', 'linkPreview', 'linkPreviewImage', 'linkPreviewChanged');
        $this->video->reset();
        $this->dispatch('bu-post-published');
    }

    /** Save the changes to the post being edited, then go back to it. Nobody is told. */
    public function update(GetProfile $profiles, Edits $edits, ImageStore $images, PostVideos $videos): void
    {
        $post = $this->editing ?? abort(404);
        $this->validateInput();

        $author = $profiles->forUser((int) auth()->id());
        $path = $videoPath = $link = null;

        try {
            $videoPath = $this->storedVideo($videos);
            $path = $this->storedPhoto($images);

            $link = $this->storedLinkPreview($images);
            DB::transaction(function () use ($author, $post, $path, $videoPath, $link, $edits, $videos): void {
                $asset = $videoPath === null ? null : $videos->register($author, $videoPath);
                $edits->post($author, $post, $this->body, $this->audience, $this->photoAlt, $path, $this->removeExisting, $this->video->embed(), $asset, $link);
            });
        } catch (Throwable $exception) {
            $this->discardUploads($images, $path, $videoPath, $link['link_preview_image_path'] ?? null);

            throw $exception;
        }

        $this->redirectRoute('bu.post', ['post' => $post], navigate: true);
    }

    private function discardUploads(ImageStore $images, ?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            rescue(fn () => $images->disk(private: true)->delete($path));
        }
    }

    private function storedVideo(PostVideos $videos): ?string
    {
        return PostVideos::accepts($this->photo) ? $videos->store($this->photo) : null;
    }

    private function validateInput(): void
    {
        $this->expanded = true;
        $this->body = trim($this->body);
        $this->photoAlt = trim($this->photoAlt);
        $hasPhoto = $this->hasPhoto();
        $videoUpload = PostVideos::accepts($this->photo);
        $hasVideo = $videoUpload || $this->video->video !== null
            || ($this->photo === null && ! $this->removeExisting && $this->existingVideoUrl !== null);

        $this->validate([
            'body' => [$hasPhoto ? 'nullable' : 'required', 'string', 'max:'.$this->maxLength()],
            'audience' => ['required', 'in:'.implode(',', array_keys(self::audiences()))],
            'photo' => $videoUpload
                ? ['bail', 'required', 'file', $this->videoIsAllowed(...)]
                : ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:'.self::GIF_KB, 'dimensions:max_width=8000,max_height=8000', $this->photoWithinItsLimit(...)],
            'photoAlt' => ['nullable', 'string', 'max:500'],
            'wish' => ['nullable', Rule::enum(ReplyWish::class)],
        ], [
            'body.required' => $hasVideo ? __('Add a caption for your video.') : __('Write something first.'),
            'body.max' => __('That is a little long. Try trimming it to :max characters.', ['max' => number_format($this->maxLength())]),
            'photo.image' => __('Choose a JPEG, PNG, WebP, GIF, MP4, or WebM file.'),
            'photo.mimetypes' => __('Choose a JPEG, PNG, WebP, GIF, MP4, or WebM file.'),
            'photo.max' => self::tooBig(),
        ]);

        // One kind of media per post: an uploaded video does not share a post with a video link.
        if ($videoUpload && $this->video->embed() !== null) {
            throw ValidationException::withMessages(['photo' => __('A video file cannot go with a video link. Remove one to continue.')]);
        }
    }

    private function videoIsAllowed(string $attribute, mixed $file, Closure $fail): void
    {
        try {
            app(PostVideos::class)->inspect($file);
        } catch (InvalidVideo $invalid) {
            $fail($invalid->getMessage());
        }
    }

    /** A photo is chosen, or an edited post keeps the one it has. */
    private function hasPhoto(): bool
    {
        return $this->photo !== null
            ? ! PostVideos::accepts($this->photo)
            : $this->existingPhoto !== null && ! $this->removeExisting;
    }

    /**
     * Resized and re-encoded, then kept on the private disk: the photo route serves it
     * only to people the post is for. The upload itself is never kept.
     */
    private function storedPhoto(ImageStore $images): ?string
    {
        if ($this->photo === null || PostVideos::accepts($this->photo)) {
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

    public function attachExternalLink(string $url, EmbedParser $parser, LinkPreviews $previews): void
    {
        $this->expanded = true;
        $url = trim($url);
        $this->resetValidation('externalLink');

        if (strlen($url) > 2048) {
            return;
        }

        try {
            $embed = $parser->parse($url);
        } catch (InvalidEmbed) {
            $embed = null;
        }

        if ($embed !== null) {
            $this->video->load($embed);

            return;
        }

        $result = RateLimiter::attempt('composer-link:'.auth()->id(), 12, fn () => $previews->resolve($url), 60);
        if (! is_array($result)) {
            $this->addError('externalLink', __('A preview is unavailable for that link.'));

            return;
        }

        if (isset($result['upload'])) {
            $this->photo = $result['upload'];
            $this->updatedPhoto();

            return;
        }

        $this->linkPreview = $result['card'];
        $this->linkPreviewImage = $result['image'];
        $this->linkPreviewChanged = true;
    }

    public function removeLinkPreview(): void
    {
        $this->reset('linkPreview', 'linkPreviewImage');
        $this->linkPreviewChanged = true;
    }

    /** @return array{link_preview_url: ?string, link_preview_title: ?string, link_preview_description: ?string, link_preview_image_path: ?string}|null */
    private function storedLinkPreview(ImageStore $images): ?array
    {
        if (! $this->linkPreviewChanged) {
            return null;
        }

        return [
            'link_preview_url' => $this->linkPreview['url'] ?? null,
            'link_preview_title' => $this->linkPreview['title'] ?? null,
            'link_preview_description' => $this->linkPreview['description'] ?? null,
            'link_preview_image_path' => $this->linkPreviewImage === null
                ? null
                : $images->store($this->linkPreviewImage, 'link-previews', 'photo', private: true),
        ];
    }

    public function addVideo(): void
    {
        $this->video->add();
    }

    public function removeVideo(): void
    {
        $this->video->load(null);
    }

    public function updatedPhoto(): void
    {
        $this->expanded = true;

        if ($this->existingPhoto !== null) {
            $this->photoAlt = '';
        }

        $this->resetValidation(['photo', 'photoAlt']);
    }

    /** Drop the selected upload, or the saved attachment when nothing new is selected. */
    public function removePhoto(): void
    {
        if ($this->photo === null) {
            $this->removeExisting = $this->existingPhoto !== null || $this->existingVideoUrl !== null;
        }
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
            'videoPreviewUrl' => $this->videoPreviewUrl(),
            'uploadedVideoName' => PostVideos::accepts($this->photo) && ! $this->getErrorBag()->has('photo')
                ? $this->photo->getClientOriginalName() : null,
            'embed' => $this->video->embed(),
            'linkPreviewImageUrl' => $this->linkPreviewChanged
                ? $this->linkPreviewImage?->temporaryUrl()
                : $this->savedLinkPreviewImage,
        ]);
    }

    /** What the writer sees as the photo: the one just chosen, else the one the edited post keeps. */
    private function previewUrl(): ?string
    {
        if ($this->photo !== null && ! $this->getErrorBag()->has('photo')) {
            if (PostVideos::accepts($this->photo)) {
                return null;
            }

            if ($this->photo->isPreviewable()) {
                return $this->photo->temporaryUrl();
            }
        }

        return $this->removeExisting ? null : $this->existingPhoto;
    }

    private function videoPreviewUrl(): ?string
    {
        if ($this->photo !== null && ! $this->getErrorBag()->has('photo')) {
            return PostVideos::accepts($this->photo) && $this->photo->isPreviewable() ? $this->photo->temporaryUrl() : null;
        }

        return $this->removeExisting ? null : $this->existingVideoUrl;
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
