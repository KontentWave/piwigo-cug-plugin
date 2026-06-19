# Community Upload Guard `project_sheet.md` (The Present 📜)

This document is the living technical specification for the small companion plugin **Community Upload Guard**.

The plugin is intentionally separate from **Core Privacy Toggle (CPT)**. CPT manages album ownership, privacy, sharing, and representative images. Community Upload Guard manages one narrow Community-upload policy: **a Community user root album is a container only; photos must be uploaded into descendant subalbums.**

---

## Phase 1 (MVP): Root Album Upload Lock

### `Action`

Prevent non-admin Community users from uploading photos directly into their top-level Community user album while still allowing uploads into that user's descendant subalbums.

Example target structure:

```text
/slecna1                       ← container only, no direct photo upload
/slecna1/slecna1_album1         ← upload allowed
/slecna1/slecna1_album2         ← upload allowed
```

### Status

Implemented MVP.

Current state:

- plugin code is active and validated in the local staging gallery
- PHPUnit filter tests pass locally
- focused Cypress coverage passes against the real Piwigo runtime
- no Community core patch was required

### Problem Statement

The Community plugin can create or assign one direct user album through `categories.community_user`. In the target gallery model, that direct user album acts as a public/organizational container, while actual photos belong inside child albums.

Without an upload guard, the Community upload page may offer the root album itself as an upload destination. This allows a mixed structure where some photos are placed directly in `/slecna1` and others in `/slecna1/slecna1_album1`, which is undesirable for this gallery.

### Design Decision

Implement this as a small companion plugin, not as part of CPT core.

**Reasoning:**

- CPT should remain focused on album management, privacy, sharing, effective ownership, and representative image selection.
- Community owns the upload workflow and validates upload targets.
- A small companion plugin isolates the site-specific upload policy and avoids turning CPT into a general Community behavior patch layer.
- If Piwigo/Community hooks cannot modify the upload target list early enough, the companion plugin documentation may explicitly allow a minimal local Community patch as a fallback.

### Scope

#### In scope

- Detect the current user's direct Community root album or albums.
- Remove those root album ids from Community's `upload_categories` permission array for non-admin users.
- Keep descendant album ids available as upload targets.
- Keep the root album usable as a **create-subalbum parent**, unless a later policy explicitly forbids that.
- Block direct POST/upload attempts to the root album by ensuring the root id is absent from the server-side permission array before Community validates the upload.
- Optionally show a short explanatory message on the upload page when the root was removed from the target list.

#### Out of scope

- CPT privacy/sharing logic.
- Changing album visibility.
- Changing who owns an album.
- Preventing admins/webmasters from uploading into root albums.
- Removing or hiding the root album from public browsing.
- Preventing creation of subalbums under the root album.
- Editing Community's database schema.

### Dependency Model

Required:

- Piwigo
- Community plugin active
- Community user albums enabled or manually assigned through `categories.community_user`

Recommended but not required:

- Core Privacy Toggle active, if the same installation wants inherited ownership, privacy shortcuts, sharing, and representative images.

### Upload Policy

For non-admin users:

1. Determine direct Community user root albums:

   ```sql
   SELECT id
     FROM categories
     WHERE community_user = <current_user_id>
   ```

2. Remove those ids from:

   ```php
   $user['community_permissions']['upload_categories']
   ```

3. Do **not** remove those ids from:

   ```php
   $user['community_permissions']['create_categories']
   ```

   This preserves the ability to create child albums below the root container.

4. If the user opens `/add_photos` from the root album and the root was preselected through `category_id`, clear the invalid preselection or replace it with the first allowed descendant target.

5. If no descendant upload targets remain, the upload form should show a clear "no allowed upload target" state instead of silently falling back to the root.

For admins/webmasters:

- Do not modify upload permissions.

### Preferred Hook Strategy

The plugin should modify Community permissions **before** Community's `add_photos.php` reads them.

Implemented hook flow:

