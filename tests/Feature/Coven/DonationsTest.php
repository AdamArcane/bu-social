<?php

use App\Models\User;
use bu\Social\Donations\Donations;
use bu\Social\Donations\DonationSettings;
use bu\Social\Filament\ManageDonations;
use bu\Social\Support\Navigation;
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
        'bu.donations.url' => 'https://donate.stripe.com/test_once',
        'bu.donations.monthly_url' => 'https://buy.stripe.com/test_monthly',
        'bu.donations.monthly_label' => 'Give $5 a month',
        'bu.donations.monthly_cost' => null,
    ]);
});

it('explains donations and opens the donation pages in a new tab', function () {
    $html = $this->get(route('bu.support-us'))
        ->assertOk()
        ->assertSee('Keep '.config('bu.brand.name').' running')
        ->assertSee('Give once')
        ->assertSee('Give $5 a month')
        ->assertSee('secure Stripe page')
        ->assertSee('Giving unlocks nothing')
        ->assertSee('not tax-deductible')
        ->assertSee('Hosting and the database')
        ->getContent();

    expect($html)->toContain('href="https://donate.stripe.com/test_once" target="_blank" rel="noopener noreferrer"')
        ->and($html)->toContain('href="https://buy.stripe.com/test_monthly" target="_blank" rel="noopener noreferrer"')
        ->and($html)->not->toContain('Running '.config('bu.brand.name').' costs');
});

it('hides every mention of donating when no link is set', function () {
    config(['bu.donations.url' => null]);
    $this->actingAs(buMember());

    expect(Donations::enabled())->toBeFalse()
        ->and(Donations::monthlyUrl())->toBeNull()
        ->and(helpItems()->pluck('url'))->not->toContain(route('bu.support-us'));

    $this->get(route('bu.home'))->assertOk()->assertDontSee(route('bu.support-us'), false);
    $this->get(route('bu.support-us'))->assertNotFound();
});

it('never renders a link that is not a web address', function (?string $url) {
    config(['bu.donations.url' => $url]);

    expect(Donations::url())->toBeNull();
    $this->get(route('bu.support-us'))->assertNotFound();
})->with(['javascript:alert(1)', null]);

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
