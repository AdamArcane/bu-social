<?php

use App\Models\User;
use bu\Social\Filament\Promotions\CampaignResource;
use bu\Social\Filament\Promotions\ManagePromotions;
use bu\Social\Filament\Promotions\Pages\CreateCampaign;
use bu\Social\Filament\Promotions\Pages\EditCampaign;
use bu\Social\Filament\Promotions\Pages\ListCampaigns;
use bu\Social\Livewire\Discover;
use bu\Social\Livewire\DiscoverMore;
use bu\Social\Promotions\Campaign;
use bu\Social\Promotions\CampaignStatus;
use bu\Social\Promotions\Destination;
use bu\Social\Promotions\InvalidDestination;
use bu\Social\Promotions\Promotions;
use bu\Social\Promotions\PromotionSettings;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

function promo(array $attributes = []): Campaign
{
    static $count = 0;
    $count++;

    return Campaign::query()->create([
        'name' => "Campaign {$count}",
        'title' => "Title {$count}",
        'description' => "Description {$count}.",
        'cta_label' => "Go {$count}",
        'destination_url' => 'https://beautifullyuncensored.com/podcast',
        'is_active' => true,
        ...$attributes,
    ]);
}

/** What a super admin saves on the settings page, as the next request will read it. */
function promoSettings(array $values): void
{
    $settings = app(PromotionSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
    app()->forgetInstance(PromotionSettings::class);
}

/** A member with a role in a team of their own, the way the admin panel sees them. */
function promoUserWithRole(?string $role, ?string $email = null): User
{
    $user = User::factory()->create(array_filter(['email' => $email, 'onboarding_completed_at' => now()]));
    $team = Team::factory()->create(['user_id' => $user->id]);
    $user->forceFill(['current_team_id' => $team->id])->save();

    if ($role !== null) {
        setPermissionsTeamId($team->id);
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web', 'team_id' => $team->id]);
        $user->assignRole($role);
        $user->unsetRelation('roles');
    }

    app(PermissionRegistrar::class)->setPermissionsTeamId(null);

    return $user->fresh();
}

beforeEach(function () {
    Carbon::setTestNow('2030-01-01 12:00:00');
    promoSettings(['enabled' => true]);
});

afterEach(fn () => Carbon::setTestNow());

describe('the switch', function () {
    it('is off, with only the parent site approved, until a super admin changes it', function () {
        promoSettings(['enabled' => false]);
        $fresh = app(PromotionSettings::class);

        expect($fresh->enabled)->toBeFalse()->and(Promotions::enabled())->toBeFalse()
            ->and($fresh->hosts)->toBe(['beautifullyuncensored.com', 'www.beautifullyuncensored.com']);
    });
});

describe('who is eligible', function () {
    it('includes the start moment and excludes the end moment', function () {
        $starting = promo(['starts_at' => now()]);
        $notYet = promo(['starts_at' => now()->addSecond()]);
        $ending = promo(['ends_at' => now()]);
        $lastSecond = promo(['ends_at' => now()->addSecond()]);
        $open = promo();
        $paused = promo(['is_active' => false]);

        expect(Promotions::eligible()->modelKeys())->toBe([$starting->id, $lastSecond->id, $open->id])
            ->and(Promotions::find($notYet->id))->toBeNull()
            ->and(Promotions::find($ending->id))->toBeNull()
            ->and(Promotions::find($paused->id))->toBeNull();

        Carbon::setTestNow(now()->addSecond());

        expect(Promotions::eligible()->modelKeys())->toBe([$starting->id, $notYet->id, $open->id]);
    });

    it('drops a campaign whose address is no longer approved', function () {
        $campaign = promo();
        promoSettings(['hosts' => []]);

        expect(Promotions::eligible())->toBeEmpty()->and(Promotions::find($campaign->id))->toBeNull();
    });
});

describe('the address', function () {
    it('accepts an approved https address and keeps it plain', function (string $given, string $expected) {
        expect(Destination::problem($given))->toBeNull()->and(Destination::check($given))->toBe($expected);
    })->with([
        'upper case host and scheme' => ['HTTPS://BeautifullyUncensored.COM/Podcast', 'https://beautifullyuncensored.com/Podcast'],
        'listed subdomain' => ['https://www.beautifullyuncensored.com', 'https://www.beautifullyuncensored.com'],
    ]);

    it('refuses anything else', function (string $given) {
        expect(Destination::problem($given))->toBeString();
        expect(fn () => Destination::check($given))->toThrow(InvalidDestination::class);
    })->with([
        'javascript' => ['javascript:alert(1)'],
        'look-alike userinfo' => ['https://beautifullyuncensored.com@evil.example/'],
        'suffix trick' => ['https://beautifullyuncensored.com.evil.example/'],
    ]);

    it('refuses everything when no host is approved', function () {
        promoSettings(['hosts' => []]);

        expect(Destination::problem('https://beautifullyuncensored.com/'))->toContain('none');
    });

    it('adds campaign tags to the address and nothing about the member', function () {
        $campaign = promo(['name' => 'Bryn Journal: Launch!', 'destination_url' => 'https://beautifullyuncensored.com/p?x=1&utm_source=other#top']);

        expect(Destination::tagged($campaign))->toBe('https://beautifullyuncensored.com/p?x=1&utm_source=beu-social&utm_medium=discover-more&utm_campaign=bryn-journal-launch#top')
            ->and(Destination::tagged(promo(['name' => 'Plain', 'destination_url' => 'https://beautifullyuncensored.com'])))
            ->toBe('https://beautifullyuncensored.com?utm_source=beu-social&utm_medium=discover-more&utm_campaign=plain');
    });

    it('refuses to tag an address that is no longer approved', function () {
        $campaign = promo();
        promoSettings(['hosts' => []]);

        expect(fn () => Destination::tagged($campaign))->toThrow(InvalidDestination::class);
    });
});

describe('what is saved', function () {

    it('will not activate a campaign with no address', function () {
        expect(fn () => promo(['destination_url' => null]))->toThrow(InvalidDestination::class);
        expect(promo(['destination_url' => null, 'is_active' => false])->status())->toBe(CampaignStatus::Draft);
    });
});

describe('the Home card', function () {
    beforeEach(function () {
        $this->member = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($this->member);
    });

    it('shows one labelled card with a safe, tagged link', function () {
        promo(['name' => 'Podcast', 'title' => 'The Podcast', 'description' => 'Honest talk.', 'cta_label' => 'Listen now', 'destination_url' => 'https://BeautifullyUncensored.com/podcast']);

        $html = $this->get(route('bu.home'))->assertOk()->assertSee('Discover More')->assertSee('The Podcast')->assertSee('Honest talk.')->getContent();

        expect($html)->toContain('href="https://beautifullyuncensored.com/podcast?utm_source=beu-social&amp;utm_medium=discover-more&amp;utm_campaign=podcast"')
            ->toContain('target="_blank"')->toContain('rel="noopener noreferrer"')->toContain('referrerpolicy="no-referrer"')
            ->toContain('The Podcast (opens in a new tab)')->toContain('focus-visible:outline-calm')
            ->and(substr_count($html, 'Discover More'))->toBe(1);
    });

    it('picks one campaign when the page loads and keeps it through every refresh', function () {
        $campaigns = collect(range(1, 5))->map(fn () => promo());
        $component = Livewire::test(DiscoverMore::class);
        $picked = $component->get('campaignId');

        expect($campaigns->pluck('id')->all())->toContain($picked);

        foreach (range(1, 8) as $ignored) {
            $component->call('$refresh')->assertSet('campaignId', $picked)->assertSee($campaigns->firstWhere('id', $picked)->title);
        }

        expect(collect(range(1, 40))->map(fn () => Livewire::test(DiscoverMore::class)->get('campaignId'))->unique()->count())->toBeGreaterThan(1);
    });

    it('does not let the member change which campaign is shown', function () {
        promo();
        $other = promo();

        expect(fn () => Livewire::test(DiscoverMore::class)->set('campaignId', $other->id))->toThrow('Cannot update locked property');
    });
});

describe('the Discover page', function () {
    beforeEach(function () {
        $this->member = User::factory()->create(['onboarding_completed_at' => now()]);
    });

    it('lists every eligible campaign with the same card', function () {
        promo(['title' => 'One']);
        promo(['title' => 'Two']);
        promo(['title' => 'Three', 'is_active' => false]);
        $this->actingAs($this->member);

        $this->get(route('bu.discover'))->assertOk()->assertSee('One')->assertSee('Two')->assertDontSee('Three');
        Livewire::test(Discover::class)->assertSee('Discover');
    });

    it('is for signed in, onboarded members only', function () {
        promo();

        $this->get(route('bu.discover'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['onboarding_completed_at' => null]))->get(route('bu.discover'))->assertRedirect(route('bu.welcome'));
    });
});

describe('administration', function () {
    beforeEach(function () {
        $this->super = promoUserWithRole('super_admin');
        $this->tenant = Team::query()->where('user_id', $this->super->id)->firstOrFail();
        $this->actingAs($this->super);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($this->tenant);
        $this->draft = promo(['is_active' => false, 'name' => 'Draft one']);
    });

    it('creates a draft, with artwork that needs a description', function () {
        Carbon::setTestNow(); // uploads are validated against the real clock
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->super);
        $form = ['name' => 'New thing', 'title' => 'New thing', 'description' => 'Something new.', 'cta_label' => 'Take a look', 'destination_url' => 'https://beautifullyuncensored.com/new'];

        Livewire::test(CreateCampaign::class)->fillForm([...$form, 'image_path' => UploadedFile::fake()->image('a.jpg', 1200, 800)])
            ->call('create')->assertHasFormErrors(['image_alt' => 'required']);
        Livewire::test(CreateCampaign::class)->fillForm([...$form, 'image_path' => UploadedFile::fake()->image('a.jpg', 300, 200), 'image_alt' => 'x'])
            ->call('create')->assertHasFormErrors(['image_path']);
        Livewire::test(CreateCampaign::class)->fillForm([...$form, 'image_path' => UploadedFile::fake()->image('a.jpg', 1200, 800), 'image_alt' => 'A door'])
            ->call('create')->assertHasNoFormErrors();

        $campaign = Campaign::query()->where('name', 'New thing')->firstOrFail();

        expect($campaign->is_active)->toBeFalse()->and($campaign->status())->toBe(CampaignStatus::Draft)->and($campaign->image_alt)->toBe('A door');
        Storage::disk('public')->assertExists($campaign->image_path);
    });

    it('refuses what a campaign must not hold', function (array $change, string $field) {
        $this->actingAs($this->super);
        $form = ['name' => 'Bad', 'title' => 'Bad', 'description' => 'Bad.', 'cta_label' => 'Go', 'destination_url' => 'https://beautifullyuncensored.com/'];

        Livewire::test(CreateCampaign::class)->fillForm([...$form, ...$change])->call('create')->assertHasFormErrors([$field]);
        expect(Campaign::query()->where('name', 'Bad')->exists())->toBeFalse();
    })->with([
        'unapproved host' => [['destination_url' => 'https://example.com/'], 'destination_url'],
        'ends first' => [['starts_at' => '2030-02-01 10:00:00', 'ends_at' => '2030-02-01 10:00:00'], 'ends_at'],
    ]);

    it('edits a campaign, and swaps and removes artwork cleanly', function () {
        Carbon::setTestNow(); // uploads are validated against the real clock
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->super);

        Livewire::test(EditCampaign::class, ['record' => $this->draft->id])
            ->fillForm(['title' => 'Edited', 'image_path' => UploadedFile::fake()->image('a.jpg', 1200, 800), 'image_alt' => 'First'])
            ->call('save')->assertHasNoFormErrors();
        $first = $this->draft->fresh()->image_path;
        Storage::disk('public')->assertExists($first);

        Livewire::test(EditCampaign::class, ['record' => $this->draft->id])
            ->fillForm(['image_path' => null])->fillForm(['image_path' => [UploadedFile::fake()->image('b.jpg', 1200, 800)], 'image_alt' => 'Second'])
            ->call('save')->assertHasNoFormErrors();
        $second = $this->draft->fresh()->image_path;
        expect($second)->not->toBe($first)->and($this->draft->fresh()->image_alt)->toBe('Second')->and($this->draft->fresh()->title)->toBe('Edited');
        Storage::disk('public')->assertMissing($first);

        Livewire::test(EditCampaign::class, ['record' => $this->draft->id])->fillForm(['image_path' => null])->call('save')->assertHasNoFormErrors();
        expect($this->draft->fresh())->image_path->toBeNull()->image_alt->toBeNull();
        Storage::disk('public')->assertMissing($second);
    });

    it('will not activate a campaign with no approved address', function () {
        $bare = promo(['is_active' => false, 'destination_url' => null]);
        $this->actingAs($this->super);

        Livewire::test(ListCampaigns::class)->callTableAction('activate', $bare)->assertNotified('Not activated');
        expect($bare->fresh()->is_active)->toBeFalse();
    });

    it('previews any campaign, whatever its status, in the member shell', function () {
        $this->actingAs($this->super);

        Livewire::test(ListCampaigns::class)->assertTableActionHasUrl('preview', route('bu.discover.preview', ['campaign' => $this->draft]), $this->draft);
        $this->get(route('bu.discover.preview', ['campaign' => $this->draft]))->assertOk()
            ->assertSee('Draft one is draft')->assertSee($this->draft->title)->assertSee($this->draft->cta_label)
            ->assertDontSee('utm_source', false);
    });

    describe('is closed to everyone else', function () {
        beforeEach(function () {
            $this->member = User::factory()->create(['onboarding_completed_at' => now()]);
            $this->moderator = promoUserWithRole(null, 'keeper@example.test');
            config(['app.admin_emails' => ['keeper@example.test']]);
            $this->teamAdmin = promoUserWithRole('admin');
            $this->others = ['a member' => $this->member, 'an email-listed moderator' => $this->moderator, 'a team admin' => $this->teamAdmin];
        });

        it('by address and by the resource', function () {
            foreach ($this->others as $who => $user) {
                $this->actingAs($user);
                $tenant = Team::query()->where('user_id', $user->id)->first() ?? $this->tenant;

                expect(CampaignResource::canAccess())->toBeFalse("{$who} reached the resource")
                    ->and(CampaignResource::canCreate())->toBeFalse();
                $this->get(CampaignResource::getUrl('index', tenant: $tenant))->assertForbidden();
                $this->get(CampaignResource::getUrl('create', tenant: $tenant))->assertForbidden();
                $this->get(CampaignResource::getUrl('edit', ['record' => $this->draft], tenant: $tenant))->assertForbidden();
                $this->get(route('bu.discover.preview', ['campaign' => $this->draft]))->assertForbidden();
            }
        });

        it('by every Livewire page and action', function () {
            foreach ($this->others as $user) {
                Filament::setTenant(Team::query()->where('user_id', $user->id)->first() ?? $this->tenant);
                Livewire::actingAs($user)->test(ListCampaigns::class)->assertForbidden();
                Livewire::actingAs($user)->test(CreateCampaign::class)->assertForbidden();
                Livewire::actingAs($user)->test(EditCampaign::class, ['record' => $this->draft->id])->assertForbidden();
            }

            expect($this->draft->fresh()->is_active)->toBeFalse();
        });

        it('with no team context at all', function () {
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);

            foreach ($this->others as $user) {
                Livewire::actingAs($user)->test(ListCampaigns::class)->assertForbidden();
            }
        });
    });
});

