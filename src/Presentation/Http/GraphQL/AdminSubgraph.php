<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\AddItem\AddItem;
use App\Application\AddItem\Data\AddedItem;
use App\Application\AddItem\Data\NewItem;
use App\Application\CloseMatter\CloseMatter;
use App\Application\CloseMatter\Data\Closing;
use App\Application\CreateMatter\CreateMatter;
use App\Application\CreateMatter\Data\NewMatter;
use App\Application\DeleteMatter\Data\Deletion;
use App\Application\DeleteMatter\DeleteMatter;
use App\Application\LinkMatters\Data\LinkRequest;
use App\Application\LinkMatters\LinkMatters;
use App\Application\ListMatters\Data\ListQuery;
use App\Application\ListMatters\ListMatters;
use App\Application\ListTags\Data\TagsQuery;
use App\Application\ListTags\ListTags;
use App\Application\RemoveItem\Data\ItemRemoval;
use App\Application\RemoveItem\Data\RemovedItem;
use App\Application\RemoveItem\RemoveItem;
use App\Application\ReopenMatter\Data\Reopening;
use App\Application\ReopenMatter\ReopenMatter;
use App\Application\RestoreMatter\Data\Restoration;
use App\Application\RestoreMatter\RestoreMatter;
use App\Application\Shared\TimeInput;
use App\Application\ShowAgenda\Data\AgendaQuery;
use App\Application\ShowAgenda\ShowAgenda;
use App\Application\ShowMatter\Data\MatterQuery;
use App\Application\ShowMatter\ShowMatter;
use App\Application\ShowRadar\Data\RadarQuery;
use App\Application\ShowRadar\ShowRadar;
use App\Application\SnoozeMatter\Data\Snooze;
use App\Application\SnoozeMatter\SnoozeMatter;
use App\Application\UnlinkMatters\UnlinkMatters;
use App\Application\UpdateMatter\Data\MatterChange;
use App\Application\UpdateMatter\UpdateMatter;
use App\Application\Views\MatterList;
use App\Application\Views\MatterView;
use App\Application\Views\OccurrenceView;
use App\Application\Views\TagCount;
use App\Domain\InvalidInput;
use App\Domain\Matter;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use GraphQL\Error\UserError;
use RuntimeException;
use Tkotosz\GraphQLFederation\Subgraph;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

use function Safe\file_get_contents;

/**
 * The admin GraphQL subgraph (`schema/admin.graphql`, a Federation v2 subgraph): each field that
 * needs one resolved by running a use case. Expected problems come back as `userErrors`; a store
 * that is down (a `BrokenPipe`) is a GraphQL error, as the conventions say.
 */
final class AdminSubgraph
{
    private ?Subgraph $subgraph = null;

    public function __construct(private readonly Pipelines $pipelines, private readonly Shapes $shapes)
    {
    }

