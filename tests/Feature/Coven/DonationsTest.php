<?php

use App\Models\User;
use Coven\Social\Donations\Donations;
use Coven\Social\Donations\DonationSettings;
use Coven\Social\Filament\ManageDonations;
use Coven\Social\Support\Navigation;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Livewire\Livewire;

function helpItems(): Collection
{
    return collect(collect(Navigation::directory())->firstWhere('label', 'Help')['items'] ?? []);
}

function storeDonationSettings(array $values): void
{
    $settings = app(DonationSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
    app()->forgetInstance(DonationSettings::class);
}

beforeEach(function () {
    config([
        'coven.donations.url' => 'https://donate.stripe.com/test_once',
        'coven.donations.monthly_url' => 'https://buy.stripe.com/test_monthly',
        'coven.donations.monthly_label' => 'Give $5 a month',
        'coven.donations.monthly_cost' => null,
    ]);
});

it('explains donations and opens the donation pages in a new tab', function () {
    $html = $this->get(route('coven.support-us'))
        ->assertOk()
        ->assertSee('Keep '.config('coven.brand.name').' running')
        ->assertSee('Give once')
        ->assertSee('Give $5 a month')
        ->assertSee('secure Stripe page')
        ->assertSee('Giving unlocks nothing')
        ->assertSee('not tax-deductible')
        ->assertSee('Hosting and the database')
        ->getContent();

    expect($html)->toContain('href="https://donate.stripe.com/test_once" target="_blank" rel="noopener noreferrer"')
        ->and($html)->toContain('href="https://buy.stripe.com/test_monthly" target="_blank" rel="noopener noreferrer"')
        ->and($html)->not->toContain('Running '.config('coven.brand.name').' costs');
});

it('shows a running cost and cost amounts only when they are set', function () {
    config([
        'coven.donations.monthly_cost' => 'about $40 a month',
        'coven.donations.costs' => [['label' => 'Hosting', 'amount' => '$24 a month'], ['label' => '  '], 'Email'],
    ]);

    $this->get(route('coven.support-us'))
        ->assertOk()
        ->assertSee('Running '.config('coven.brand.name').' costs about $40 a month.')
        ->assertSee('$24 a month')
        ->assertSee('Email');

    expect(Donations::costs())->toBe([['label' => 'Hosting', 'amount' => '$24 a month'], ['label' => 'Email', 'amount' => null]]);

    config(['coven.donations.costs' => []]);

    $this->get(route('coven.support-us'))->assertOk()->assertSee('Where it goes');

    config(['coven.donations.monthly_cost' => null]);

    $this->get(route('coven.support-us'))->assertOk()->assertDontSee('Where it goes');
});

it('names the site a non-Stripe link opens', function () {
    config(['coven.donations.url' => 'https://www.ko-fi.com/busocial', 'coven.donations.monthly_url' => null]);

    $this->get(route('coven.support-us'))
        ->assertOk()
        ->assertSee('Opens ko-fi.com in a new tab.')
        ->assertDontSee('Give $5 a month');
});

it('offers donating quietly in More and the footer for signed-in members', function () {
    $this->actingAs(covenMember());

    expect(helpItems()->last())->toMatchArray([
        'label' => 'Support '.config('coven.brand.name'),
        'url' => route('coven.support-us'),
        'active' => false,
    ]);

    $this->get(route('coven.home'))
        ->assertOk()
        ->assertSee('href="'.route('coven.support-us').'"', false)
        ->assertSee('Keep '.config('coven.brand.name').' running');
});

it('hides every mention of donating when no link is set', function () {
    config(['coven.donations.url' => null]);
    $this->actingAs(covenMember());

    expect(Donations::enabled())->toBeFalse()
        ->and(Donations::monthlyUrl())->toBeNull()
        ->and(helpItems()->pluck('url'))->not->toContain(route('coven.support-us'));

    $this->get(route('coven.home'))->assertOk()->assertDontSee(route('coven.support-us'), false);
    $this->get(route('coven.support-us'))->assertNotFound();
});

it('never renders a link that is not a web address', function (?string $url) {
    config(['coven.donations.url' => $url]);

    expect(Donations::url())->toBeNull();
    $this->get(route('coven.support-us'))->assertNotFound();
})->with(['javascript:alert(1)', 'not a url', '   ', 'ftp://example.com/give', null]);

it('lets an administrator setting win over the config', function () {
    storeDonationSettings([
        'url' => 'https://donate.stripe.com/admin_once',
        'monthly_url' => 'https://buy.stripe.com/admin_monthly',
        'monthly_cost' => ' about $30 a month ',
    ]);

    expect(Donations::url())->toBe('https://donate.stripe.com/admin_once')
        ->and(Donations::monthlyUrl())->toBe('https://buy.stripe.com/admin_monthly')
        ->and(Donations::monthlyCost())->toBe('about $30 a month');

    storeDonationSettings(['url' => '', 'monthly_url' => null, 'monthly_cost' => null]);

    expect(Donations::url())->toBe('https://donate.stripe.com/test_once')
        ->and(Donations::monthlyCost())->toBeNull();
});

it('falls back to the config when the settings are not migrated', function () {
    app()->bind(DonationSettings::class, fn () => throw new RuntimeException('settings table missing'));

    expect(Donations::url())->toBe('https://donate.stripe.com/test_once');
});

it('reads the host a link opens', function () {
    expect(Donations::host('https://www.ko-fi.com/x'))->toBe('ko-fi.com')
        ->and(Donations::host(null))->toBeNull();
});

it('lets an admin set the donation links in the admin panel', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageDonations::class)
        ->assertOk()
        ->assertSee('Donation links')
        ->fillForm(['url' => 'javascript:alert(1)'])
        ->call('save')
        ->assertHasFormErrors(['url']);

    Livewire::test(ManageDonations::class)
        ->fillForm(['url' => 'https://donate.stripe.com/from_admin', 'monthly_url' => null, 'monthly_cost' => 'about $25 a month'])
        ->call('save')
        ->assertHasNoFormErrors();

    app()->forgetInstance(DonationSettings::class);

    expect(Donations::url())->toBe('https://donate.stripe.com/from_admin')
        ->and(Donations::monthlyCost())->toBe('about $25 a month');
});
