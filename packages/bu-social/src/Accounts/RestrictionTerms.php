<?php

declare(strict_types=1);

namespace bu\Social\Accounts;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * What a moderator decided: pause the account until a date, or close it, and the two reasons for it.
 * The private reason is for moderators and the audit log; the member is shown the other. Built only
 * from a complete decision, so nothing downstream has to ask whether a reason is missing.
 */
final readonly class RestrictionTerms
{
    public const PRIVATE_MAX = 2000;

    public const MEMBER_MAX = 1000;

    private function __construct(
        public string $kind,
        public ?Carbon $endsAt,
        public string $privateReason,
        public string $memberReason,
    ) {
        abort_unless(in_array($kind, [Restriction::SUSPENSION, Restriction::BAN], true), 422);
        abort_if($kind === Restriction::SUSPENSION && ($endsAt === null || ! $endsAt->isFuture()), 422);
        abort_if($kind === Restriction::BAN && $endsAt !== null, 422);
        abort_if($privateReason === '' || mb_strlen($privateReason) > self::PRIVATE_MAX, 422);
        abort_if($memberReason === '' || mb_strlen($memberReason) > self::MEMBER_MAX, 422);
    }

    /** $endsOn is a date, as a form sends it: the pause ends when that day begins. */
    public static function make(string $kind, ?string $endsOn, string $privateReason, string $memberReason): self
    {
        return new self(
            $kind,
            $kind === Restriction::SUSPENSION ? Carbon::parse((string) $endsOn)->startOfDay() : null,
            trim($privateReason),
            trim($memberReason),
        );
    }

    /**
     * What a form must satisfy before it is turned into terms, worded for the person filling it in.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'kind' => ['required', 'in:'.Restriction::SUSPENSION.','.Restriction::BAN],
            'endsOn' => ['exclude_unless:kind,'.Restriction::SUSPENSION, 'required', 'date', 'after:today'],
            'privateReason' => ['required', 'string', 'max:'.self::PRIVATE_MAX],
            'memberReason' => ['required', 'string', 'max:'.self::MEMBER_MAX],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'endsOn.required' => __('Choose the day the pause ends.'),
            'endsOn.after' => __('Choose a day after today.'),
            'privateReason.required' => __('Write a note for the record. Only moderators will read it.'),
            'memberReason.required' => __('Write what you will tell them. They will read this.'),
            'privateReason.max' => __('Keep the note under :max characters.', ['max' => self::PRIVATE_MAX]),
            'memberReason.max' => __('Keep this under :max characters.', ['max' => self::MEMBER_MAX]),
        ];
    }

    /**
     * Validate a form's four fields and build the terms. Messages are the form's own.
     *
     * @param  array{kind: string, endsOn: ?string, privateReason: string, memberReason: string}  $input
     */
    public static function fromForm(array $input): self
    {
        $data = Validator::make($input, self::rules(), self::messages())->validate();

        return self::make($data['kind'], $data['endsOn'] ?? null, $data['privateReason'], $data['memberReason']);
    }
}
