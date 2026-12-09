<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use Illuminate\Validation\Rule;
use Liberu\SocialNetwork\Profiles\Actions\UpdateProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * The optional "about you" details of a profile and who may see each one.
 *
 * They live in the profile's own `attributes` column under one key, `about`, as
 * `{values: {field: value}, levels: {field: level}}`. Every other key of `attributes` is left alone.
 */
final readonly class ProfileAbout
{
    public const KEY = 'about';

    public const PRONOUNS_LIMIT = 40;

    public const LOCATION_LIMIT = 80;

    public const INTEREST_LIMIT = 24;

    public const SAY_HI_LIMIT = 280;

    public function __construct(private UpdateProfile $update, private Closeness $closeness) {}

    /**
     * What the member saved, every field present: text as a string, interests as a list, and the two
     * choices as a key or the empty string.
     *
     * @return array{pronouns: string, reason: string, seeking: string, location: string, interests: list<string>, sayHi: string}
     */
    public function values(Profile $profile): array
    {
        $stored = $this->stored($profile)['values'] ?? [];

        return [
            'pronouns' => (string) ($stored['pronouns'] ?? ''),
            'reason' => (string) ($stored['reason'] ?? ''),
            'seeking' => (string) ($stored['seeking'] ?? ''),
            'location' => (string) ($stored['location'] ?? ''),
            'interests' => array_values((array) ($stored['interests'] ?? [])),
            'sayHi' => (string) ($stored['sayHi'] ?? ''),
        ];
    }

    /**
     * Who each field is shared with: what the member chose, else the field's own default.
     *
     * @return array<string, Level>
     */
    public function levels(Profile $profile): array
    {
        $stored = $this->stored($profile)['levels'] ?? [];
        $levels = [];

        foreach (AboutField::cases() as $field) {
            $levels[$field->value] = isset($stored[$field->value]) ? Level::read($stored[$field->value]) : $field->defaultLevel();
        }

        return $levels;
    }

    /**
     * @param  array<string, mixed>  $values  as validated by rules()
     * @param  array<string, string>  $levels  a level for every field
     */
    public function save(Profile $profile, array $values, array $levels): void
    {
        $about = ['values' => [], 'levels' => []];

        foreach (AboutField::cases() as $field) {
            $about['values'][$field->value] = $values[$field->value];
            $about['levels'][$field->value] = $levels[$field->value];
        }

        $attributes = [...(array) $profile->getAttribute('attributes'), self::KEY => $about];

        $this->update->handle($profile, ['attributes' => $attributes]);
    }

    /**
     * What this viewer may see: only the fields that are filled in and shared at a level that reaches
     * them. Choices come back as their labels. The owner sees everything they have filled in.
     *
     * @return array<string, string|list<string>>
     */
    public function visibleTo(Profile $viewer, Profile $owner): array
    {
        $values = $this->values($owner);
        $levels = $this->levels($owner);
        $visible = [];

        foreach (AboutField::cases() as $field) {
            $value = $values[$field->value];

            if ($value === '' || $value === [] || ! $this->closeness->allows((string) $viewer->getKey(), (string) $owner->getKey(), $levels[$field->value])) {
                continue;
            }

            $visible[$field->value] = match ($field) {
                AboutField::Reason => __(config('bu.profile.reasons')[$value]),
                AboutField::Seeking => __(config('bu.profile.seeking')[$value]),
                default => $value,
            };
        }

        return $visible;
    }

    /** @return array<string, string> choice key => label */
    public function reasons(): array
    {
        return array_map(fn (string $label): string => __($label), config('bu.profile.reasons'));
    }

    /** @return array<string, string> choice key => label */
    public function seeking(): array
    {
        return array_map(fn (string $label): string => __($label), config('bu.profile.seeking'));
    }

    public function question(): string
    {
        return __(config('bu.profile.say_hi_question'));
    }

    /**
     * The levels a member can pick for a field.
     *
     * @return list<Level>
     */
    public function levelChoices(): array
    {
        return Level::forSettings();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $min = (int) config('bu.profile.interests_min');
        $max = (int) config('bu.profile.interests_max');

        return [
            'pronouns' => ['nullable', 'string', 'max:'.self::PRONOUNS_LIMIT],
            'reason' => ['nullable', Rule::in(array_keys(config('bu.profile.reasons')))],
            'seeking' => ['nullable', Rule::in(array_keys(config('bu.profile.seeking')))],
            'location' => ['nullable', 'string', 'max:'.self::LOCATION_LIMIT],
            'interests' => ['array', 'max:'.$max, fn (string $attribute, mixed $value, callable $fail) => $value !== [] && count($value) < $min
                ? $fail(__('Add at least :min interests, or leave this empty.', ['min' => $min]))
                : null],
            'interests.*' => ['string', 'max:'.self::INTEREST_LIMIT],
            'sayHi' => ['nullable', 'string', 'max:'.self::SAY_HI_LIMIT],
            'levels' => ['required', 'array'],
            'levels.*' => [Rule::in(array_map(fn (Level $level): string => $level->value, Level::forSettings()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pronouns.max' => __('Pronouns are short. :max characters at most.', ['max' => self::PRONOUNS_LIMIT]),
            'location.max' => __('Keep this to :max characters.', ['max' => self::LOCATION_LIMIT]),
            'interests.max' => __('Choose up to :max interests.', ['max' => config('bu.profile.interests_max')]),
            'interests.*.max' => __('Keep each interest under :max characters.', ['max' => self::INTEREST_LIMIT]),
            'sayHi.max' => __('Keep this to :max characters.', ['max' => self::SAY_HI_LIMIT]),
            'reason.in' => __('Please choose one of the options.'),
            'seeking.in' => __('Please choose one of the options.'),
        ];
    }

    /** @return array<string, mixed> */
    private function stored(Profile $profile): array
    {
        return (array) (((array) $profile->getAttribute('attributes'))[self::KEY] ?? []);
    }
}
