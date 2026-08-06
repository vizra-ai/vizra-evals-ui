<?php

namespace Vizra\EvalsUi\Http\Controllers;

use Illuminate\Http\Response;
use Vizra\EvalsUi\EvalsUi;

class AssetController
{
    /**
     * Serve the compiled dashboard stylesheet. Cache is immutable because
     * the URL carries a content hash (?v=) that changes on every rebuild.
     */
    public function css(): Response
    {
        $path = EvalsUi::distPath();

        abort_unless(is_file($path), 404);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
