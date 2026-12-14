<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model\Behavior;

use ipl\Orm\AliasedExpression;
use ipl\Orm\ColumnDefinition;
use ipl\Orm\Contract\QueryAwareBehavior;
use ipl\Orm\Contract\RewriteColumnBehavior;
use ipl\Orm\Query;
use ipl\Sql\Adapter\Pgsql;
use ipl\Stdlib\Filter\Condition;
use ipl\Stdlib\Filter\Rule;

/**
 * Select the given columns uncompressed
 *
 * MySQL stores them compressed with `COMPRESS()` if the given flag column is `y`.
 * PostgreSQL compresses columns itself, so they are selected as they are.
 */
class Compressed implements RewriteColumnBehavior, QueryAwareBehavior
{
    protected Query $query;

    /** @var array<string, AliasedExpression> Same instance per alias, as {@see Query::withoutColumns()} compares by identity */
    protected array $expressions = [];

    /**
     * @param string[] $columns
     * @param string $flag Column that is `y` if the columns are compressed
     */
    public function __construct(protected array $columns, protected string $flag)
    {
    }

    public function setQuery(Query $query): static
    {
        $this->query = $query;

        return $this;
    }

    public function rewriteColumn($column, ?string $relation = null): ?AliasedExpression
    {
        if (! in_array($column, $this->columns, true) || $this->query->getDb()->getAdapter() instanceof Pgsql) {
            return null;
        }

        $alias = $column;
        if ($relation !== null) {
            // Expressions aren't joined automatically, unlike columns
            $this->query->with($relation);

            $resolver = $this->query->getResolver();
            $alias = $resolver->qualifyColumnAlias(
                $alias,
                $resolver->getAlias($resolver->resolveRelation($relation)->getTarget()),
            );
        }

        return $this->expressions[$alias] ??= new AliasedExpression(
            $alias,
            'IF(%1$s = ?, UNCOMPRESS(%2$s), %2$s)',
            [$this->flag, $column],
            'y',
        );
    }

    public function isSelectableColumn(string $name): bool
    {
        return false;
    }

    public function rewriteColumnDefinition(ColumnDefinition $def, string $relation): void
    {
    }

    public function rewriteCondition(Condition $condition, $relation = null): ?Rule
    {
        return null;
    }
}
