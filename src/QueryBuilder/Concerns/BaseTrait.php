<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

trait BaseTrait
{
    use Aggregate;
    use Filter;
    use FilterBetween;
    use FilterGroup;
    use FilterIn;
    use FilterLike;
    use FilterHaving;
    use Insert;
    use Join;
    use Select;
    use Update;
    use Upsert;
}
