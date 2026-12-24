<?php

namespace Sportic\OmniEvent\Tests\Structure;

use Sportic\OmniEvent\Structure\Course;
use Sportic\OmniEvent\Structure\Event;
use Sportic\OmniEvent\Structure\Race;
use Sportic\OmniEvent\Tests\AbstractTest;
use Swaggest\JsonSchema\Context;
use Swaggest\JsonSchema\RemoteRef\Preloaded;
use Swaggest\JsonSchema\Schema;

class PublishedSchemasTest extends AbstractTest
{
    /**
     * @dataProvider dataSchemas
     */
    public function test_v1_schemas_match_generator(string $class, string $name)
    {
        self::assertJsonStringEqualsJsonFile(
            PROJECT_BASE_PATH . '/dist/' . $name . '/schema.json',
            json_encode($class::schema())
        );
    }

    public static function dataSchemas(): array
    {
        return [[Event::class, 'event'], [Race::class, 'race'], [Course::class, 'course']];
    }

    /**
     * A v2 event stays readable for consumers of the v1 schema.
     *
     * @dataProvider dataEvents
     */
    public function test_events_are_valid_v1(string $file)
    {
        $refs = new Preloaded();
        $base = 'https://raw.githubusercontent.com/sportic/omnievent-schemas/main/dist/';
        $refs->setSchemaFile($base . 'race/schema.json', PROJECT_BASE_PATH . '/dist/race/schema.json');
        $schema = Schema::import(
            json_decode(file_get_contents(PROJECT_BASE_PATH . '/dist/event/schema.json')),
            new Context($refs)
        );

        $document = json_decode(file_get_contents(PROJECT_BASE_PATH . '/examples/' . $file));
        $event = $document->events[0] ?? $document;

        self::assertNotNull($schema->in($event));
    }

    public static function dataEvents(): array
    {
        return [['event/event.json'], ['v2/feed.json'], ['v2/event-trail-ultra.json'], ['v2/event-triathlon.json']];
    }
}
