# ADR 001: Upload Guard Hook Strategy

## Status

Accepted and implemented.

## Context

Community calculates upload permissions before rendering the add-photos page and validates direct uploads server-side from the same permission array.

Community Upload Guard needs to:

- remove the direct Community root album from `upload_categories`
- preserve `create_categories`
- reject crafted POST attempts to the root album server-side
- avoid maintaining a local patch against the Community plugin if a stable hook exists

An initial attempt to apply the filter on `loc_begin_page_header` was not reliable enough in the live runtime validation. Cypress still observed the unfiltered root album in the selector, which meant the hook timing did not consistently control the final add-photos permissions used by Community.

## Decision

Use `loc_end_index` with priority `EVENT_HANDLER_PRIORITY_NEUTRAL - 10` to apply the guard before Community's own `community_index` handler includes `add_photos.php`.

Implementation shape:

1. Community sets `$page['section'] = 'add_photos'` in `community_section_init`.
2. Community Upload Guard runs on `loc_end_index` earlier than Community's include handler.
3. The plugin filters `$user['community_permissions']['upload_categories']` in place.
4. Community's `add_photos.php` reads the already-filtered permission array for both selector rendering and crafted-request validation.

## Consequences

Positive:

- no local patch is required in the Community plugin
- the same filtered permission array controls both UI and server-side rejection
- the hook decision is validated by focused Cypress coverage against the real runtime

Trade-offs:

- the plugin depends on Community continuing to include `add_photos.php` from `community_index` on `loc_end_index`
- activation order matters operationally because the guard has no effect until the plugin is active in Piwigo

## Validation Evidence

- PHPUnit filter tests pass locally
- Cypress coverage passes for:
  - owner root hidden, child targets visible
  - root preselection adjusted
  - crafted direct root upload rejected
  - root still available for subalbum creation
  - other users blocked from the owner's tree
  - admin behavior unchanged

## Alternatives Considered

### `loc_begin_page_header`

Rejected in practice. It looked plausible from static inspection but did not consistently produce the expected runtime behavior in the validated staging gallery.

### Local patch inside Community `add_photos.php`

Rejected for the MVP because the hook-based solution proved reliable after moving to `loc_end_index`. A local patch would create a higher maintenance burden for Community upgrades.
