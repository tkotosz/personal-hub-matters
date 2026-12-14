<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\ListMatters\Data\ListQuery;
use App\Application\ListMatters\ListMatters;
use App\Application\Views\MatterList;
use App\Application\Views\MatterPage;
use App\Presentation\Http\GraphQL\AdminGraphQLEndpoint;
use App\Tests\TestContainer;
use LogicException;
use PHPUnit\Framework\TestCase;
use Tkotosz\Container\Container;
use Turnout\Kernel;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/**
 * The lists' paging: the `endCursor` a page answers, given back as `after`, gives the next page
 * (through the booted kernel, on the in-memory matters), and a cursor that is not ours starts
 * again from the first page (the use case replaced by a stand-in).
 */
final class PagingTest extends TestCase
{
    public function testTheEndCursorAsksForTheNextPage(): void
    {
        $kernel = TestContainer::kernel();
        foreach (['Paint the fence', 'Sort the books', 'Fix the bike'] as $title) {
            $kernel->handle(Requests::json('/graphql/admin', [
                'query' => 'mutation($t: String!) { createMatter(input: {title: $t, time: {kind: NONE}}) '
                    . '{ matter { id } } }',
                'variables' => ['t' => $title],
            ]));
        }
        $page = '{ shelf(first: 2, after: $after) { nodes { title } pageInfo { hasNextPage endCursor } } }';
        $query = 'query($after: String) ' . $page;

        $first = self::shelf($kernel, $query, null);
        $second = self::shelf($kernel, $query, $first['endCursor']);

        self::assertCount(2, $first['titles']);
        self::assertTrue($first['hasNextPage']);
        self::assertCount(1, $second['titles']);
        self::assertFalse($second['hasNextPage']);
        self::assertSame(
            ['Fix the bike', 'Paint the fence', 'Sort the books'],
            self::sorted([...$first['titles'], ...$second['titles']]),
        );
    }

    public function testACursorThatIsNotOursStartsAtTheFirstPage(): void
    {
        $list = StandIn::giving(new MatterPage([], false, 0));

        self::send('{ shelf(first: 2, after: "not a cursor") { totalCount } }', $list);

        self::assertEquals(new ListQuery(MatterList::Shelf, 2, 0), $list->received());
    }

    /** @return array{titles: list<string>, hasNextPage: bool, endCursor: ?string} the shelf page answered */
    private static function shelf(Kernel $kernel, string $query, ?string $after): array
    {
        $json = Responses::json($kernel->handle(Requests::json('/graphql/admin', [
            'query' => $query,
            'variables' => ['after' => $after],
        ])));
        $data = is_array($json) && is_array($json['data'] ?? null) ? $json['data'] : [];
        $shelf = is_array($data['shelf'] ?? null) ? $data['shelf'] : [];
        $info = is_array($shelf['pageInfo'] ?? null) ? $shelf['pageInfo'] : [];
        $titles = [];
        foreach (is_array($shelf['nodes'] ?? null) ? $shelf['nodes'] : [] as $node) {
            $titles[] = is_array($node) && is_string($node['title'] ?? null) ? $node['title'] : '';
        }

        return [
            'titles' => $titles,
            'hasNextPage' => ($info['hasNextPage'] ?? null) === true,
            'endCursor' => is_string($info['endCursor'] ?? null) ? $info['endCursor'] : null,
        ];
    }

    /**
     * @param list<string> $titles
     * @return list<string>
     */
    private static function sorted(array $titles): array
    {
        sort($titles);

        return $titles;
    }

    /** @param array<string, mixed> $variables */
    private static function send(string $query, StandIn $list, array $variables = []): mixed
    {
        $container = TestContainer::create([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)
                ->with([ListMatters::class => $list]),
        ]);
        $endpoint = $container->get(Pipelines::class)->resolve(AdminGraphQLEndpoint::class);
        $answer = $endpoint(Requests::json('/graphql/admin', ['query' => $query, 'variables' => $variables]));
        if ($answer instanceof NotAccepted) {
            throw new LogicException('The endpoint did not take the request');
        }

        return Responses::json($answer);
    }
}
