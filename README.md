# Community Upload Guard

Internal plugin ID: `community_upload_guard`

This plugin complements Community by preventing non-admin users from uploading photos directly into their Community root album. The root album remains available as a parent for creating subalbums, while descendant albums remain valid upload targets.

Current MVP behavior:

- removes direct Community root album IDs from `upload_categories`
- preserves `create_categories`
- rejects crafted upload requests that target the root album because Community validates against the filtered permission list
- leaves administrator and webmaster behavior unchanged

Focused unit tests live in `tests/UploadTargetFilterTest.php`.
