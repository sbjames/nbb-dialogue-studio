# Handover: Add Copy Session ID on Brainstorming Cards

## Goal

Add a quick action in each brainstorming session card on `app/sister-site/brainstorming.php` so an admin can copy the active session ID directly from the card (useful for passing into GPT prompts or follow-up actions).

## Current behavior snapshot

- Session list is rendered from `storyBrainstormSessions($filters, 60)` inside `brainstorming.php`.
- Each card currently shows:
  - Title and summary
  - Intent, status, version badge, updated timestamp
  - `Edit` button and archive/restore form
- There is already a generic copy utility in `app/sister-site/assets/js/sister-site.js`:
  - `[data-copy-target]` buttons call `copyText()` and show toast `Copied.`

## Files to touch

- `app/sister-site/brainstorming.php`

Optional follow-up style updates:

- `app/sister-site/assets/css/sister-site.css` (only if copy button needs spacing/wording tweaks).

## Step-by-step implementation

1. In the session card actions block, add a copy control.

2. Attach a target element for each card containing the session ID.

3. Reuse existing copy JS:
   - Add `data-copy-target` on the button.
   - Keep the target as a unique selector (e.g., `#session-id-copy-<?= $sessionId ?>`).

4. Add a hidden or visually muted source element

   - Use an `<input type="text" ... readonly hidden>` or a `<span class="sr-only">` style element if you prefer visible semantics.
   - Ensure unique ID per card row to avoid duplicate-selector collisions.

5. Decide where to place the copied value:

   - Session ID badge (`ID: 123`) plus copy button
   - or only copy button if minimal UI is preferred.

## Suggested integration pattern

For each looped session card, keep the existing `$sessionId = (int)$session['id'];` in scope and add:

- A copy source element near the session summary or action row.
- A button in `.brainstorm-session-actions`:
  - text: `Copy ID`
  - classes: `btn`
  - attribute: `data-copy-target="#session-id-copy-<?= $sessionId ?>"`

This matches the existing copy flow in `sister-site.js` and will show `Copied.` via existing toast behavior.

## Recommended UX text

- Button label: `Copy Session ID`
- Optional toast override (if needed): keep default `Copied.` for consistency.

## Edge cases / cautions

- Add `type="button"` on the copy button so it never submits the POST form.
- Use unique IDs for copy targets across all sessions.
- Do not add server logic for this feature; it is a frontend-only action.
- Keep POST action labels unchanged (`save`, `archive`, `restore`, `save version`) so backend behavior remains stable.

## Validation checklist

- Open the brainstorming list and click `Copy Session ID` on multiple cards.
- Paste into a text field/input to confirm correct session ID.
- Confirm card `Edit` and archive/restore actions still work unchanged.
- Confirm no console errors from duplicated IDs or missing copy targets.

## Completion marker

Task is complete when at least one card action offers a one-click session ID copy and the copied value matches the `session_id` used by that row.
