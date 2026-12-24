# Omnievent content schemas

This repo contains schemas and examples of the content used by endurance events platforms.
It tries to create a common standard for publishing and importing data between platforms.

We use [JSON Schema](http://json-schema.org/) to define the schemas.

### Where to start

* [The v2 format](docs/v2.md): events, races, distances, entry options, fees and registration orders
* [Publishing and reading a file](docs/publishing.md): how a site announces its file and how a consumer knows when to refresh
* [Examples](examples/v2)

### Validate a file

```bash
composer require sportic/omnievent-schemas
vendor/bin/omnievent-validate omnievent.json
```

From PHP, `(new Sportic\OmniEvent\Validation\Validator())->validate($json)` returns the list of errors, empty when the file is valid. Neither needs network access.

### Inspiration
* https://schema.org/Event
* https://github.com/alphagov/govuk-content-schemas

### Tools used
* https://github.com/api-platform/schema-generator
* https://github.com/opis/json-schema
* https://github.com/swaggest/php-code-builder
* https://github.com/swaggest/php-json-schema
* https://github.com/swaggest/php-code-builder