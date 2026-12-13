---
paths:
  - '**'
---

# General

## Techcomfest 2027 entry: original work, no templates or site builders
This app is a Techcomfest 2027 Web Application competition entry. It must be original work that has never been published or entered in another competition. Never use website builders (Wix, WordPress, etc.) or pre-made templates/themes; frameworks and libraries (Laravel, React, Tailwind, shadcn primitives) are allowed.

## Single monorepo, publicly hosted
Keep backend and frontend in this one repository; never split them into separate repos. Every change must keep the app deployable to a public host that judges can open without credentials or local setup.

## Write code the team can explain
AI assistance is allowed, but the team must explain and defend any line of source code when judges ask during verification or the final. Prefer simple, readable code over clever abstractions, and add no dependency the team cannot justify.

## Conventional commits without co-author trailers
Write every commit message per Conventional Commits v1.0.0 using the `conventional-commits` skill. Never add `Co-Authored-By:` or any other attribution trailer (including AI tool attribution) to commits or PR descriptions, even when a tool suggests one.

## Track implementation progress in docs/implementation-plan.md
Before writing any code for a step in docs/implementation-plan.md, set that step's status to `In progress` in the §2 progress table with the start date and who is working on it, and commit that change with or before the first commit of the work. Start a step only when every step it depends on is `Done`. Tick the step's task checkboxes as tasks land; when finished, set `Done` with the finish date and the commit or PR. Mark paused work `Blocked` with the reason, and edit the step text in the same commit whenever its scope changes.
