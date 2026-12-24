---
layout: page
title: Publish & Read
nav_order: 5
permalink: /publishing/
---

# Publishing and reading an event file

An event site publishes one JSON file with everything about its events, and every page points to it. Calendars and registration platforms read that file, and come back to check whether it changed.

"Must" marks what a file or a reader needs in order to work with others. "Should" marks advice.

## For event sites

### 1. Publish the file

The file is a [feed](v2.md#feed). The suggested address is `/omnievent.json` at the root of the site, but any public address works.

```json
{
  "schemaVersion": "2.0",
  "url": "https://citymarathon.example/omnievent.json",
  "dateModified": "2027-01-12T09:30:00+02:00",
  "events": [
    {
      "id": "https://citymarathon.example/2027",
      "dateModified": "2027-01-12T09:30:00+02:00",
      "name": "City Marathon 2027",
      "startDate": "2027-05-16",
      "eventStatus": "EventScheduled",
      "races": [
        {
          "id": "https://citymarathon.example/2027/half",
          "name": "Half marathon",
          "distance": { "value": 21.0975, "unitCode": "KMT" }
        }
      ]
    }
  ]
}
```

- It must be served over HTTP or HTTPS without a login, as UTF-8 JSON. HTTPS should be used.
- The `Content-Type` should be `application/vnd.omnievent+json` or `application/json`.
- The server should send `ETag` or `Last-Modified` and answer conditional requests with `304 Not Modified`.
- To let browser apps read it, the server should send `Access-Control-Allow-Origin: *`.
- It must not contain participants, orders, coupon codes or anything else that is not public.

### 2. Point to it from your pages

Put this in the `<head>` of the home page and of every event page:

```html
<link rel="alternate" type="application/vnd.omnievent+json"
      href="https://citymarathon.example/omnievent.json" title="Event data">
<meta name="omnievent:modified" content="2027-01-12T09:30:00+02:00">
```

The `link` is required, because it is how consumers find the file. The `meta` tag is optional and repeats the `dateModified` of the file, so a consumer that already has the page can skip the download.

### 3. Keep the last update honest

- An event's `dateModified` must change whenever any of its published values change, including availability and prices.
- The feed's `dateModified` must change whenever any entry changes, is added or is removed. It is never earlier than that of an entry.
- Neither should change when the file is only generated again with the same content.
- A price tier that starts or ends on its published `validFrom` or `validThrough` is not a change. Consumers work that out from the dates.

### 4. Never reuse or change an id

Each event, race and entry option has an `id`, which is an address on your site that stays the same for good. Renaming a race keeps its id. Next year's edition is a new event with a new id. The id does not have to open a page.

### 5. Cancelled, postponed and removed

Keep a cancelled event in the file with `"eventStatus": "EventCancelled"`, at least until its date has passed. For a new date use `EventRescheduled`, change `startDate` and put the old date in `previousStartDate`. An event that is missing from the file means only that you no longer publish it.

### Sites with many events

Split the events over several files and publish an index in the same format, with `feeds` in place of `events`. Pages point to the index, or an event page may point to the file that holds its event.

```json
{
  "schemaVersion": "2.0",
  "url": "https://calendar.example/omnievent.json",
  "dateModified": "2027-01-12T09:30:00Z",
  "feeds": [
    { "url": "https://calendar.example/omnievent-2027-1.json", "dateModified": "2027-01-12T09:30:00Z" },
    { "url": "https://calendar.example/omnievent-2027-2.json", "dateModified": "2026-12-02T08:00:00Z" }
  ]
}
```

A listed file must not list further files.

## For calendars and registration platforms

### Find the file

1. Load a page of the site and look for `<link rel="alternate" type="application/vnd.omnievent+json">`. Resolve `href` against the address of the page.
2. Without a link, you may try `/omnievent.json` at the root of the site.
3. Store the address of the file. Look at the page again only when the file stops working.

### Decide whether to refresh

1. Request the file with `If-None-Match` or `If-Modified-Since`. A `304` answer means nothing changed.
2. Otherwise compare the feed's `dateModified` with the one you stored. If they are equal, stop.
3. For an index, download only the listed files whose `dateModified` differs.
4. Update only the events whose `dateModified` differs, matched by `id`.

Compare the values as points in time, because the same moment can be written with different offsets. Treat any difference as a change, not just a later time, so that a site restored from a backup is still picked up.

The file is the authority. The `omnievent:modified` tag is a hint, since a cached page can hold an old value.

Once a day is a reasonable interval, and once an hour close to registration dates. Follow `Cache-Control` and `Retry-After` when the server sends them.

### Read it safely

- Accept any `schemaVersion` that starts with `2.` and ignore properties you do not know. Do not import another major version.
- One bad event should not stop you from importing the others.
- Do not treat a missing event as cancelled, and do not remove your data after one failed download.
- Anyone can write any `id` in a file. Let a file update an event only when the host of the `id` matches the host of the file, or when you have chosen to trust that file for it.
- All text is plain text from a third party. Escape it before you show it.
- Limit the download size and time, and do not follow addresses that lead into your own network.

## Check a file

```bash
vendor/bin/omnievent-validate omnievent.json
```

Besides the schema this checks that ids are unique, that every entry option points to a race in the same event, and that no event is newer than its feed.
