# ddm
## Start local PHP server
`php -S localhost:8080`

## Flow
![alt text](image.png)

1. GET — Validates rennen ID, loads race info, driver list, and existing results.
2. DELETE POST — Removes one driver’s result for this race.
3. SAVE POST — Parses submitted rows, sorts by adjusted time, assigns positions/points, upserts to DB.
4. Display — Shows results sorted by GZeit, with live position numbers for display only.