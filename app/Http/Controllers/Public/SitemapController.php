<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Generate a dynamic XML sitemap for all public pages, active programs, and articles.
     */
    public function index(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('program.index'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('enrollment.create'), 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => route('tentang'), 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => route('pengajar'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => route('artikel.index'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('faq'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => route('kontak'), 'changefreq' => 'monthly', 'priority' => '0.7'],
        ];

        $programs = Program::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        foreach ($programs as $program) {
            $urls[] = [
                'loc'        => route('program.show', $program->slug),
                'lastmod'    => $program->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority'   => '0.8',
            ];
        }

        foreach (ArtikelController::getArticles() as $article) {
            $urls[] = [
                'loc'        => route('artikel.show', $article['slug']),
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        $xml = $this->buildXml($urls);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Format URL entries as a standards-compliant XML sitemap string.
     *
     * @param  array<int, array{loc: string, lastmod?: ?string, changefreq: string, priority: string}>  $urls
     */
    private function buildXml(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>' . e($entry['loc']) . '</loc>';
            if (!empty($entry['lastmod'])) {
                $lines[] = '    <lastmod>' . e($entry['lastmod']) . '</lastmod>';
            }
            $lines[] = '    <changefreq>' . e($entry['changefreq']) . '</changefreq>';
            $lines[] = '    <priority>' . e($entry['priority']) . '</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines) . "\n";
    }
}
