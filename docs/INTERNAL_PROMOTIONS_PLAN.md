# BeU Social internal promotions

Add a **Discover More** card for projects in the BeU ecosystem. Start with a single card in the Home sidebar, managed through **Admin → Community → Promotions**. Launch candidates are Beautifully Uncensored Podcast, Bryn Journal, and EventWillow. Confirm the official links, artwork, and copy before activating each campaign.

## Where the feature fits

The BeU member Home route (`bu.home`) loads the package's Livewire `Home` component. Its Blade view already provides an `aside` slot for the BeU shell, which displays the right sidebar at the Tailwind `xl` breakpoint and above. The same view renders the mixed feed of posts and group discussions. The Filament admin panel is team-aware and explicitly registers its Community resources.

| Area | Integration |
| --- | --- |
| Package | Own promotions, selection, and persistence under `packages/bu-social/src/Promotions/`. Put migrations in the package's existing migration directory. The [package provider](../packages/bu-social/src/buServiceProvider.php) already loads migrations, views, and the `bu` Livewire namespace. |
| Member UI | Add a reusable card view and a `bu::promotion-slot` Livewire component. Mount it in the [Home view's](../packages/bu-social/resources/views/livewire/home.blade.php) existing sidebar near the community discovery links. Keep the [shell's](../packages/bu-social/resources/views/layouts/app.blade.php) responsive behavior. |
| Administration | Register a package-owned `PromotionResource` in the [admin provider](../app/Providers/Filament/AdminPanelProvider.php). Explicitly opt out of Filament tenant scoping for this resource and enforce the existing team-agnostic super-admin check in policies and server-side actions. Panel and tenant access rules still apply. |
| Feed | For the later mobile slot, render the card between existing feed items at the Blade layer. The [Home component](../packages/bu-social/src/Livewire/Home.php) and `MixedTimeline` remain the source of organic items, order, visibility, and counts. Promotions have no publication, reaction, comment, search, notification, or moderation record. |

## Architecture and delivery phases

### Phase 1 — Home sidebar pilot

1. Add a package-owned `Promotion` model and one campaign table. Use the package's database naming conventions and set the model's table explicitly. Treat each row as one campaign.

   | Fields | Rules |
   | --- | --- |
   | `id`, `name`, timestamps | Stable record ID, internal campaign name, and normal Laravel timestamps. |
   | `title`, `description`, `cta_label` | Required plain text, escaped by Blade. Set length limits that fit the card. |
   | `image_path`, optional `image_alt` | Optional artwork from BeU-managed storage. Require alt text when the image adds information, and use empty alt text when it repeats the nearby copy. |
   | `destination_url` | An absolute HTTPS URL on an explicitly approved product host. Validate normalized hostnames and reject user information and unexpected ports. Use a direct link with a no-referrer policy. |
   | `placements`, `weight` | A nonempty JSON list drawn from a code-owned placement enum, initially `home-sidebar` only. Weight is a bounded positive integer with default `1`. |
   | `is_active`, `starts_at`, `ends_at` | Campaigns start disabled. Store dates in UTC, show the timezone in Filament, and require the end to follow the start when both are set. Start is inclusive, end is exclusive, and null means open-ended. |

2. Add a selector that checks the global feature switch, approved placement, campaign dates, active status, and member preferences when those are available. Select from eligible campaigns by relative weight using a testable random draw. Choose once per slot on page mount and keep the selection stable through Livewire polling and ordinary updates. Revalidate the selected campaign server-side when the slot renders. If it becomes ineligible, remove the card and wait until the next visit to select again.
3. Add a Filament list with derived Draft, Scheduled, Active, and Ended status labels, plus create, edit, activate, pause, and a preview using the same member card view. Validate input on write and recheck destination eligibility before rendering. Restrict artwork to validated raster images on the existing storage layer, with size and dimension limits.
4. Use one clearly labeled **Discover More** card, a descriptive CTA, visible keyboard focus, and existing theme tokens. Render an empty slot with no visible gap when no campaign qualifies. Keep launch placements on authenticated, onboarded member pages.
5. Deploy the additive migration with the feature switch off by default. Stage approved campaigns as inactive, preview and smoke-test them, then enable the feature and activate the launch campaigns. Pause a campaign in Filament or turn off the switch to remove promotions on subsequent renders. Keep stored campaign data for re-enabling.

### Phase 2 — Contextual placements, mobile feed, and member controls

- Add EventWillow to the Groups directory (`bu.groups`) or People discovery (`bu.people`). Consider Bryn Journal on a general Reflections landing surface only if it sits outside the private writing flow. The Home sidebar can continue to promote Bryn Journal without a Reflections placement. Beautifully Uncensored Podcast is a candidate for the Home feed. Each placement is chosen from the route or view, independent of member content.
- Add **Hide promotions** to [member settings](../packages/bu-social/src/Livewire/Settings.php), following the existing package-owned `BU_member_preferences` pattern and preserving existing preferences when updating the new field. Default to showing promotions and persist the choice for the signed-in member. Add persistent per-campaign dismissal keyed by campaign and member, with access restricted to the current member and cleanup on account deletion. Dismissing a card leaves its slot empty for that visit.
- On layouts below the sidebar breakpoint, pilot one labeled Home feed card after the eighth visible organic item in the default **All** feed. Count posts and group discussions as organic items. Leave short, empty, or filtered feeds alone. Use a stable slot key and the existing loaded-at snapshot so polling and load-more do not duplicate the card or move posts. On wider layouts, show the sidebar card only. Revisit repeat spacing within the originally discussed range of eight to twelve organic items once the single-slot pilot is reviewed.

