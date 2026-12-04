<?php

namespace Tests\Unit;

use App\Services\LikeSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LikeSearchTest extends TestCase
{
    #[DataProvider('patterns')]
    public function test_pattern(string $search, ?string $expected): void
    {
        $this->assertSame($expected, LikeSearch::pattern($search));
    }

    public static function patterns(): array
    {
        return [
            'spaces become %' => ['Jhon Wick', '%Jhon%Wick%'],
            'extra spaces collapse' => ['  Jhon   Constantine ', '%Jhon%Constantine%'],
            'blank is no filter' => ['   ', null],
            'trailing wildcard' => ['Jhon Wick??', 'Jhon Wick%'],
            'leading wildcard keeps spaces' => ['??Jhon  Constantine', '%Jhon  Constantine'],
            'inner wildcards' => ['Jhon??Wick??Constantine', 'Jhon%Wick%Constantine'],
            'literal % and _' => ['100%_x', '%100!%!_x%'],
            'literal % with wildcard' => ['50%??', '50!%%'],
            'escape char and bracket' => ['a!b[c', '%a!!b![c%'],
        ];
    }
}
