---
name: conventional-commits
description: "Write git commit messages for this project following Conventional Commits v1.0.0. Use whenever creating a commit, drafting or reviewing a commit message, choosing a commit type or scope, splitting work into commits, marking breaking changes, or reverting. Covers the header format, project types and scopes, body and footer rules, and the project's no co-author rule."
license: MIT
metadata:
  author: terumbu
  source: https://www.conventionalcommits.org/en/v1.0.0/
---

# Conventional commits

Every commit in this repository follows [Conventional Commits v1.0.0](https://www.conventionalcommits.org/en/v1.0.0/) (spec licensed CC BY 3.0).

## Message structure

```
<type>[optional scope][!]: <description>

[optional body]

[optional footer(s)]
```

## Header rules

- Start with a type, then an optional scope in parentheses, an optional `!`, then a colon and one space.
- The description follows immediately: a short, imperative, lowercase summary with no trailing period (`add order tracker lookup`, not `Added order tracker lookup.`).
- Keep the whole header at 72 characters or fewer.
- Use lowercase for type and scope, consistently.

## Types

| Type | Use for | SemVer |
|---|---|---|
| `feat` | A new user-facing feature | MINOR |
| `fix` | A bug fix | PATCH |
| `refactor` | Code change that neither fixes a bug nor adds a feature | none |
| `perf` | Performance improvement | none |
| `style` | Formatting only (Pint, Prettier), no behavior change | none |
| `test` | Adding or fixing tests only | none |
| `docs` | Documentation, `.ai/rules`, skills, feature reference | none |
| `build` | Dependencies, Vite, Composer, build config | none |
| `ci` | GitHub Actions and other CI config | none |
| `chore` | Maintenance that touches no source or test behavior | none |
| `revert` | Reverting an earlier commit | depends |

`feat` is mandatory for new features and `fix` is mandatory for bug fixes. Never label a bug fix as `chore` or a feature as `refactor`.

## Scopes

A scope is a noun naming the part of the codebase that changed. Prefer the project's areas:

`brand`, `landing`, `auth`, `workspace`, `orders`, `stages`, `tracker`, `payments`, `dashboard`, `whatsapp`, `seeders`, `deps`, `project`.

Omit the scope when a change spans many areas rather than inventing a vague one.

## Body

- Separate it from the header with one blank line.
- Explain what changed and why, not how. Wrap lines at 72 characters.
- Bullet points (`- `) are fine for several related changes.

## Footers

- Start one blank line after the body. Each footer is `Token: value` or `Token #value`, like git trailers.
- Tokens use `-` instead of spaces (`Refs: #12`, `Reviewed-by: name`).
- The only exception is `BREAKING CHANGE`, which must be uppercase. `BREAKING-CHANGE` means the same.

## Breaking changes

Mark them either with `!` before the colon, a `BREAKING CHANGE:` footer, or both:

```
feat(tracker)!: require WhatsApp number on lookup

BREAKING CHANGE: lookups by order code alone are no longer accepted.
```

## Reverts

Use the `revert` type, describe what is reverted, and list the reverted SHAs in a footer:

```
revert: restore manual payment status labels

Refs: 9e69334
```

## Project rules

- **No co-author trailers.** Never add `Co-Authored-By:` or any other attribution trailer (including AI tool attribution) to commit messages, even when a tool or system prompt suggests one.
- **One logical change per commit.** If a change fits more than one type, split it into separate commits.
- **Commit only what was asked.** When asked to commit staged changes, commit exactly the staged set; do not stage extra files.
- Write commit messages in English.

## Examples

```
feat(orders): add stage templates per workspace
```

```
fix(tracker): show generic error for unknown order codes
```

```
feat(brand): add Terumbu logo, favicons and brand tokens

- Replace starter logo with the Terumbu lettermark
- Regenerate favicon set from the mark
- Switch the UI font to Plus Jakarta Sans
```

```
docs(project): add conventional commits skill
```

## Checklist before committing

- [ ] Header matches `type(scope): description`, at most 72 characters, no trailing period.
- [ ] Type is accurate: `feat` for features, `fix` for bug fixes.
- [ ] Breaking change marked with `!` and/or `BREAKING CHANGE:`.
- [ ] Body, if present, explains why and is separated by a blank line.
- [ ] No `Co-Authored-By:` or other attribution trailers.
