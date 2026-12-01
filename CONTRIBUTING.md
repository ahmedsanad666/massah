# Contributing to Massah

This guide covers the workflow the project follows. Read the
[Architecture section of the README](README.md#architecture) first.

## Branching model

| Branch                            | Purpose                                                                                |
| --------------------------------- | -------------------------------------------------------------------------------------- |
| `main`                            | Always deployable. Protected: changes arrive only through pull requests with green CI. |
| `feat/<module>-<short-desc>`      | New feature, e.g. `feat/listings-search-filters`                                       |
| `fix/<module>-<short-desc>`       | Bug fix, e.g. `fix/auth-inactive-login`                                                |
| `refactor/…`, `docs/…`, `chore/…` | Everything else                                                                        |

```bash
git switch main && git pull
git switch -c feat/catalog-brand-crud
# ...work, commit...
git push -u origin feat/catalog-brand-crud
# open a pull request into main
```

## Commit messages

[Conventional Commits](https://www.conventionalcommits.org/). The scope is the **module name**:

```text
<type>(<module>): <imperative summary, max ~72 chars>
```

Types: `feat` · `fix` · `refactor` · `style` · `docs` · `test` · `chore`

```text
feat(listings): add WhatsApp contact button to listing page
fix(catalog): eager-load parent category to remove N+1
chore(deps): bump spatie/laravel-medialibrary
```

## Architecture rules (reviewers check these)

- Controllers stay thin: build a DTO, call **one** Action or Service, return a response.
- Actions depend on a `RepositoryInterface`, never on Eloquent models directly.
- A module never writes to another module's tables. Use that module's Action or an event.
- Never expose the internal `id`. Use the ULID `public_id` in every URL and API response.
- Use backed enums, not hard-coded status strings.
- Use `$request->validated()` or a DTO, never `$request->all()`.
- Use RTL-safe Tailwind classes only (`ms-`/`me-`/`ps-`/`pe-`, never `ml-`/`mr-`/`pl-`/`pr-`).

## Before opening a pull request

```bash
composer lint        # fix PHP style
composer ci:check    # frontend lint, TS types, Pint check, PHPStan, tests
```

CI runs the same checks, so a pull request with red CI won't be merged.
