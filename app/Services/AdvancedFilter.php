<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies a user-built "where" tree to a query, reusable by any resource.
 *
 * Tree: a group is {type: "group", conjunction, children: [...]}; a criterion is
 * {type: "criterion", conjunction, field, operator, value}. `conjunction`
 * ("and"|"or") joins a node to the PREVIOUS sibling (ignored on the first one).
 * "like"/"not_like" (Contém/Não contém) use the LikeSearch wildcard rules ("??").
 * Fields are whitelisted by the resource, never taken from the client as-is.
 */
class AdvancedFilter
{
    public const OPERATORS = [
        'eq', 'ne', 'gt', 'gte', 'lt', 'lte',
        'like', 'not_like', 'starts_with', 'ends_with',
        'in', 'not_in', 'between', 'not_between',
        'is_null', 'not_null',
    ];

    private const COMPARISON = ['eq' => '=', 'ne' => '<>', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='];

    private const MAX_DEPTH = 5;

    private const MAX_NODES = 50;

    private const MAX_LIST = 100;

    private const MAX_TEXT = 255;

    /**
     * @param  array<string, string>|null  $fields  allowed column => type ("date" gets day-wise comparison);
     *                                              null checks only the tree's shape.
     */
    public static function apply(Builder|EloquentBuilder $query, mixed $filter, ?array $fields): void
    {
        $nodes = 0;

        self::group($query instanceof EloquentBuilder ? $query->getQuery() : $query, $filter, $fields, 1, $nodes);
    }

    /** Rejects a malformed tree without needing a query (fields are not checked). */
    public static function validate(mixed $filter): void
    {
        self::apply(DB::query(), $filter, null);
    }

    /** @param  array<string, string>|null  $fields */
    private static function group(Builder $query, mixed $group, ?array $fields, int $depth, int &$nodes): void
    {
        if (! is_array($group) || ! is_array($group['children'] ?? null) || $depth > self::MAX_DEPTH) {
            self::fail();
        }

        foreach ($group['children'] as $node) {
            if (++$nodes > self::MAX_NODES || ! is_array($node)) {
                self::fail();
            }

            $boolean = ($node['conjunction'] ?? 'and') === 'or' ? 'or' : 'and';

            match ($node['type'] ?? null) {
                'group' => $query->where(
                    fn (Builder $nested) => self::group($nested, $node, $fields, $depth + 1, $nodes),
                    null, null, $boolean,
                ),
                'criterion' => self::criterion($query, $node, $fields, $boolean),
                default => self::fail(),
            };
        }
    }

    /** @param  array<string, string>|null  $fields */
    private static function criterion(Builder $query, array $node, ?array $fields, string $boolean): void
    {
        $column = $node['field'] ?? null;
        $operator = $node['operator'] ?? null;
        $value = $node['value'] ?? null;

        if (! is_string($column) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column)
            || ($fields !== null && ! array_key_exists($column, $fields))
            || ! in_array($operator, self::OPERATORS, true)) {
            self::fail();
        }

        $isDate = ($fields[$column] ?? null) === 'date';

        match (true) {
            isset(self::COMPARISON[$operator]) => self::compare($query, $column, self::COMPARISON[$operator], self::scalar($value), $boolean, $isDate),
            $operator === 'like', $operator === 'not_like' => self::like($query, $column, LikeSearch::pattern(self::text($value)) ?? self::fail(), $operator === 'not_like', $boolean),
            $operator === 'starts_with', $operator === 'ends_with' => self::like($query, $column, self::affix(self::text($value), $operator === 'starts_with'), false, $boolean),
            $operator === 'in', $operator === 'not_in' => $query->whereIn($column, self::list($value), $boolean, $operator === 'not_in'),
            $operator === 'between', $operator === 'not_between' => self::between($query, $column, self::list($value, 2), $boolean, $operator === 'not_between', $isDate),
            default => $query->whereNull($column, $boolean, $operator === 'not_null'),
        };
    }

    private static function compare(Builder $query, string $column, string $operator, mixed $value, string $boolean, bool $isDate): void
    {
        // Timestamps never equal a bare "YYYY-MM-DD", so compare by day.
        if ($isDate && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $query->whereDate($column, $operator, $value, $boolean);
        } else {
            $query->where($column, $operator, $value, $boolean);
        }
    }

    /** @param  list<mixed>  $bounds */
    private static function between(Builder $query, string $column, array $bounds, string $boolean, bool $not, bool $isDate): void
    {
        $range = function (Builder $q) use ($column, $bounds, $isDate) {
            self::compare($q, $column, '>=', $bounds[0], 'and', $isDate);
            self::compare($q, $column, '<=', $bounds[1], 'and', $isDate);
        };

        $not ? $query->whereNot($range, null, null, $boolean) : $query->where($range, null, null, $boolean);
    }

    /** Literal prefix/suffix pattern: the user's "%" and "_" are escaped. */
    private static function affix(string $text, bool $prefix): string
    {
        $escaped = LikeSearch::escape($text);

        return $prefix ? $escaped.'%' : '%'.$escaped;
    }

    private static function like(Builder $query, string $column, string $pattern, bool $not, string $boolean): void
    {
        $escape = LikeSearch::ESCAPE;

        $query->whereRaw(
            $query->getGrammar()->wrap($column).($not ? ' not' : '')." like ? escape '{$escape}'",
            [$pattern],
            $boolean,
        );
    }

    private static function scalar(mixed $value): string|int|float|bool
    {
        if (! is_scalar($value) || (is_string($value) && mb_strlen($value) > self::MAX_TEXT)) {
            self::fail();
        }

        return $value;
    }

    private static function text(mixed $value): string
    {
        return (string) self::scalar($value);
    }

    /** @return list<string|int|float|bool> */
    private static function list(mixed $value, ?int $size = null): array
    {
        if (! is_array($value) || ! array_is_list($value) || $value === []
            || count($value) > ($size ?? self::MAX_LIST) || ($size !== null && count($value) !== $size)) {
            self::fail();
        }

        return array_map(self::scalar(...), $value);
    }

    private static function fail(): never
    {
        throw ValidationException::withMessages(['filter' => 'Filtro avançado inválido.']);
    }
}
