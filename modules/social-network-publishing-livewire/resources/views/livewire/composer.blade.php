<div>
    <form wire:submit="publish" class="space-y-3">
        <div><label for="publication-kind">Type</label> <select id="publication-kind" wire:model="kind"><option value="post">Post</option><option value="article">Article</option></select></div>
        <div><label for="publication-audience">Audience</label> <select id="publication-audience" wire:model="audience"><option value="public">Public</option><option value="followers">Followers</option><option value="private">Private</option></select></div>
        <div><label for="publication-title">Title</label> <input id="publication-title" wire:model="title" type="text"></div>
        <div><label for="publication-body">Body</label> <textarea id="publication-body" wire:model="body"></textarea></div>
        @error('title') <div role="alert">{{ $message }}</div> @enderror
        @error('body') <div role="alert">{{ $message }}</div> @enderror
        <div class="flex gap-3">
            <button type="submit" wire:loading.attr="disabled">Publish post</button>
            <button type="button" wire:click="save" wire:loading.attr="disabled">Save draft</button>
        </div>
        @if ($message !== '') <p role="status">{{ $message }}</p> @endif
    </form>
</div>
