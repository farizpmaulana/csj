<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Models\WhatsappClick;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsappClickController extends Controller
{
    /**
     * Store a lightweight public WhatsApp CTA click event.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'page_path' => ['nullable', 'string', 'max:191'],
            'brand_slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/i'],
            'product_slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/i'],
            'source_label' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9_-]+$/i'],
        ]);

        WhatsappClick::recordClick(
            (string) $request->ip(),
            (string) $request->userAgent(),
            (string) ($validated['page_path'] ?? '/'),
            $validated['source_label'] ?? null,
            isset($validated['brand_slug']) ? strtolower($validated['brand_slug']) : null,
            isset($validated['product_slug']) ? strtolower($validated['product_slug']) : null,
        );

        return response()->noContent();
    }
}