    public function subgraph(): Subgraph
    {
        return $this->subgraph ??= new Subgraph(
            sdl: file_get_contents(dirname(__DIR__, 4) . '/schema/admin.graphql'),
            resolvers: [
                'Query.matter' => fn (mixed $r, array $a): ?array => $this->matter(Arguments::string($a, 'id') ?? ''),
                'Query.agenda' => fn (mixed $r, array $a): array => $this->agenda($a),
                'Query.radar' => fn (): array => $this->radar(),
                'Query.shelf' => fn (mixed $r, array $a): array => $this->page(MatterList::Shelf, $a),
                'Query.recentMatters' => fn (mixed $r, array $a): array
                    => $this->page(MatterList::Recent, $a, 10)['nodes'],
                'Query.findMatters' => fn (mixed $r, array $a): array => $this->page(MatterList::Found, $a),
                'Query.closedMatters' => fn (mixed $r, array $a): array => $this->page(MatterList::Closed, $a),
                'Query.deletedMatters' => fn (mixed $r, array $a): array => $this->page(MatterList::Deleted, $a),
                'Query.matterTags' => fn (): array => $this->tags(),
                'Mutation.createMatter' => fn (mixed $r, array $a): array => $this->createMatter($a),
                'Mutation.updateMatter' => fn (mixed $r, array $a): array => $this->updateMatter($a),
                'Mutation.addMatterNote' => fn (mixed $r, array $a): array => $this->addItem('NOTE', $a),
                'Mutation.addMatterLink' => fn (mixed $r, array $a): array => $this->addItem('LINK', $a),
                'Mutation.addMatterFile' => fn (mixed $r, array $a): array => $this->addItem('FILE', $a),
                'Mutation.removeMatterItem' => fn (mixed $r, array $a): array => $this->removeItem($a),
                'Mutation.closeMatter' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    CloseMatter::class,
                    new Closing(Arguments::string($a, 'id') ?? '', Arguments::string($a, 'outcome')),
                )),
                'Mutation.reopenMatter' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    ReopenMatter::class,
                    new Reopening(Arguments::string($a, 'id') ?? ''),
                )),
                'Mutation.linkMatters' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    LinkMatters::class,
                    self::linkRequest($a),
                )),
                'Mutation.unlinkMatters' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    UnlinkMatters::class,
                    self::linkRequest($a),
                )),
                'Mutation.snoozeMatter' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    SnoozeMatter::class,
                    new Snooze(Arguments::string($a, 'id') ?? '', Arguments::string($a, 'until')),
                )),
                'Mutation.deleteMatter' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    DeleteMatter::class,
                    new Deletion(Arguments::string($a, 'id') ?? ''),
                )),
                'Mutation.restoreMatter' => fn (mixed $r, array $a): array => $this->payload($this->pipelines->run(
                    RestoreMatter::class,
                    new Restoration(Arguments::string($a, 'id') ?? ''),
                )),
            ],
            references: [
                'Matter' => fn (array $representation): ?array => $this->matter(
                    is_string($representation['id'] ?? null) ? $representation['id'] : '',
                ),
            ],
        );
    }

    /** @return array<string, mixed>|null */
    private function matter(string $id): ?array
    {
        $view = $this->pipelines->run(ShowMatter::class, new MatterQuery($id));

        return match (true) {
            $view instanceof MatterView => $this->shapes->view($view),
            $view instanceof NotFound => null,
            $view instanceof BrokenPipe => throw new RuntimeException(
                'The matter could not be read',
                0,
                $view->exception,
            ),
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return list<array<string, mixed>>
     */
    private function agenda(array $args): array
    {
        $agenda = $this->pipelines->run(ShowAgenda::class, new AgendaQuery(
            Arguments::string($args, 'from') ?? '',
            Arguments::string($args, 'to') ?? '',
            ($args['withPast'] ?? false) === true,
        ));

        return match (true) {
            $agenda instanceof InvalidInput => throw new UserError($agenda->message),
            $agenda instanceof BrokenPipe => throw new RuntimeException(
                'The agenda could not be read',
                0,
                $agenda->exception,
            ),
            default => array_map(fn (OccurrenceView $o): array => $this->shapes->occurrence($o), $agenda->entries),
        };
    }

    /** @return list<array{name: string, count: int}> */
    private function tags(): array
    {
        $tags = $this->pipelines->run(ListTags::class, new TagsQuery());
        if ($tags instanceof BrokenPipe) {
            throw new RuntimeException('The tags could not be read', 0, $tags->exception);
        }

        return array_map(static fn (TagCount $t): array => ['name' => $t->name, 'count' => $t->count], $tags->tags);
    }

    /** @return list<array<string, mixed>> */
    private function radar(): array
    {
        $radar = $this->pipelines->run(ShowRadar::class, new RadarQuery());
        if ($radar instanceof BrokenPipe) {
            throw new RuntimeException('The radar could not be read', 0, $radar->exception);
        }

        return array_map($this->shapes->view(...), $radar->matters);
    }

    /**
     * @param array<string, mixed> $args
     * @return array{nodes: list<array<string, mixed>>, pageInfo: array<string, mixed>, totalCount: int}
     */
    private function page(MatterList $list, array $args, int $default = 20): array
    {
        [$first, $offset] = Arguments::paging($args, $default);
        $page = $this->pipelines->run(
            ListMatters::class,
            new ListQuery($list, $first, $offset, Arguments::string($args, 'query'), Arguments::string($args, 'tag')),
        );
        if ($page instanceof BrokenPipe) {
            throw new RuntimeException('The matters could not be read', 0, $page->exception);
        }
        /** @var array{nodes: list<array<string, mixed>>, pageInfo: array<string, mixed>, totalCount: int} */
        return $this->shapes->page($page, $offset);
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function createMatter(array $args): array
    {
        $input = Arguments::input($args);
        $time = Arguments::input($input, 'time');

        return $this->payload($this->pipelines->run(CreateMatter::class, new NewMatter(
            Arguments::string($input, 'title') ?? '',
            $time === [] ? TimeInput::none() : Arguments::time($time),
            Arguments::strings($input, 'tags') ?? [],
        )));
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function updateMatter(array $args): array
    {
        $input = Arguments::input($args);
        $time = Arguments::input($input, 'time');

        return $this->payload($this->pipelines->run(UpdateMatter::class, new MatterChange(
            Arguments::string($args, 'id') ?? '',
            Arguments::string($input, 'title'),
            $time === [] ? null : Arguments::time($time),
            Arguments::reminders($input),
            ($input['defaultReminders'] ?? false) === true,
            Arguments::strings($input, 'tags'),
        )));
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function addItem(string $kind, array $args): array
    {
        $input = Arguments::input($args);
        $added = $this->pipelines->run(AddItem::class, new NewItem(
            Arguments::string($input, 'matterId') ?? '',
            $kind,
            Arguments::string($input, 'occurrence'),
            Arguments::string($input, 'text'),
            Arguments::string($input, 'url'),
            Arguments::string($input, 'title'),
            Arguments::string($input, 'fileId'),
            Arguments::string($input, 'path'),
            Arguments::string($input, 'name'),
            Arguments::string($input, 'mediaType'),
            Arguments::int($input, 'size'),
        ));

        return match (true) {
            $added instanceof AddedItem => [
                'item' => Shapes::item($added->item),
                'matter' => $this->shapes->matter($added->matter),
                'userErrors' => [],
            ],
            $added instanceof BrokenPipe => throw new RuntimeException(
                'The item could not be saved',
                0,
                $added->exception,
            ),
            default => ['item' => null, 'matter' => null, 'userErrors' => Shapes::userErrors($added)],
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function removeItem(array $args): array
    {
        $removed = $this->pipelines->run(RemoveItem::class, new ItemRemoval(Arguments::string($args, 'id') ?? ''));

        return match (true) {
            $removed instanceof RemovedItem => [
                'removedItemId' => $removed->itemId,
                'matter' => $this->shapes->matter($removed->matter),
                'userErrors' => [],
            ],
            $removed instanceof BrokenPipe => throw new RuntimeException(
                'The item could not be removed',
                0,
                $removed->exception,
            ),
            default => ['removedItemId' => null, 'matter' => null, 'userErrors' => Shapes::userErrors($removed)],
        };
    }

    /** @return array<string, mixed> a MatterPayload: the matter's page, or the user errors */
    private function payload(Matter|NotFound|NotAllowed|InvalidInput|BrokenPipe $result): array
    {
        if ($result instanceof BrokenPipe) {
            throw new RuntimeException('The matter could not be saved', 0, $result->exception);
        }
        if (!$result instanceof Matter) {
            return ['matter' => null, 'userErrors' => Shapes::userErrors($result)];
        }

        return ['matter' => $this->matter($result->id) ?? $this->shapes->matter($result), 'userErrors' => []];
    }

    /** @param array<string, mixed> $args */
    private static function linkRequest(array $args): LinkRequest
    {
        $input = Arguments::input($args);

        return new LinkRequest(
            Arguments::string($input, 'fromId') ?? '',
            Arguments::string($input, 'kind') ?? '',
            Arguments::string($input, 'toId') ?? '',
        );
    }
}
