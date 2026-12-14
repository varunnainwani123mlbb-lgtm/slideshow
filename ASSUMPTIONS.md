# Assumptions

Every gap in the brief and the option chosen.

| # | Gap | Decision | Why |
|---|-----|----------|-----|
| 1 | How is a returning visitor identified? | A random token in an HttpOnly cookie (1 year). Only its SHA-256 hash is stored. The name field is pre-filled on return. | No login friction at a venue; no personal data like email or phone is needed. Limitation: a new browser/phone or cleared cookies looks like a new visitor. Name alone is not used, because two people can share a name and anyone could claim someone else's photos. |
| 2 | Who sees the display? | Anyone near the screen. The display page itself has no login. | It runs on a TV in a shared space. Do not expose it to the public internet without adding access control. |
| 3 | Consent | A required, unticked checkbox on the upload form states that name and photos are shown publicly. Consent time is stored per photo. | Photos of people are shown in public, so consent must be explicit and recorded. |
| 4 | Withdrawing consent | `me.php` lets a visitor delete any photo, or everything (name, photos, cookie). Deleted files are removed from disk. | Consent must be as easy to withdraw as to give. |
| 5 | Retention | Photos stay until the visitor deletes them. Only photos from the last `AMBIENT_HOURS` (24) loop when idle. | Returning visitors must see old photos. Looping everything forever would show people's photos longer than they expect. A venue operator can add a scheduled purge. |
| 6 | Minors | Not handled technically. The form is meant for adults or for children with a parent present. | Out of scope for the assignment; noted as a risk. |
| 7 | Slideshow duration | New photo: 10 s. Earlier photos of a returning visitor: 6 s each. Both configurable. | Long enough to notice, short enough that a queue of people does not wait too long. |
| 8 | Order | New photos play first (in upload order), then that visitor's earlier photos (newest first, max 8). New uploads wait for the current photo, then jump ahead of the idle loop. | The "as soon as upload completes" requirement. |
| 9 | When nothing is queued | The screen loops recent photos, or shows "Be the first on this screen" with the upload address. | A blank TV looks broken. |
| 10 | Opening the display | Does not replay history; it starts from "now". | A restarted TV should not replay everyone's photos. |
| 11 | File rules | JPEG, PNG, WebP; 5 MB each; 5 per upload; 20 per visitor per hour; max 40 megapixels. | Phones produce these; limits stop abuse and decompression bombs. |
| 12 | Image handling | Every image is re-encoded as JPEG (max 1920 px), which removes EXIF/GPS data and any hidden payload. Original filenames are never stored. | Privacy and security. HEIC (iPhone) is not supported; iPhones usually convert to JPEG on upload when the file picker is used. |
| 13 | Moderation | None. There is no approval step. | Requirement says the photo plays as soon as upload completes. Risk: inappropriate images. A venue operator can delete rows/files in phpMyAdmin. |
| 14 | Simultaneous uploads | Files get random names; database rows are published under a MySQL lock so the screen never skips a photo. | See ARCHITECTURE.md. |
| 15 | Transport security | HTTP on a local network in development. Production must use HTTPS (add `secure` to the cookie). | Local XAMPP has no certificate. |
| 16 | Admin area | Not built. Operator uses phpMyAdmin. | Not requested. |
| 17 | Names | Shown on screen exactly as typed (1–60 chars, HTML characters not allowed, escaped on output). | Simplicity; names are public and visitors consent to that. |
| 18 | Browser support | Current Chrome/Edge/Safari and the webOS TV browser. | Uses `fetch`, `async/await`, CSS animations. Older TVs may not run the display page. |