describe('the settings page', function () {
    beforeEach(function () {
        $this->super = promoUserWithRole('super_admin');
        $this->tenant = Team::query()->where('user_id', $this->super->id)->firstOrFail();
        $this->actingAs($this->super);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($this->tenant);
    });

    it('saves the switch and normalized hosts', function () {
        promoSettings(['enabled' => false, 'hosts' => []]);

        Livewire::test(ManagePromotions::class)
            ->fillForm(['enabled' => true, 'hosts' => ['  Example.COM. ', 'www.example.com', 'example.com', 'xn--bcher-kva.example']])
            ->call('save')->assertHasNoFormErrors();

        app()->forgetInstance(PromotionSettings::class);
        $saved = app(PromotionSettings::class);

        expect($saved->enabled)->toBeTrue()->and($saved->hosts)->toBe(['example.com', 'www.example.com', 'xn--bcher-kva.example']);
    });

    it('accepts an empty list, after which every destination is refused', function () {
        Livewire::test(ManagePromotions::class)->fillForm(['hosts' => []])->call('save')->assertHasNoFormErrors();
        app()->forgetInstance(PromotionSettings::class);

        expect(app(PromotionSettings::class)->hosts)->toBe([])
            ->and(Destination::problem('https://beautifullyuncensored.com/'))->toContain('not approved');
    });

    it('refuses what is not a plain host name', function (string $host) {
        Livewire::test(ManagePromotions::class)->fillForm(['hosts' => [$host]])->call('save')->assertHasFormErrors(['hosts.0']);
        app()->forgetInstance(PromotionSettings::class);

        expect(app(PromotionSettings::class)->hosts)->toBe(['beautifullyuncensored.com', 'www.beautifullyuncensored.com']);
    })->with([
        'a scheme' => 'https://example.com',
        'a wildcard' => '*.example.com',
    ]);

    it('is closed to everyone else, with or without a team context', function () {
        $this->member = User::factory()->create(['onboarding_completed_at' => now()]);
        config(['app.admin_emails' => ['keeper@example.test']]);
        $others = ['a member' => $this->member, 'an email-listed moderator' => promoUserWithRole(null, 'keeper@example.test'), 'a team admin' => promoUserWithRole('admin')];

        foreach ([false, true] as $noTeam) {
            foreach ($others as $who => $user) {
                $noTeam ? app(PermissionRegistrar::class)->setPermissionsTeamId(null) : Filament::setTenant(Team::query()->where('user_id', $user->id)->first() ?? $this->tenant);
                $this->actingAs($user);

                expect(ManagePromotions::canAccess())->toBeFalse("{$who} reached the settings");
                $this->get(ManagePromotions::getUrl(tenant: Team::query()->where('user_id', $user->id)->first() ?? $this->tenant))->assertForbidden();
                Livewire::actingAs($user)->test(ManagePromotions::class)->assertForbidden();
            }
        }

        expect(app(PromotionSettings::class)->enabled)->toBeTrue();
    });

    it('is closed to guests', function () {
        auth()->logout();

        expect(ManagePromotions::canAccess())->toBeFalse();
    });
});
