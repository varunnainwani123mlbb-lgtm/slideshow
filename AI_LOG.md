# AI log

> **Edit this file before submitting.** The assignment grades how *you* directed the AI and caught its mistakes.
> Entries 1-5 below describe what actually happened while this first version was generated. Replace or extend them
> with your own prompts, and add every real mistake you find while testing (see the checklist at the bottom).
> Do not invent mistakes that did not happen; be ready to explain each entry in your viewing.

## 1. Initial request
**Prompt:** "Make the Visitor Photo Slideshow web app with PHP, VS Code and phpMyAdmin, give me a zip and how to run it" (plus the assignment text).
**Result:** Plain PHP + MySQL project, four pages, API for the screen, docs and tests.
**My decision:** Kept it framework-free so I can explain every file.

## 2. Returning-visitor design
**Prompt:** (add yours) e.g. "How can a returning visitor be identified without a login?"
**Result:** Cookie token, hash stored in DB; name alone rejected because people share names.
**My decision:** Accepted; the limitation (new browser = new visitor) is written in ASSUMPTIONS.md #1.

## 3. AI was wrong: photos could be skipped on the screen (concurrency)
**What the first draft did:** inserted photos with plain auto-increment ids and let the screen poll `id > last_id`.
**How it was noticed:** while reasoning about "several people upload at once": upload A gets id 10, upload B gets id 11 and commits first; the screen sees 11, sets `last_id=11` and never shows 10.
**Fix:** publish rows in one transaction under `GET_LOCK('photo_publish')`, with all slow image work done before the lock. Documented in ARCHITECTURE.md. Test #12 in `tests/TEST_PLAN.md` checks it.

## 4. AI was wrong: over-engineered CSS on the thank-you page
**What the first draft did:** a rotated vertical label and complex CSS `mask` notches on the ticket stub.
**How it was noticed:** reviewing the CSS, the rotated text used `height:0` and positioning tricks that would clip text and break on mobile, and the masks were hard to explain.
**Fix:** removed both; the stub is a plain flex column with a dashed border. Simpler and responsive.

## 5. Making each page look different
**Prompt:** "make the UI different on every page so it doesn't look AI-made"
**Result:** four visual identities: cobalt photo-booth sheet (upload), cinema ticket (thanks), film contact sheet (my photos), full-screen drifting photos (display).
**My decision:** (add what you changed, e.g. colours, wording).

## Add your own (examples of things worth testing and logging)
- Upload a `.php` or text file renamed `.jpg`: is it rejected?
- Upload a portrait iPhone photo: is it rotated correctly?
- Upload from two phones at once: any lost or duplicated photo?
- Does it work with `post_max_size` smaller than your file?
- Does the display recover after MySQL is restarted?
For each thing that failed: what you asked, what the AI said, how you noticed, what you changed.
