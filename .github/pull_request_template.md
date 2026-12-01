## What

<!-- One or two sentences: what does this PR change? -->

## Why

<!-- The problem it solves or the roadmap item it delivers. -->

## Module(s) touched

- [ ] Core
- [ ] Auth
- [ ] Accounts
- [ ] Catalog
- [ ] Listings
- [ ] Admins
- [ ] Settings
- [ ] Dashboard
- [ ] Frontend only

## Checklist

- [ ] Controllers are thin (DTO → one Action or Service → response)
- [ ] No writes to another module's tables
- [ ] No internal `id` exposed (uses `public_id`)
- [ ] Policies / `authorize()` in place for new endpoints
- [ ] Eager loading checked (no N+1 queries)
- [ ] RTL checked in the browser (logical Tailwind properties only)
- [ ] Tests added or updated, and `composer ci:check` passes locally

## Screenshots

<!-- For UI changes: before / after, in RTL. -->
