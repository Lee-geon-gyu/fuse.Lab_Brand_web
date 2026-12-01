<?php

namespace Tests\Feature\Admin;

use App\Services\Pages\SlotScanner;
use Tests\TestCase;

class PageSlotScannerTest extends TestCase
{
    private function scan(string $source): array
    {
        return (new SlotScanner)->scan($source);
    }

    public function test_reads_single_and_double_quoted_literals_with_escapes(): void
    {
        $slots = $this->scan(<<<'BLADE'
            {{ slot('home.a', 'it\'s a back\\slash') }}
            {{ slot("home.b", "줄1\n줄2 \"인용\" \$달러 \u{AC00} \x41") }}
            {{ slot('home.c', 'keep \n literal') }}
            BLADE);

        $this->assertSame("it's a back\\slash", $slots['home.a']['default']);
        $this->assertSame("줄1\n줄2 \"인용\" \$달러 가 A", $slots['home.b']['default']);
        $this->assertSame('keep \n literal', $slots['home.c']['default']);
    }

    public function test_reads_type_from_third_argument_and_falls_back_to_text(): void
    {
        $slots = $this->scan(<<<'BLADE'
            {{ slot('home.t', 'a') }}
            {{ slot('home.m', 'a', 'multiline') }}
            {!! slot('home.h', '<em>a</em>', 'html') !!}
            {{ slot('home.x', 'a', 'unknown') }}
            {{ slot_value('home.v', 'a') }}
            BLADE);

        $this->assertSame(['home.t' => 'text', 'home.m' => 'multiline', 'home.h' => 'html', 'home.x' => 'text', 'home.v' => 'text'], array_map(fn ($s) => $s['type'], $slots));
        $this->assertSame('<em>a</em>', $slots['home.h']['default']);
        $this->assertSame(['home.t', 'home.m', 'home.h', 'home.x', 'home.v'], array_keys($slots));
    }

    public function test_ignores_calls_with_non_literal_arguments(): void
    {
        $slots = $this->scan(<<<'BLADE'
            {{ slot($key, 'a') }}
            {{ slot('home.var', $default) }}
            {{ slot('home.concat.'.$name, 'a') }}
            {{ slot('home.' . 'joined', 'a') }}
            {{ slot("home.interp.$name", 'a') }}
            {{ slot("home.brace.{$name}", 'a') }}
            {{ slot('home.type', 'a', $type) }}
            {{ slot('home.fn', trans('x')) }}
            {{ slot('home.ok', 'fine') }}
            BLADE);

        $this->assertSame(['home.ok'], array_keys($slots));
    }

    public function test_ignores_methods_functions_directives_comments_and_bad_keys(): void
    {
        $slots = $this->scan(<<<'BLADE'
            {{-- slot('home.commented', 'x') --}}
            {{ $model->slot('home.method', 'x') }}
            {{ Foo::slot('home.static', 'x') }}
            @slot('home.directive')
            @php function slot($a) {} @endphp
            {{ slot('Home.Upper', 'x') }}
            {{ slot('', 'x') }}
            {{ slot('home.too', 'a', 'text', 'extra') }}
            {{ slot_value('home.value.too', 'a', 'text') }}
            {{ myslot('home.prefixed', 'x') }}
            {{ slot('home.real', 'x') }}
            BLADE);

        $this->assertSame(['home.real'], array_keys($slots));
    }

    public function test_first_default_wins_and_slot_type_beats_slot_value(): void
    {
        $slots = $this->scan(<<<'BLADE'
            {{ slot_value('footer.mail', 'first@x.kr') }}
            {{ slot('footer.mail', 'second@x.kr', 'html') }}
            {{ slot('footer.mail', 'third@x.kr', 'multiline') }}
            BLADE);

        $this->assertSame(['default' => 'first@x.kr', 'type' => 'html'], $slots['footer.mail']);
    }

    public function test_handles_multiline_calls_and_trailing_commas(): void
    {
        $slots = $this->scan("{{ slot(\n    'home.multi',\n    '여러 줄 호출',\n    'multiline',\n) }}");

        $this->assertSame(['default' => '여러 줄 호출', 'type' => 'multiline'], $slots['home.multi']);
    }

    public function test_prefix_is_text_before_first_dot(): void
    {
        $this->assertSame('portfolio-detail', SlotScanner::prefix('portfolio-detail.hero.title'));
        $this->assertSame('page_title', SlotScanner::prefix('page_title'));
    }
}
