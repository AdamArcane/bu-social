<?php

use bu\Social\Livewire\Composer;
use Livewire\Livewire;

it('shows the collapsed post line without waiting for the script', function () {
    $this->actingAs(buMember());

    Livewire::test(Composer::class)
        ->assertSeeHtml('<button type="button"  x-show="! open || recovering"');
});

it('restores a formatted attachment draft with its original audience', function () {
    $this->actingAs(buMember());

    Livewire::test(Composer::class)
        ->call('restoreAttachmentDraft', 'A **good** day', 'circle', 'listening')
        ->assertReturned('<p>A <strong>good</strong> day</p>')
        ->assertSet('body', 'A **good** day')
        ->assertSet('expanded', true)
        ->assertSet('audience', 'circle')
        ->assertSet('wish', 'listening');
});

it('permits only same-origin camera access in the member shell', function () {
    $this->actingAs(buMember());

    $this->get(route('bu.home'))->assertOk()
        ->assertHeader('Permissions-Policy', 'geolocation=(), camera=(self), microphone=(), interest-cohort=()');
});
