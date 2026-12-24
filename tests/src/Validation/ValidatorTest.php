<?php

namespace Sportic\OmniEvent\Tests\Validation;

use Sportic\OmniEvent\Tests\AbstractTest;
use Sportic\OmniEvent\Validation\Validator;

class ValidatorTest extends AbstractTest
{
    /**
     * @dataProvider dataExamples
     */
    public function test_examples_are_valid(string $file, string $type)
    {
        self::assertSame([], (new Validator())->validate($this->example($file), $type));
    }

    public static function dataExamples(): array
    {
        return [
            ['feed', Validator::FEED],
            ['feed-index', Validator::FEED],
            ['event-trail-ultra', Validator::EVENT],
            ['event-triathlon', Validator::EVENT],
            ['order', Validator::ORDER],
        ];
    }

    /**
     * @dataProvider dataInvalidFeeds
     */
    public function test_invalid_feed(callable $change, string $message)
    {
        $feed = json_decode($this->example('feed'));
        $change($feed);

        $errors = (new Validator())->validate(json_encode($feed));

        self::assertNotEmpty($errors);
        self::assertStringContainsString($message, implode("\n", $errors));
    }

    public static function dataInvalidFeeds(): array
    {
        return [
            'other major version' => [fn($f) => $f->schemaVersion = '3.0', 'schemaVersion'],
            'no last update' => [function ($f) { unset($f->dateModified); }, 'dateModified'],
            'event without last update' => [function ($f) { unset($f->events[0]->dateModified); }, 'dateModified'],
            'time without offset' => [fn($f) => $f->dateModified = '2027-01-12T09:30:00', 'dateModified'],
            'neither events nor feeds' => [function ($f) { unset($f->events); }, 'events'],
            'status as address' => [
                fn($f) => $f->events[0]->eventStatus = 'https://schema.org/EventScheduled',
                'eventStatus',
            ],
            'price as number' => [
                fn($f) => $f->events[0]->registrationOptions[0]->offers[0]->price->value = 35,
                'price',
            ],
            'unknown distance unit' => [fn($f) => $f->events[0]->races[0]->distance->unitCode = 'km', 'unitCode'],
            'personal data' => [fn($f) => $f->events[0]->participants = [], 'participants'],
            'choice without options' => [fn($f) => $f->events[0]->questions[0]->type = 'singleChoice', 'options'],
            'event newer than feed' => [
                fn($f) => $f->events[0]->dateModified = '2027-01-13T00:00:00Z',
                'modified after the feed',
            ],
            'ends before start' => [fn($f) => $f->events[0]->endDate = '2027-05-01', 'ends before it starts'],
            'unknown race' => [
                fn($f) => $f->events[0]->registrationOptions[0]->race->ref = 'https://citymarathon.example/nope',
                'unknown race',
            ],
            'service of an unknown race' => [
                fn($f) => $f->events[0]->services[1]->appliesTo[0]->ref = 'https://citymarathon.example/nope',
                'An entry of services applies to an unknown entity',
            ],
            'refund above the full price' => [
                fn($f) => $f->events[0]->policies[0]->refundPercentage = 150,
                'refundPercentage',
            ],
            'unknown course profile' => [fn($f) => $f->events[0]->races[0]->course->profile = 'easy', 'profile'],
            'repeated id' => [fn($f) => $f->events[0]->races[1]->id = $f->events[0]->races[0]->id, 'Id used twice'],
        ];
    }

    public function test_open_values_are_allowed()
    {
        $feed = json_decode($this->example('feed'));
        $feed->events[0]->sportType = 'snowshoeing';
        $feed->events[0]->services[0]->type = 'sauna';

        self::assertSame([], (new Validator())->validate(json_encode($feed)));
    }

    public function test_version_2_0_file_is_valid()
    {
        $feed = file_get_contents(TEST_FIXTURE_PATH . '/samples/v2/feed-2.0.json');

        self::assertSame([], (new Validator())->validate($feed));
    }

    public function test_unknown_properties_are_allowed()
    {
        $feed = json_decode($this->example('feed'));
        $feed->schemaVersion = '2.7';
        $feed->events[0]->addedInALaterVersion = true;

        self::assertSame([], (new Validator())->validate(json_encode($feed)));
    }

    public function test_order_with_unknown_participant()
    {
        $order = json_decode($this->example('order'));
        $order->registrations[0]->participant->ref = 'urn:example:nobody';

        $errors = (new Validator())->validate(json_encode($order), Validator::ORDER);

        self::assertStringContainsString('unknown participant', implode("\n", $errors));
    }

    public function test_invalid_json()
    {
        self::assertStringContainsString('Invalid JSON', (new Validator())->validate('{')[0]);
    }

    private function example(string $name): string
    {
        return file_get_contents(PROJECT_BASE_PATH . '/examples/v2/' . $name . '.json');
    }
}
