<form wire:submit="{{ $action }}" class="space-y-3">
    <div class="space-y-1">
        <label for="discussion-title" class="block font-medium">Title</label>
        <x-filament::input.wrapper :valid="! $errors->has('draftTitle')">
            <x-filament::input id="discussion-title" wire:model="draftTitle" maxlength="120" required />
        </x-filament::input.wrapper>
        @error('draftTitle')
            <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1">
        <label for="discussion-body" class="block font-medium">Post</label>
        <x-filament::input.wrapper :valid="! $errors->has('draftBody')">
            <textarea id="discussion-body" wire:model="draftBody" rows="4" maxlength="5000" required
                class="block w-full border-0 bg-transparent px-3 py-2"></textarea>
        </x-filament::input.wrapper>
        @error('draftBody')
            <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap gap-2">
        <x-filament::button type="submit">{{ $submitLabel }}</x-filament::button>
        @if ($action === 'updateDiscussion')
            <x-filament::button color="gray" wire:click="cancelEdit">Cancel</x-filament::button>
        @endif
    </div>
</form>
