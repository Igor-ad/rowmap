<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Pagination;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Enums\SortDirection;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Pages, search and batch update go by the key of the model (the text column `code`) */
final class CustomKeyTest extends TestCase
{
    private PDO $pdo;
    private CountryRepository $countries;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec('CREATE TABLE countries (code TEXT PRIMARY KEY, name TEXT)');
        $this->pdo->exec(
            "INSERT INTO countries VALUES ('DE', 'Germany'), ('FR', 'France'), ('PL', 'Poland'), ('UA', 'Ukraine')",
        );

        $this->countries = new CountryRepository(new Connection($this->pdo));
    }

    public static function pages(): array
    {
        return [
            // perPage, afterId, beforeId, codes, hasPrevious, hasNext
            'first page' => [2, null, null, ['DE', 'FR'], false, true],
            'after a code' => [2, 'FR', null, ['PL', 'UA'], true, false],
            'after a code that does not exist' => [5, 'GB', null, ['PL', 'UA'], true, false],
            'after the last code' => [2, 'ZZ', null, [], true, false],
            'after the last row itself' => [2, 'UA', null, [], true, false],
            'before a code' => [2, null, 'UA', ['FR', 'PL'], true, true],
            'before a code that does not exist' => [5, null, 'GB', ['DE', 'FR'], false, true],
            'before the first code' => [2, null, 'AA', [], false, true],
            'before the first row itself' => [2, null, 'DE', [], false, true],
        ];
    }

    #[DataProvider('pages')]
    public function testPagesGoByTheKey(
        int $perPage,
        ?string $afterId,
        ?string $beforeId,
        array $codes,
        bool $hasPrevious,
        bool $hasNext,
    ): void {
        $page = $this->countries->getPage($perPage, $afterId, $beforeId);

        $this->assertSame($codes, $page->items->pluck('code'));
        $this->assertSame($codes === [] ? null : $codes[0], $page->meta->firstId);
        $this->assertSame($codes === [] ? null : $codes[array_key_last($codes)], $page->meta->lastId);
        $this->assertSame($hasPrevious, $page->meta->hasPrevious);
        $this->assertSame($hasNext, $page->meta->hasNext);
    }

    public function testBoundsAreTheSmallestAndTheGreatestKey(): void
    {
        $meta = $this->countries->getPage(2, withBounds: true)->meta;

        $this->assertSame('DE', $meta->minId);
        $this->assertSame('UA', $meta->maxId);
    }

    public function testPlainPaginationGoesByTheKeyToo(): void
    {
        $this->assertSame(['PL', 'UA'], $this->countries->getPage(5, 'FR')->items->pluck('code'));
        $page = $this->countries->getPage(2, 'UA', direction: SortDirection::Desc);

        $this->assertSame(['PL', 'FR'], $page->items->pluck('code'));
    }

    public function testModelsAreFoundByTheKeyByDefault(): void
    {
        $this->assertSame('Poland', $this->countries->getModel('PL')->name);
        $this->assertSame(['Germany', 'Ukraine'], $this->countries->getModelsByIDs(['DE', 'UA'])->pluck('name'));
        $this->assertSame('Poland', $this->countries->getModel('Poland', 'name')->name);
    }

    public function testCreateFindsTheNewRowByTheKey(): void
    {
        $country = new class extends Country {
            protected array $fillable = ['code', 'name'];
        };
        $country->code = 'IT';
        $country->name = 'Italy';

        $this->assertSame('Italy', $this->countries->create($country)->name);
    }

    public function testBatchUpdateUsesTheKeyByDefault(): void
    {
        $france = $this->countries->getModel('FR');
        $france->name = 'République française';

        $this->assertSame(1, $this->countries->updateBatch([$france]));
        $this->assertSame('République française', $this->countries->getModel('FR')->name);
    }
}
