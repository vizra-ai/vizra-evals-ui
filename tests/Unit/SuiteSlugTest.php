<?php

use Vizra\EvalsUi\Support\SuiteSlug;

describe('SuiteSlug', function () {
    it('round-trips FQCNs through URL-safe slugs', function () {
        $fqcn = 'App\\Evals\\Nested\\SupportQuality';

        expect(SuiteSlug::encode($fqcn))->toBe('App.Evals.Nested.SupportQuality')
            ->and(SuiteSlug::decode(SuiteSlug::encode($fqcn)))->toBe($fqcn);
    });
});
