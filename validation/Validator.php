<?php

namespace Sportic\OmniEvent\Validation;

use InvalidArgumentException;
use Swaggest\JsonSchema\Context;
use Swaggest\JsonSchema\Exception as SchemaException;
use Swaggest\JsonSchema\RemoteRef\Preloaded;
use Swaggest\JsonSchema\Schema;

/**
 * Validates OmniEvent v2 documents against the schemas in dist/v2, without network access.
 *
 * Besides the schemas it checks what JSON Schema cannot express: unique ids, references
 * that resolve, and dates that are in order.
 */
class Validator
{
    const FEED = 'feed';
    const EVENT = 'event';
    const ORDER = 'order';

    const ID_BASE = 'https://raw.githubusercontent.com/sportic/omnievent-schemas/main/dist/v2/';

    private const SCHEMAS = ['common', 'course', 'race', 'registration-option', 'event', 'feed', 'order'];

    /** @var Schema[] */
    private array $schemas = [];

    /**
     * @param string $json
     * @param string $type one of the class constants
     * @return string[] error messages, empty when the document is valid
     */
    public function validate(string $json, string $type = self::FEED): array
    {
        $document = json_decode($json);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['Invalid JSON: ' . json_last_error_msg()];
        }

        try {
            $this->schema($type)->in($document);
        } catch (SchemaException $exception) {
            // The library repeats the document in some messages, which for an order is personal data
            return [preg_replace('/, data: .* at #/', ' at #', $exception->getMessage())];
        }

        switch ($type) {
            case self::FEED:
                return $this->checkFeed($document);
            case self::EVENT:
                return $this->checkEvent($document);
            default:
                return $this->checkOrder($document);
        }
    }

    public static function schemaPath(string $name): string
    {
        return dirname(__DIR__) . '/dist/v2/' . $name . '/schema.json';
    }

    private function schema(string $type): Schema
    {
        if (!in_array($type, [self::FEED, self::EVENT, self::ORDER], true)) {
            throw new InvalidArgumentException('Unknown document type: ' . $type);
        }
        if (!isset($this->schemas[$type])) {
            $refs = new Preloaded();
            foreach (self::SCHEMAS as $name) {
                $refs->setSchemaFile(self::ID_BASE . $name . '/schema.json', self::schemaPath($name));
            }
            $root = (object)['$ref' => self::ID_BASE . $type . '/schema.json'];
            $this->schemas[$type] = Schema::import($root, new Context($refs));
        }
        return $this->schemas[$type];
    }

    private function checkFeed(object $feed): array
    {
        $errors = [];
        $seen = [];
        $modified = strtotime($feed->dateModified);
        foreach (array_merge($feed->events ?? [], $feed->feeds ?? []) as $entry) {
            if (strtotime($entry->dateModified) > $modified) {
                $errors[] = sprintf('%s was modified after the feed that lists it', $entry->id ?? $entry->url);
            }
        }
        foreach ($feed->events ?? [] as $event) {
            if (isset($seen[$event->id])) {
                $errors[] = 'Event listed twice: ' . $event->id;
            }
            $seen[$event->id] = true;
            $errors = array_merge($errors, $this->checkEvent($event));
        }
        return $errors;
    }

    private function checkEvent(object $event): array
    {
        $errors = [];
        if (isset($event->endDate) && $event->endDate < $event->startDate) {
            $errors[] = $event->id . ' ends before it starts';
        }

        $races = $this->ids($event->races ?? [], $errors);
        $options = $this->ids($event->registrationOptions ?? [], $errors);
        foreach ($event->registrationOptions ?? [] as $option) {
            if (!in_array($option->race->ref, $races, true)) {
                $errors[] = sprintf('%s refers to an unknown race: %s', $option->id, $option->race->ref);
            }
        }

        $targets = array_merge($races, $options);
        foreach (['products', 'questions', 'waivers'] as $list) {
            $this->ids($event->$list ?? [], $errors);
        }
        foreach (['products', 'questions', 'waivers', 'services', 'policies', 'schedule'] as $list) {
            foreach ($event->$list ?? [] as $item) {
                foreach ($item->appliesTo ?? [] as $target) {
                    if (!in_array($target->ref, $targets, true)) {
                        $errors[] = sprintf(
                            '%s applies to an unknown entity: %s',
                            $item->id ?? 'An entry of ' . $list,
                            $target->ref
                        );
                    }
                }
            }
        }
        return $errors;
    }

    private function checkOrder(object $order): array
    {
        $errors = [];
        $participants = $this->ids($order->participants, $errors);
        $registrations = $this->ids($order->registrations, $errors);
        foreach ($order->registrations as $registration) {
            if (!in_array($registration->participant->ref, $participants, true)) {
                $errors[] = sprintf(
                    '%s refers to an unknown participant: %s',
                    $registration->id,
                    $registration->participant->ref
                );
            }
        }
        foreach ($order->lineItems ?? [] as $item) {
            if (isset($item->registration) && !in_array($item->registration->ref, $registrations, true)) {
                $errors[] = 'Line item refers to an unknown registration: ' . $item->registration->ref;
            }
        }
        return $errors;
    }

    /**
     * @return string[] ids of the entities; adds an error for each repeated one
     */
    private function ids(array $entities, array &$errors): array
    {
        $ids = [];
        foreach ($entities as $entity) {
            if (in_array($entity->id, $ids, true)) {
                $errors[] = 'Id used twice: ' . $entity->id;
            }
            $ids[] = $entity->id;
        }
        return $ids;
    }
}
