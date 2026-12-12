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
