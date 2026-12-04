<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Free-text LIKE search across several columns, reusable by any resource.
 *
 * Without "??": every whitespace run becomes "%", plus "%" at both ends.
 * With "??": "%" only where "??" appears; the rest is matched literally.
 * User-typed "%" and "_" are always literal.
 */
class LikeSearch
{
    /** Wildcard token typed by the user. */
    private const WILDCARD = '??';

    /**
     * Escape char declared via ESCAPE, since SQLite and SQL Server have no
     * default one and a backslash is ambiguous in MySQL string literals.
     */
    private const ESCAPE = '!';

    /** @param  list<string>  $columns */
    public static function apply(Builder $query, string $search, array $columns): Builder
    {
        $pattern = self::pattern($search);

        if ($pattern === null) {
            return $query;
        }

        $grammar = $query->getQuery()->getGrammar();
        $escape = self::ESCAPE;

        return $query->where(function (Builder $q) use ($columns, $grammar, $pattern, $escape) {
            foreach ($columns as $column) {
                $q->orWhereRaw($grammar->wrap($column)." like ? escape '{$escape}'", [$pattern]);
            }
        });
    }

    public static function pattern(string $search): ?string
    {
        if (str_contains($search, self::WILDCARD)) {
            $parts = explode(self::WILDCARD, $search);
        } else {
            $parts = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            if ($parts === []) {
                return null;
            }

            array_unshift($parts, '');
            $parts[] = '';
        }

        return implode('%', array_map(self::escape(...), $parts));
    }

    /** "[" is special only on SQL Server; escaping it is harmless elsewhere. */
    private static function escape(string $value): string
    {
        return preg_replace('/[!%_\[]/', self::ESCAPE.'$0', $value);
    }
}
