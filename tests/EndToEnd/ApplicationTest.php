<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Kernel;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/**
 * End to end, a few on purpose: the service booted as `public/index.php` boots it, its middleware
 * included, on the test container's stores (the in-memory matters, the clock at 2026-12-14 09:00
 * in Budapest): the contract's endpoints, and matters made and read through GraphQL as the admin
 * app and Claude's tools do. The rules are the features'.
 */
final class ApplicationTest extends TestCase
{
    public function testTheContractsEndpointsAnswer(): void
    {
        $kernel = TestContainer::kernel();

        $health = $kernel->handle(Requests::get('/health'));
        $metrics = $kernel->handle(Requests::get('/metrics'));
        $tools = $kernel->handle(Requests::get('/mcp-tools/admin.graphql'));

        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'ok']], Responses::json($health));
        self::assertStringContainsString("matters_outbox_pending 0\n", (string) $metrics->getBody());
        self::assertStringContainsString("matters_open 0\n", (string) $metrics->getBody());
        self::assertSame('application/graphql; charset=utf-8', $tools->getHeaderLine('content-type'));
        self::assertStringContainsString('@mcpTool(name: "matters_find"', (string) $tools->getBody());
        self::assertNotSame('', $health->getHeaderLine('x-correlation-id'), 'the middleware ran');
    }

    public function testAMatterWithItsTimelineAndLinks(): void
    {
        $kernel = TestContainer::kernel();
        $bank = self::create($kernel, 'Book the bank appointment', '{ kind: DEADLINE, date: "2026-12-21" }');
        $certificate = self::create($kernel, 'Get the income certificate', '{ kind: DEADLINE, date: "2026-12-14" }');
        self::query(
            $kernel,
            'mutation($from: ID!, $to: ID!) { linkMatters(input: { fromId: $from, kind: BLOCKS, toId: $to }) '
            . '{ userErrors { code } } }',
            ['from' => $certificate, 'to' => $bank],
        );
        self::query(
            $kernel,
            'mutation($id: ID!) { addMatterLink(input: { matterId: $id, '
            . 'url: "https://bank.example/appointments", title: "Appointments" }) { userErrors { code } } }',
            ['id' => $bank],
        );

        $answer = self::query(
            $kernel,
            'query($id: ID!) { matter(id: $id) { title status time { kind date } nextReminderAt itemCount '
            . 'items { kind url title } links { kind matter { title status } } waitsFor { title } '
            . 'remindersAreDefault } }',
            ['id' => $bank],
        );

        self::assertSame(['data' => ['matter' => [
            'title' => 'Book the bank appointment',
            'status' => 'OPEN',
            'time' => ['kind' => 'DEADLINE', 'date' => '2026-12-21'],
            'nextReminderAt' => '2026-12-18T08:00:00.000Z',
            'itemCount' => 1,
            'items' => [['kind' => 'LINK', 'url' => 'https://bank.example/appointments', 'title' => 'Appointments']],
            'links' => [[
                'kind' => 'BLOCKED_BY',
                'matter' => ['title' => 'Get the income certificate', 'status' => 'OPEN'],
            ]],
            'waitsFor' => [['title' => 'Get the income certificate']],
            'remindersAreDefault' => true,
        ]]], Responses::json($answer));
    }

    public function testTheAgendaWithABirthdaysYears(): void
    {
        $kernel = TestContainer::kernel();
        self::create(
            $kernel,
            "Anna's birthday",
            '{ kind: AT, date: "2026-12-17", recurrence: { frequency: YEARLY }, firstYear: 1991, countStyle: AGE }',
        );

        $answer = self::query(
            $kernel,
            '{ agenda(from: "2026-12-14", to: "2026-12-20") '
            . '{ date years matter { title time { recurrence { text } countStyle } } } }',
        );

        self::assertSame(['data' => ['agenda' => [[
            'date' => '2026-12-17',
            'years' => 35,
            'matter' => [
                'title' => "Anna's birthday",
                'time' => ['recurrence' => ['text' => 'every year'], 'countStyle' => 'AGE'],
            ],
        ]]]], Responses::json($answer));
    }

    public function testTagsAreGivenFoundAndCounted(): void
    {
        $kernel = TestContainer::kernel();
        $mortgage = self::create($kernel, 'Take the mortgage', '{ kind: NONE }');
        self::query(
            $kernel,
            'mutation($id: ID!) { updateMatter(id: $id, input: { tags: ["Contract", "Mortgage"] }) '
            . '{ userErrors { code } } }',
            ['id' => $mortgage],
        );
        $insurance = self::query(
            $kernel,
            'mutation { createMatter(input: { title: "Home insurance", time: { kind: NONE }, tags: ["contract"] }) '
            . '{ matter { tags } userErrors { code } } }',
        );

        $answer = self::query(
            $kernel,
            '{ findMatters(tag: "CONTRACT") { nodes { title tags } totalCount } matterTags { name count } }',
        );

        self::assertSame(
            ['data' => ['createMatter' => ['matter' => ['tags' => ['Contract']], 'userErrors' => []]]],
            Responses::json($insurance),
        );
        self::assertSame(['data' => [
            'findMatters' => [
                // the test clock stands still: both touched at once, kept in the order they were made
                'nodes' => [
                    ['title' => 'Take the mortgage', 'tags' => ['Contract', 'Mortgage']],
                    ['title' => 'Home insurance', 'tags' => ['Contract']],
                ],
                'totalCount' => 2,
            ],
            'matterTags' => [['name' => 'Contract', 'count' => 2], ['name' => 'Mortgage', 'count' => 1]],
        ]], Responses::json($answer));
    }

    public function testARefusedInputIsAUserError(): void
    {
        $answer = self::query(
            TestContainer::kernel(),
            'mutation { createMatter(input: { title: "Renew the ID card", time: { kind: DEADLINE } }) '
            . '{ matter { id } userErrors { path code message } } }',
        );

        self::assertSame(['data' => ['createMatter' => [
            'matter' => null,
            'userErrors' => [[
                'path' => ['input', 'time', 'date'],
                'code' => 'INVALID_TIME',
                'message' => 'A day is needed (YYYY-MM-DD).',
            ]],
        ]]], Responses::json($answer));
    }

    public function testTheSubgraphGivesItsSchemaToTheGateway(): void
    {
        $json = Responses::json(self::query(TestContainer::kernel(), '{ _service { sdl } }'));

        self::assertIsArray($json);
        self::assertIsArray($json['data'] ?? null);
        self::assertIsArray($json['data']['_service'] ?? null);
        self::assertIsString($json['data']['_service']['sdl'] ?? null);
        self::assertStringContainsString('type Matter @key(fields: "id")', $json['data']['_service']['sdl']);
    }

    private static function create(Kernel $kernel, string $title, string $time): string
    {
        $json = Responses::json(self::query(
            $kernel,
            'mutation($title: String!) { createMatter(input: { title: $title, time: ' . $time . ' }) '
            . '{ matter { id } userErrors { message } } }',
            ['title' => $title],
        ));
        $id = is_array($json) && is_array($json['data'] ?? null) && is_array($json['data']['createMatter'] ?? null)
            && is_array($json['data']['createMatter']['matter'] ?? null)
            ? ($json['data']['createMatter']['matter']['id'] ?? null)
            : null;
        self::assertIsString($id, var_export($json, true));

        return $id;
    }

    /** @param array<string, mixed> $variables */
    private static function query(Kernel $kernel, string $query, array $variables = []): ResponseInterface
    {
        return $kernel->handle(Requests::json('/graphql/admin', ['query' => $query, 'variables' => $variables]));
    }
}
