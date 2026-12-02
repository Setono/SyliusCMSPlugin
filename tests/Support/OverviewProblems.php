<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Support;

use Symfony\Component\DomCrawler\Crawler;

/**
 * The problems an entry's overview page lists in its Problems section, as a functional test compares them
 */
final class OverviewProblems
{
    private function __construct()
    {
    }

    /**
     * Per problem, the fields asked for, in that order: its kind (data-problem), its severity, the key of its block, its
     * description, and the path of the link that fixes it, or null
     *
     * @param 'kind'|'severity'|'block'|'description'|'fix' ...$fields
     *
     * @return array<mixed>
     */
    public static function listedOn(Crawler $overview, string ...$fields): array
    {
        return array_values($overview->filter('[data-section="problems"] [data-problem]')->each(static function (Crawler $problem) use ($fields): array {
            $fix = $problem->filter('a[href]');

            return array_map(static fn (string $field): ?string => match ($field) {
                'kind' => $problem->attr('data-problem'),
                'severity' => $problem->attr('data-severity'),
                'block' => $problem->attr('data-block'),
                'description' => $problem->filter('.description')->text(),
                'fix' => 0 === $fix->count() ? null : $fix->attr('href'),
            }, $fields);
        }));
    }
}
