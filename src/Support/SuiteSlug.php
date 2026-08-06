<?php

namespace Vizra\EvalsUi\Support;

/**
 * FQCNs contain backslashes, which are hostile in URLs; class names can
 * never contain dots, so "App\Evals\Foo" <-> "App.Evals.Foo" is lossless.
 */
class SuiteSlug
{
    public static function encode(string $fqcn): string
    {
        return str_replace('\\', '.', $fqcn);
    }

    public static function decode(string $slug): string
    {
        return str_replace('.', '\\', $slug);
    }
}
