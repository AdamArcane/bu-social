<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use App\Models\User;
use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\AppealRefused;
use bu\Social\Accounts\Appeals;
use bu\Social\Accounts\Restriction;
use bu\Social\Http\Middleware\EnsureNotSuspended;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * Where a member lands when their account is paused or closed: what happened, what a moderator told
 * us, when it ends, and a way to answer. They are not signed in; the session only remembers who they
 * are, set either by the refused sign-in or by the signed link in the email we sent.
 */
final class AccountStatus extends Component
{
    public string $message = '';

    public string $password = '';

    public function mount(): void
    {
        if ($this->restriction() === null) {
            $this->leave();
        }
    }

    public function appeal(Appeals $appeals): void
    {
        $restriction = $this->restriction() ?? abort(403);

        $this->validate(
            ['message' => ['required', 'string', 'max:'.Appeals::MAX_LENGTH]],
            [
                'message.required' => __('Write a few words first, so we know what you would like us to look at.'),
                'message.max' => __('That is a little long for us to read well. Try keeping it under :max characters.', ['max' => Appeals::MAX_LENGTH]),
            ],
        );

        try {
            $appeals->submit($restriction, $this->message);
        } catch (AppealRefused $refused) {
            $this->addError('message', $refused->getMessage());

            return;
        }

        $this->reset('message');
    }

    /** Deletes the account, confirmed with the password because nobody is signed in. */
    public function deleteAccount(): void
    {
        $restriction = $this->restriction() ?? abort(403);
        $user = User::query()->findOrFail($restriction->user_id);

        if (! Hash::check($this->password, $user->password)) {
            $this->addError('password', __('That is not your password. Please try again.'));

            return;
        }

        $user->delete();
        session()->forget(EnsureNotSuspended::SESSION_KEY);
        session()->flash('status', __('Your account has been deleted. We are sorry to see you go.'));

        $this->redirect('/');
    }

    public function render(): View
    {
        $restriction = $this->restriction() ?? abort(403);
        $user = User::query()->findOrFail($restriction->user_id);

        return view('bu::livewire.account-status', [
            'restriction' => $restriction,
            'firstName' => strtok((string) $user->name, ' ') ?: $user->name,
            'appeal' => $restriction->appeals()->first(),
            'email' => config('bu.contact.email'),
        ])->layout('bu::layouts.focus', ['title' => __('Your account')]);
    }

    private function restriction(): ?Restriction
    {
        $userId = session(EnsureNotSuspended::SESSION_KEY);

        return $userId === null ? null : app(AccountRestrictions::class)->inForceFor((int) $userId);
    }

    /** Nothing is in force: no one to show a status to, or it has just been lifted. Sign-in is the way on. */
    private function leave(): void
    {
        session()->forget(EnsureNotSuspended::SESSION_KEY);
        session()->flash('status', __('Your account is open. You can sign in.'));

        $this->redirectRoute('login');
    }
}
