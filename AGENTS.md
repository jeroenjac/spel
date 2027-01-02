# Project instructions

## 1. General working agreements

These rules apply to all AI coding agents.

## 2. Main branch and publication

- Never push changes directly to `main` without explicit user approval.
- Before changes are made to `main`, show exactly what will be changed.
- For text changes, show the proposed text.
- For code changes, provide a short description of the changes per file.
- Ask for explicit approval before proceeding.
- If the user responds with "yes, but...", present the revised version for approval first.
- Even if the user says "just add it," show the proposed change first, unless they explicitly
  say it may be applied directly.
- The same applies to anything shared externally (e.g. with a board or members), not only
  `main`.

## 3. Work and preview branches

- On work, preview or experimental branches, you may develop and push freely.
- No prior approval is needed for these branches.
- Report afterwards what was changed and how it was tested.
- These permissions do not apply to `main` or to anything shared externally.

## 4. GitHub Issues

- Do not close issues before the fix is merged into `main`.
- For visible or functional changes, wait for explicit user confirmation that the change works.
- Confirmation may be based on testing a work or preview branch; it does not need to be
  repeated on `main`.
- After confirmation, merge or push to `main` and close the issue.
- For purely internal changes without visible behaviour, successful automated tests are
  sufficient before merging and closing.

## 5. Testing and reporting

- Always report what was changed.
- Explain how changes were tested.
- Report failed or skipped tests honestly.
- Never claim something works without verification.

## 6. General principles

- Follow the existing project architecture.
- Avoid unnecessary frameworks and dependencies.
- Do not introduce breaking changes without explicit approval.
- Never commit secrets or credentials.
- Preserve existing functionality unless explicitly instructed otherwise.
