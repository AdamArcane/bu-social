<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Notifications\Channel;
use bu\Social\Notifications\ChannelPreferences;
use bu\Social\Notifications\Kind;
use bu\Social\Notifications\Push;
use bu\Social\Notifications\PushSubscriptions;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * Whether each kind of notification also reaches a member by email or on their devices. The app always shows everything. Every
 * change is saved as it is made. Turning push on for a device happens in the browser, which asks
 * for permission itself, then reports the device here.
 */
final class NotificationSettings extends Component
{
    /** @var array<string, array<string, bool>> kind => channel => on */
    public array $choices = [];

    public function mount(ChannelPreferences $preferences): void
    {
        $this->choices = $preferences->all($this->profileId());
    }

    /** Runs when one switch moves; the key is "kind.channel". */
    public function updatedChoices(mixed $value, string $key): void
    {
        [$kind, $channel] = explode('.', $key);

        app(ChannelPreferences::class)->set($this->profileId(), Kind::from($kind), Channel::from($channel), (bool) $value);
    }

    /**
     * A device was turned on. The first one also switches push on for every kind that may use it,
     * because turning on push and then finding nothing arrives is the surprise to avoid.
     *
     * @param  array{endpoint?: mixed, keys?: array{p256dh?: mixed, auth?: mixed}}  $subscription
     */
    public function subscribePush(array $subscription, PushSubscriptions $subscriptions, ChannelPreferences $preferences): void
    {
        if (! Push::configured()) {
            throw ValidationException::withMessages(['push' => __('Push is not set up on this server.')]);
        }

        $data = validator($subscription, [
            'endpoint' => ['required', 'string', 'url:https', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ])->validate();

        $profileId = $this->profileId();
        $first = ! $subscriptions->any($profileId);

        $subscriptions->store($profileId, $data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth']);

        if ($first) {
            $preferences->enableEverywhere($profileId, Channel::Push);
            $this->choices = $preferences->all($profileId);
        }
    }

    public function forgetPush(string $endpoint, PushSubscriptions $subscriptions): void
    {
        $subscriptions->forget($this->profileId(), $endpoint);
    }

    public function render(): View
    {
        return view('bu::livewire.notification-settings', [
            'kinds' => Kind::tunable(),
            'pushReady' => Push::configured(),
            'pushKey' => Push::publicKey(),
        ])->layout('bu::layouts.app', ['title' => __('Notifications')]);
    }

    private function profileId(): string
    {
        return (string) $this->viewer()->getKey();
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}
