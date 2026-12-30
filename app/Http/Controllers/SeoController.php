<?php

namespace App\Http\Controllers;

use App\Support\Content;
use App\Support\Portfolio;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = [];
        foreach (config('seo.pages') as $name => $meta) {
            if (! isset($meta['sitemap']) || ($name === 'renovations' && ! config('renovation.public'))) {   // Renovations joins once it is launched
                continue;
            }
            $urls[] = [
                'loc'        => abs_pu($name),
                'priority'   => $meta['sitemap'][0],
                'changefreq' => $meta['sitemap'][1],
                'lastmod'    => $this->lastmod($name),
                'images'     => $name === 'services.visualization'
                    ? array_map(fn ($i) => ['loc' => $i['src'], 'title' => $i['title'], 'caption' => $i['alt']], Portfolio::viz())
                    : [],
            ];
        }
        foreach (array_keys(Content::collaborations()) as $slug) {
            $urls[] = [
                'loc'        => abs_pu('collaborations.show', ['slug' => $slug]),
                'priority'   => 0.7,
                'changefreq' => 'monthly',
                'lastmod'    => $this->lastmod('collaboration'),
                'images'     => ($m = Portfolio::caseMedia($slug)) ? [['loc' => $m['cover']['src'], 'title' => $m['caption'], 'caption' => $m['alt']]] : [],
            ];
        }

        if (config('renovation.public')) {
            foreach (\App\Support\RenovationCases::all() as $slug => $case) {
                $hero = \App\Support\RenovationCases::img($case, 'hero');
                $urls[] = [
                    'loc'        => abs_pu('renovations.case', ['slug' => $slug]),
                    'priority'   => 0.6,
                    'changefreq' => 'monthly',
                    'lastmod'    => $this->lastmod('renovation-case'),
                    'images'     => [['loc' => $hero['src'], 'title' => rtrim($case['title'], '.'), 'caption' => $case['alt']]],
                ];
            }
        }

        foreach (\App\Models\BlogCategory::all() as $cat) {
            if ($cat->posts()->published()->exists()) {
                $urls[] = ['loc' => $cat->absoluteUrl(), 'priority' => 0.5, 'changefreq' => 'weekly', 'lastmod' => $cat->posts()->published()->max('updated_at') ? date('c', strtotime($cat->posts()->published()->max('updated_at'))) : date('c'), 'images' => []];
            }
        }
        foreach (\App\Models\BlogPost::published()->whereNot('noindex', true)->latest('published_at')->get() as $post) {
            $urls[] = [
                'loc' => $post->absoluteUrl(),
                'priority' => 0.7,
                'changefreq' => 'monthly',
                'lastmod' => $post->updated_at->toAtomString(),
                'images' => $post->featured_image ? [['loc' => $post->imageUrl(), 'title' => $post->title, 'caption' => $post->featured_image_alt ?: $post->title]] : [],
            ];
        }

        return response()->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $body = "User-agent: *\nAllow: /\nDisallow: /contact/send\nDisallow: /permit-revisions/send\nDisallow: /renovations/send\nDisallow: /ads/\nDisallow: /admin\nDisallow: /account\nDisallow: /portal\nDisallow: /pay/\nDisallow: /webhooks\nDisallow: /mcp\n\nSitemap: " . url('sitemap.xml') . "\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function lastmod(string $name): string
    {
        $map = [
            'services.index' => 'services', 'services.visualization' => 'visualization', 'services.exterior' => 'exterior', 'services.interior' => 'interior', 'services.floorplans' => 'floorplans', 'services.outsource-visualization' => 'outsource-visualization', 'services.animation' => 'animation', 'services.rayon' => 'rayon', 'services.bim' => 'bim',
            'services.cad' => 'cad', 'services.pdf-to-cad' => 'pdf-to-cad', 'services.floor-plan-drafting' => 'floor-plan-drafting', 'services.scan-to-bim' => 'scan-to-bim', 'services.as-built-drawings' => 'as-built-drawings', 'services.cad-to-bim' => 'cad-to-bim', 'services.outsourcing' => 'outsourcing', 'collaborations.index' => 'collaborations',
            'sitemap.html' => 'sitemap',
        ];
        $view = $map[$name] ?? $name;
        $file = resource_path("views/pages/{$view}.blade.php");

        return date('c', is_file($file) ? filemtime($file) : time());
    }
}