1. Register on `loc_end_index` with priority `EVENT_HANDLER_PRIORITY_NEUTRAL - 10`.
2. Let Community's own `community_section_init` establish the section first.
3. Check that the current page is the Community add-photos section:
   - `$page['section'] === 'add_photos'`, or
   - `$tokens[0] === 'add_photos'`
4. Apply the upload-target filter to:

   ```php
   $user['community_permissions']['upload_categories']
   ```

5. Let Community continue normally; its `community_index` handler runs later on the same `loc_end_index` event and includes `add_photos.php` with the filtered permissions already in place.

Notes:

- An earlier `loc_begin_page_header` attempt was not reliable enough in the real runtime validation.
- The final implementation uses `loc_end_index` earlier than Community's include handler, which proved reliable.
- No local Community patch was needed.

### Proposed File Structure

```text
community_upload_guard/
├── composer.json
├── composer.lock
├── main.inc.php
├── maintain.class.php
├── phpunit.xml.dist
├── include/
│   └── functions.inc.php
├── language/
│   ├── en_UK/
│   │   └── plugin.lang.php
│   ├── es_ES/
│   ├── fr_FR/
│   ├── hu_HU/
│   ├── ru_RU/
│   ├── sk_SK/
│   ├── uk_UA/
│   └── zh_CN/
├── tests/
│   ├── bootstrap.php
│   └── UploadTargetFilterTest.php
└── .github/
   ├── adr-001-upload-guard-hook-strategy.md
   ├── CUG_project_sheet.md
   └── community_upload_guard.feature
```

### Main Functions

```php
cug_is_community_add_photos_page(): bool
```

Detects whether the current request is the Community add-photos page.

```php
cug_get_user_root_album_ids(int $user_id): array
```

Returns direct root albums where `categories.community_user = user_id`.

```php
cug_filter_upload_categories(array $upload_category_ids, int $user_id): array
```

Removes direct root album ids while preserving descendants.

```php
cug_apply_upload_guard(): void
```

Reads `$user['community_permissions']`, filters `upload_categories`, stores diagnostic state, and optionally adjusts an invalid `category_id` preselection.

```php
cug_current_user_can_bypass_guard(): bool
```

Returns true for admins/webmasters or explicitly configured bypass statuses.

```php
cug_localized_notice(string $message_key): string
```

Returns the translated user-facing notice and applies script-friendly font stacks for Russian, Ukrainian, and Simplified Chinese.

### Pseudocode

```php
function cug_apply_upload_guard()
{
  global $user, $page;

  if (!cug_is_community_add_photos_page()) {
    return;
  }

  if (cug_current_user_can_bypass_guard()) {
    return;
  }

  if (empty($user['community_permissions']['upload_categories'])) {
    return;
  }

  $before = array_map('intval', $user['community_permissions']['upload_categories']);
  $after = cug_filter_upload_categories($before, (int) $user['id']);

  $user['community_permissions']['upload_categories'] = array_values($after);

  if (isset($_GET['category_id']) && !in_array((int) $_GET['category_id'], $after, true)) {
    unset($_GET['category_id']);
    // Optional: store a user-facing notice for the upload page.
  }
}
```

### Security Rules

- Never rely on hiding an option only in HTML.
- The root album id must be removed from the server-side upload permission array before Community validates the upload.
- The filter must be applied to the authenticated user's permissions only.
- Admin/webmaster bypass must be explicit.
- Do not grant any new category id. Only remove ids from the existing Community-generated permission set.
- Use integer casting for all ids.
- Preserve Community's own quota, moderation, and file validation behavior.

### Accessibility Notes

This MVP does not require a new custom widget.

If a message is shown, it should be plain text near the upload target selector, for example:

```text
Please choose one of your subalbums for photo uploads.
```

Requirements:

- Message must be visible text, not icon-only.
- If inserted near a `<select>`, it should be associated with the selector through normal visual proximity or `aria-describedby`.
- Do not disable the selector without explanation.

### PHPUnit Test Plan

Unit-test the pure filter logic first.

