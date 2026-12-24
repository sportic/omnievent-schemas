# ADR 0012: Publishing and discovery of event files

- **Status:** Accepted with the v2 schemas
- **Context:** An event site needs to offer its full event data to calendars and registration platforms without an API or an agreement with each of them. Consumers need to find the data from any page and to know cheaply whether it changed.
- **Options:** (1) only JSON-LD inside pages; (2) a fixed address such as `/omnievent.json`; (3) a file at any address, announced by a `<link>` in the page head.
- **Recommendation:** Choose (3), with `/omnievent.json` as the suggested address. There is one file type, the feed, for a site with one event and for a site with hundreds. Large sites split it as a sitemap index does. `dateModified` in the file is what decides a refresh.
- **Trade-offs:** The link type `application/vnd.omnievent+json` is not registered with IANA yet. It is needed because WordPress already prints `<link rel="alternate" type="application/json">` for its REST API, so the plain JSON type would be ambiguous. JSON-LD stays useful for search engines, and does not replace the file because Schema.org has no terms for cutoffs, waves, team sizes or age rules.
- **Migration impact:** None for v1 documents.
