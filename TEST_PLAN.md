# Test plan

## Automated (no database needed)
Run: `php tests/run_tests.php`  — covers name cleaning, MIME/size/pixel checks, fake-image rejection, resize and re-encode.

Result: _paste the output of your run here._

## Manual tests (run after setup, with the display open on a second tab/TV)
Fill in the Result column yourself with PASS/FAIL, the date, and notes. Do not leave it blank when you submit.

| # | Test | Steps | Expected | Result |
|---|------|-------|----------|--------|
| 1 | Happy path | Open `index.php`, enter name, pick 1 photo, tick consent, send | Redirect to thanks page; photo appears on `display.php` within ~3 s and stays DISPLAY_SECONDS | |
| 2 | Consent required | Untick consent (disable the browser check if needed), submit | Error "Please tick the consent box", nothing saved | |
| 3 | Name required | Empty name | Error shown, nothing saved | |
| 4 | Multiple photos | Select 3 photos | All 3 play one after another | |
| 5 | Returning visitor | Upload again from the same browser | Form shows name; new photo plays first, then earlier photos with "Welcome back" label | |
| 6 | New browser = new visitor | Upload from a private window | Treated as new visitor, no earlier photos | |
| 7 | Wrong file type | Upload a `.pdf`, a `.gif` and a `.txt` renamed to `.jpg` | Each rejected with a message | |
| 8 | Too large | Upload a file bigger than MAX_FILE_MB | Rejected with size message | |
| 9 | Too many files | Select MAX_FILES + 1 photos | Rejected / warned | |
| 10 | EXIF stripped | Upload a phone photo with GPS; download from `uploads/`, inspect with an EXIF viewer | No GPS/camera data present | |
| 11 | Rotation | Upload a portrait phone photo | Displays upright | |
| 12 | Simultaneous uploads | Open 3 browsers/phones, send at the same moment | All photos appear, none lost, no duplicate files | |
| 13 | Delete one | `me.php` → Delete on one photo | Gone from page and from `uploads/`; never shown on display again | |
| 14 | Delete everything | `me.php` → Delete everything | Visitor row, photos, files removed; cookie cleared | |
| 15 | Hourly limit | Set HOURLY_LIMIT=2 in `.env`, upload 3 photos | Rejected with limit message | |
| 16 | PHP executed from uploads | Try opening `uploads/x.php` after placing a file there by hand | 403 Forbidden | |
| 17 | Screen restart | Reload `display.php` | Does not replay old uploads; loops recent photos | |
| 18 | DB down | Stop MySQL, open `index.php` | Friendly error, no stack trace | |