1. **Root removed, children preserved**

   Input:

   ```php
   upload_categories = [10, 11, 12]
   root_album_ids = [10]
   ```

   Expected:

   ```php
   [11, 12]
   ```

2. **Multiple roots removed**

   Input:

   ```php
   upload_categories = [10, 11, 20, 21]
   root_album_ids = [10, 20]
   ```

   Expected:

   ```php
   [11, 21]
   ```

3. **Unrelated upload targets preserved**

   The filter must not remove ids unless they are direct root ids for the current user.

4. **Admin bypass**

   When bypass is true, the original upload category list is unchanged.

5. **Empty descendant result**

   When only the root id was available, result becomes an empty list and the page should expose a controlled "no upload target" state.

6. **No ownership column / no Community root**

   If no root album is found for the user, the list remains unchanged.

7. **No privilege escalation**

   The filter never adds an id that was not already in Community's permission list.

Current implemented PHPUnit coverage:

- root removed, children preserved
- multiple roots removed
- unrelated targets preserved
- empty descendant result
- filter never adds ids
- normalization removes duplicates and invalid values

### Cypress / E2E Acceptance Scenarios

1. Owner opens Community add-photos page and sees child albums but not the root album in the upload target selector.
2. Owner attempts to upload directly to the root album using a crafted request and the upload is rejected.
3. Owner sees a plain-language notice telling them to choose a subalbum.
4. Invalid `category_id=<root_id>` preselection is adjusted to the first allowed child album.
5. Owner can still create a new child album under the root album if Community create-subcategory permission allows it.
6. Admin/webmaster still sees the root album as an upload target.
7. Another normal user does not see or use someone else's root or child albums.

Current implemented Cypress coverage:

- owner root hidden, children visible
- create-subalbum parent still includes the root album
- invalid root preselection adjusted
- crafted direct root upload rejected server-side
- another user blocked from the tree, including the valid no-selector state when no upload targets exist
- admin behavior unchanged

### Gherkin Coverage

Implemented in `.github/community_upload_guard.feature`.

The feature file should describe user-facing behavior, while PHPUnit covers the low-level array filtering and permission safety.

### Manual Testing Checklist

1. Log in as `slecna1`.
2. Open `/index.php?/add_photos` from the gallery menu.
3. Confirm `/slecna1` is not available as an upload target.
4. Confirm child albums such as `/slecna1/slecna1_album1` and `/slecna1/slecna1_album2` are available.
5. Confirm the page shows a plain-language notice telling the user to choose or create a subalbum.
6. Try `/add_photos&category_id=<root_id>` and confirm the root is not accepted as the target.
7. Submit a crafted direct upload request to the root id and confirm Community rejects it.
8. Open the create-subalbum dialog and confirm the root album is still available as a parent.
9. Log in as `slecna2` and confirm slecna1's tree is not available as upload targets.
10. Log in as admin and confirm admin behavior is unchanged.

Completed local validation:

- PHPUnit: `6/6` passing
- Cypress: `6/6` passing in `_qa/cypress/cypress/e2e/community_upload_guard.cy.ts`
- Real runtime activation confirmed in the local staging gallery

### Operational Notes

- This plugin should be activated after Community.
- The implemented hook uses `loc_end_index` with priority `EVENT_HANDLER_PRIORITY_NEUTRAL - 10`.
- Activation matters: until the plugin is active in Piwigo, Cypress will still observe unguarded Community behavior.
- No minimal Community patch is currently required.
- The rule is intentionally site-specific and may not belong upstream in Community as a default behavior.

### Definition of Done

- Project sheet finalized.
- Gherkin feature file written.
- PHPUnit filter tests pass.
- Upload selector no longer offers direct root albums to normal users.
- Direct POST/upload to root album is denied.
- Child-album targeting and root-parent subalbum creation continue to work.
- Admin/webmaster behavior is unchanged.
- Focused browser validation completed on the real `slecna1` tree.

Status: done for Phase 1 MVP.
