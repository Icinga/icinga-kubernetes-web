<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model\Behavior;

use ipl\Orm\Contract\PropertyBehavior;
use ipl\Orm\Contract\QueryAwareBehavior;
use ipl\Orm\Contract\RewriteFilterBehavior;
use ipl\Orm\Exception\ValueConversionException;
use ipl\Orm\Query;
use ipl\Sql\Adapter\Pgsql;
use ipl\Stdlib\Filter\Condition;
use ipl\Stdlib\Filter\Like;
use ipl\Stdlib\Filter\Unlike;

/**
 * Binary columns that hold arbitrary bytes, such as text in an unknown encoding
 *
 * PDO returns PostgreSQL bytea values as streams. This behavior reads them
 * into strings. PDO sends parameters as text, which PostgreSQL parses as bytea
 * input for bytea columns. This behavior therefore passes values in a bytea
 * input format that yields the bytes MySQL compares. Unlike {@see Uuid}, it
 * never interprets filter values as hex. Other databases get the values
 * unchanged.
 */
class BinaryString extends PropertyBehavior implements QueryAwareBehavior, RewriteFilterBehavior
{
    protected bool $isPostgres = false;

    /**
     * Read PostgreSQL bytea streams into strings
     *
     * The stream is rewound afterwards. Other values and all values for other
     * databases stay unchanged.
     *
     * @param mixed $value Value to transform
     * @param string $key Name of the property
     * @param mixed $_ Unused context
     *
     * @return mixed The content of the stream, or the given value if no
     *   transformation applies
     */
    public function fromDb($value, $key, $_)
    {
        if ($this->isPostgres && is_resource($value)) {
            $content = stream_get_contents($value);
            rewind($value);

            return $content;
        }

        return $value;
    }

    /**
     * Transform the given value into the bytea hex format for PostgreSQL
     *
     * Strings become bytea hex, also each string in a list for IN. Other
     * values and all values for other databases stay unchanged.
     * {@see rewriteCondition()} replaces the hex of LIKE patterns.
     *
     * @param mixed $value Value to transform
     * @param string $key Name of the property
     * @param mixed $_ Unused context
     *
     * @return mixed The value in bytea hex format, or the given value if no
     *   transformation applies
     *
     * @throws ValueConversionException If the value is a resource
     */
    public function toDb($value, $key, $_)
    {
        if (! $this->isPostgres || $value === null) {
            return $value;
        }

        if (is_resource($value)) {
            throw new ValueConversionException(sprintf('Unexpected resource for %s', $key));
        }

        if (is_array($value)) {
            return array_map(fn($v) => is_string($v) ? sprintf('\\x%s', bin2hex($v)) : $v, $value);
        }

        if (! is_string($value)) {
            return $value;
        }

        return sprintf('\\x%s', bin2hex($value));
    }

    /**
     * Pass LIKE patterns in the bytea escape format for PostgreSQL
     *
     * ipl\Sql\Compat\FilterProcessor renders {@see Like} and {@see Unlike} as
     * LIKE only if the value has `*`. It then replaces `*` with `%` and `%`
     * with `\%`, so the pattern must keep these characters. Every other
     * condition compares exactly and keeps the hex from {@see toDb()}.
     *
     * @param Condition $condition
     * @param ?string $relation
     *
     * @return null
     */
    public function rewriteCondition(Condition $condition, $relation = null): null
    {
        if (! $this->isPostgres || (! $condition instanceof Like && ! $condition instanceof Unlike)) {
            return null;
        }

        $column = $condition->metaData()->get('columnName');
        $value = $condition->metaData()->get('originalValue');
        if (! isset($this->properties[$column]) || ! is_string($value) || ! str_contains($value, '*')) {
            return null;
        }

        // Write \ and bytes outside printable ASCII as octal escapes, so the
        // pattern does not depend on the text encoding and NUL does not end it.
        // Prefix % with \, so that FilterProcessor turns it into \\%, which the
        // bytea escape format reads as the \% that MySQL gets.
        $pattern = preg_replace_callback(
            '/[^\x20-\x5B\x5D-\x7E]/',
            fn(array $match): string => sprintf('\\%03o', ord($match[0])),
            $value,
        );
        $condition->setValue(str_replace('%', '\\%', $pattern));

        return null;
    }

    public function setQuery(Query $query): static
    {
        $this->isPostgres = $query->getDb()->getAdapter() instanceof Pgsql;

        return $this;
    }
}
