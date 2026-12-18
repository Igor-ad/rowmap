<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Pagination;

use Autodoctor\Rowmap\Repository\Repository;

class CountryRepository extends Repository
{
    protected string $modelClass = Country::class;
}
