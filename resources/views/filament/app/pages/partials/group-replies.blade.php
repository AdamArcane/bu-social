@if ($replies->isNotEmpty())
    <h3 class="font-semibold">Recent replies</h3>
    <ul class="space-y-3">
        @foreach ($replies as $item)
            <li class="rounded-lg border border-gray-200 p-4 dark:border-gray-700" wire:key="reply-{{ $item->id }}">
                <p class="font-medium">@include('filament.app.pages.partials.author-name', ['author' => $item->profile])</p>
                <p class="mt-1 whitespace-pre-wrap wrap-break-word">{{ $item->body }}</p>
            </li>
        @endforeach
    </ul>
@endif

<form wire:submit="postReply" class="space-y-3">
    <label for="group-reply" class="block font-medium">Your reply</label>
    <x-filament::input.wrapper :valid="! $errors->has('reply')">
        <textarea id="group-reply" wire:model="reply" rows="4" maxlength="2000" required
            @error('reply') aria-invalid="true" aria-describedby="group-reply-error" @enderror
            class="block w-full border-0 bg-transparent px-3 py-2"></textarea>
    </x-filament::input.wrapper>
    @error('reply')
        <p id="group-reply-error" class="text-sm text-danger-600" role="alert">{{ $message }}</p>
    @enderror
    <x-filament::button type="submit">Post reply</x-filament::button>
</form>