### Phase 3 — Aggregate measurement

- Add `bu_promotion_stats` (apply the package's table naming conventions) with a unique key on UTC day, promotion ID, and placement, plus atomic impression and click counters. Add a super-admin report for daily totals, placement totals, and clicks divided by impressions when the denominator is greater than zero.
- Count a view after at least 50% of the card is visible for one continuous second while the document is visible. Use Intersection Observer and count once per rendered slot per page visit. Record an explicit CTA activation with a same-origin best-effort POST that never delays the direct link. Report counts as slot views and CTA activations.
- Protect collection with authenticated, CSRF-protected, rate-limited requests. Accept only the event type and a short-lived server-issued slot token. Revalidate campaign, placement, and member eligibility. Use expiring, random event keys for retry deduplication, with no member identifier in the deduplication store. Ensure concurrent accepted events update the same aggregate correctly. Use a separate measurement switch so reporting can be disabled independently of the cards.
- Review privacy copy and log configuration before enabling collection. Start with a proposed 90-day rolling retention period for daily totals and a scheduled purge. Consider static campaign and placement UTM tags only after reviewing destination analytics. Use a generic placement value for any approved Reflections promotion so the destination cannot infer the private page context.

### Phase 4 — Optional cross-product distribution

Revisit only if multiple BeU products need shared campaign management. Use a server-to-server catalog of approved copy, assets, dates, and destinations. Each product owns its placement and privacy rules and can fall back to its local campaigns when the catalog is unavailable. Keep member data and attribution within each product.

## Privacy rules for every phase

- Select promotions using the explicitly mounted placement, campaign settings, and member visibility preferences. Keep messages, private reflections, check-ins, group membership, reactions, and other activity out of selection.
- Reserve private messages, onboarding, safety, account-status, and support surfaces for their intended workflows. Keep contextual slots outside private group discussions and editors.
- Serve artwork from BeU-managed storage and make no request to a destination until the member follows the CTA. Exclude tracking pixels, remote embeds, ad scripts, campaign cookies, and cross-product member identifiers. Send no referrer, personal data, or signed-in state to a destination.
- Store only aggregate measurement data and short-lived random deduplication keys. Keep member IDs, full URLs, IP addresses, and user agents out of the reporting pipeline and collection logs. Keep member-linked suppression records solely for rendering preferences, following existing account data deletion practices.

## Tests and acceptance criteria

Use the repository's Pest feature suite for authenticated routes, Filament permissions, Livewire interactions, and persistence. Add deterministic tests for selection and browser checks for layout, focus, and measurement visibility. Extend the existing [Home feed](../tests/Feature/Coven/MixedFeedTest.php) and [team-agnostic admin](../tests/Feature/SuperAdminGateTeamAgnosticTest.php) coverage where relevant. Run the feature suite for each phase and the declared asset build for UI changes.

| Gate | Acceptance criteria and verification |
| --- | --- |
| Phase 1 · Administration | A super-admin with panel access can create, preview, schedule, edit, and pause a site-wide campaign across permitted tenant contexts. Members, moderators, and team admins cannot view or mutate campaigns through direct resource URLs or Livewire actions. Invalid destinations, dates, placements, weights, and artwork are rejected. Cover missing active permission-team context as well as wrong-tenant access. |
| Phase 1 · Eligibility | With the switch off, no eligible campaign, or outside the schedule window, the sidebar has no card or gap. Check exact start and end boundaries using a frozen clock. Allowed active campaigns produce at most one card on Home, with deterministic coverage for the weighted draw. Polling leaves the selected card stable. Pause, expiry, and host removal suppress it on the next slot render. |
| Phase 1 · Browser | The card is readable with keyboard and screen reader navigation in both themes, the CTA opens the approved destination without a referrer, and smaller screens retain the existing layout. Browser network inspection shows only BeU-hosted asset requests before the CTA is used and no measurement request in the pilot. |
| Phase 2 · Placement and preferences | An eligible mobile All feed shows one card after item eight. Wide, filtered, empty, and short feeds follow their declared placement rules. Compare organic IDs and order, load-more boundaries, new-item counts, reactions, and visibility with promotions enabled and disabled. Dismissal survives reload, hide-all applies to every placement and can be reversed, and one member cannot change another member's preferences. Test the excluded routes explicitly. |
| Phase 3 · Measurement | Hidden or briefly visible cards do not count. A qualifying card counts once per visit across re-renders and retries. Link navigation succeeds when collection is disabled or unavailable. Replayed, expired, or ineligible event submissions do not inflate totals. Concurrent valid events produce correct daily totals, reports handle zero impressions, the purge removes expired rows, and test payloads, stored rows, and collection logs contain no member data. |

Phase 1 is ready to ship when its acceptance criteria pass and approved launch copy and destinations are entered in Filament. Phases 2 and 3 can ship independently after the sidebar pilot, with measurement off until its privacy and reporting checks pass.
