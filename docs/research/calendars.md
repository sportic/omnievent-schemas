# What race calendars show

Read on 2026-12-24 to find what the format was missing: [Ahotu](https://www.ahotu.com/), [World's Marathons](https://worldsmarathons.com/) and [Finishers](https://www.finishers.com/). The result is version 2.1 of the format.

This is based on the home pages, one Ahotu filter page and eight event pages, some of them stored copies. The full filter list of Finishers and the values of several Ahotu filters could not be read, so the comparison is not complete.

## Added in 2.1

| Shown by the calendars | Seen on | Property |
|---|---|---|
| Sport as a filter | Ahotu, Finishers | `sportType` on event and race |
| Themes such as festive or charity cause | Finishers | event `tags` |
| Date confirmed or only expected | Finishers | event `dateConfirmed` |
| Number of participants | All three | `participantRange` on event and race |
| Edition number | Finishers | event `editionNumber` |
| Circuits such as SuperHalfs | Finishers | event `circuits` |
| Charity cause | Finishers | event `charities` |
| Medal, timing, showers, bag drop | All three | event `services` |
| Refund, transfer, deferral, change of distance | World's Marathons, Finishers | event `policies` |
| Getting there | World's Marathons, Finishers | event `travel` |
| Bib pickup, also per race | World's Marathons, Finishers | `type` and `appliesTo` in `schedule` |
| Cancellation insurance, paid deferral | Finishers | `type` in `products` |
| Separate start and finish | All three | race `finishLocation` |
| Course profile | World's Marathons, Ahotu | `course.profile` |
| City, forest, mountain, seaside | Finishers, World's Marathons | `course.environments` |
| Boston qualifier, UTMB Index, ITRA points | Finishers | race `qualifiesFor` |
| Aid stations | Finishers | race `aidStations`, `aidStationCount` |
| Mandatory gear, poles | Finishers | race `equipment` |
| Animals | Finishers | race `dogsAllowed` |
| Pacers by finish time | Finishers | race `pacers` |
| Wheelchair and visually impaired runners | Finishers | race `accessibility` |
| Competitive or not | World's Marathons | `competitive` on race and registration option |
| Sea or lake swim | Ahotu | `waterType` in `segments` |
| Price on site | Finishers | offer `salesChannel` |
| Health attestation, parental consent, club membership | Finishers, World's Marathons | known values of `eligibility.requirements` |

`entryMethod` on a registration option, such as lottery, was not on the pages read. It was added because large marathons give out places that way, and a calendar cannot present such an entry as open.

## Left out

| Shown by the calendars | Reason |
|---|---|
| Ratings and reviews | They belong to the calendar, not to the organizer. |
| "From" price, discount, other currencies | Worked out from `offers`. |
| Distance groups such as half marathon or Olympic | Worked out from `distance` and `segments`. |
| Weeks to prepare, registration just opened | Worked out from the dates. |
| Continent and region pages | Worked out from `location`. |
| Payment methods | They belong to the platform that sells the entry. |
| Results of past editions | `links` with `rel` `results` points to them. |
| Prizes | Seen once, as free text. `description` holds it for now. |
