<?php

declare(strict_types=1);

namespace bu\Social\Livewire\Forms;

use bu\Social\Privacy\Level;
use bu\Social\Profile\ProfileAbout;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Form;

/**
 * The "about you" part of Edit profile: the optional details and who each is shared with.
 * `reason` and `seeking` hold a choice key, or the empty string for none.
 */
final class AboutForm extends Form
{
    public string $pronouns = '';

    public string $reason = '';

    public string $seeking = '';

    public string $location = '';

    /** @var list<string> */
    public array $interests = [];

    public string $sayHi = '';

    /** @var array<string, string> field => level */
    public array $levels = [];

    public function load(ProfileAbout $about, Profile $profile): void
    {
        $this->fill($about->values($profile));
        $this->levels = array_map(fn (Level $level): string => $level->value, $about->levels($profile));
    }

    /** Tidy what was typed, then check it against the rules. */
    public function check(ProfileAbout $about): void
    {
        foreach (['pronouns', 'location', 'sayHi'] as $property) {
            $this->{$property} = trim($this->{$property});
        }

        $this->interests = $this->tidyInterests();

        $this->validate($about->rules(), $about->messages());
    }

    public function save(ProfileAbout $about, Profile $profile): void
    {
        $about->save($profile, $this->all(), $this->levels);
    }

    /** @return list<string> */
    private function tidyInterests(): array
    {
        $tidy = [];

        foreach ($this->interests as $interest) {
            $interest = trim((string) preg_replace('/\s+/u', ' ', $interest));

            if ($interest !== '' && ! in_array(mb_strtolower($interest), array_map('mb_strtolower', $tidy), true)) {
                $tidy[] = $interest;
            }
        }

        return $tidy;
    }
}
