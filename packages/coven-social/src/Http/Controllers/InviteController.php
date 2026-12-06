<?php

declare(strict_types=1);

namespace Coven\Social\Http\Controllers;

use Coven\Social\Encouragement\People;
use Coven\Social\Invites\Invites;
use Coven\Social\Support\Avatar;
use Coven\Social\Support\GroupStyle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The page an invite link opens. A visitor sees who invited them and is offered the way in;
 * a member who is already signed in goes straight to the person or group instead.
 */
final class InviteController
{
    public function show(Request $request, string $code, Invites $invites): Response|RedirectResponse
    {
        $invite = $invites->find($code);

        if ($request->user() !== null) {
            return match (true) {
                $invite === null => redirect()->route('coven.home'),
                $invite->community !== null => redirect()->route('coven.groups.show', ['group' => $invite->community->getAttribute('slug')]),
                default => redirect()->route('coven.profile', ['handle' => $invite->profile->handle]),
            };
        }

        if ($invite === null) {
            return response()->view('coven::pages.invite', ['invite' => null], 404);
        }

        $invites->remember($request->session(), $invite);
        $group = $invite->community;

        return response()->view('coven::pages.invite', ['invite' => [
            'name' => People::name($invite->profile),
            'firstName' => self::firstName(People::name($invite->profile)),
            'avatar' => Avatar::url($invite->profile, $invite->profile->user),
            'group' => $group === null ? null : [
                'name' => (string) $group->getAttribute('name'),
                'description' => (string) $group->getAttribute('description'),
                'style' => GroupStyle::for((string) $group->getAttribute('slug'), $group->getAttribute('icon_path')),
            ],
        ]])->header('Cache-Control', 'no-store, private');
    }

    private static function firstName(string $name): string
    {
        return str_starts_with($name, '@') ? $name : (explode(' ', trim($name))[0] ?: $name);
    }
}
