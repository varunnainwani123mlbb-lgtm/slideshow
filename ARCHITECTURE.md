# Architecture

## Stack and reasons
| Choice | Why |
|--------|-----|
| PHP 8.1, no framework | Required by the assignment; small app, so a framework would hide the parts we have to explain. |
| MySQL via PDO (prepared statements) | Visitors and photos are relational; phpMyAdmin is already part of the setup; foreign keys keep data consistent. |
| GD library | Ships with XAMPP; enough for resize, rotate and JPEG re-encode. |
| Polling every 3 s (not WebSockets) | Works on plain Apache/PHP and old TV browsers; 3 s delay is acceptable. |
| Vanilla JS/CSS, one stylesheet per page | No build step; each page can have its own look. |
| Cookie token | See ASSUMPTIONS #1. |

## Data model
```mermaid
erDiagram
    VISITORS ||--o{ PHOTOS : uploads
    VISITORS {
        int id PK
        char token_hash UK "sha256 of cookie token"
        varchar name
        datetime created_at
        datetime last_seen_at
    }
    PHOTOS {
        int id PK "auto-increment, defines play order"
        int visitor_id FK "ON DELETE CASCADE"
        varchar filename UK "random 32 hex + .jpg"
        smallint width
        smallint height
        int bytes
        datetime consent_at
        datetime created_at
    }
```

## Upload and playback flow
```mermaid
sequenceDiagram
    participant P as Phone
    participant U as upload.php
    participant FS as uploads/
    participant DB as MySQL
    participant TV as display.php (TV)
    P->>U: POST name, consent, photos
    U->>U: CSRF, consent, name, count, hourly limit
    loop each file
        U->>U: finfo + getimagesize + size/pixel checks
        U->>FS: re-encode to random-name JPEG
    end
    U->>DB: GET_LOCK, INSERT photos (one transaction), COMMIT, RELEASE_LOCK
    U-->>P: redirect to thanks.php
    loop every 3 s
        TV->>DB: api/slides.php?after=last_id
        DB-->>TV: new photos grouped by visitor + that visitor's previous photos
    end
    TV->>TV: play new photos, then previous ones, else loop recent
```

## Key decisions
- **Returning visitor:** cookie token, hashed in the DB.
- **Privacy:** explicit consent checkbox, consent time stored, visitor can delete one photo or everything, EXIF removed, original filenames dropped.
- **Validation:** file contents checked (not the extension or browser MIME type); size, pixel, count and per-hour limits; files stored under random names; `uploads/.htaccess` blocks script execution.
- **Concurrency:** (1) random filenames so two files never collide; (2) heavy work (validation, resizing) happens before the DB lock; (3) rows are inserted in one transaction under `GET_LOCK` so ids become visible in order — otherwise a screen could read id 11, remember `last_id=11`, and never see id 10, which committed a moment later; (4) if the DB insert fails, the new files are deleted.
- **Display:** two stacked layers cross-fade; a blurred copy of the photo fills the sides so portrait and landscape both look right on 16:9.

## Known limits
No moderation, no admin page, cookie loss = new visitor, polling not push, no HTTPS on localhost.
