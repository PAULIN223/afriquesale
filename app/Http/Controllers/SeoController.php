<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    private const PER_PAGE = 10000;
    private const TTL = 86400; // 24 heures
    private const EXCLUDED_CATEGORIES = ['a-definir', 'autres'];

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /wishlist',
            'Disallow: /messages',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /verify-email',
            'Disallow: /image-proxy',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines), 200)
            ->header('Content-Type', 'text/plain');
    }

    // Index : liste des sitemaps
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap_index_v2', self::TTL, function () {
            $pages = max(1, (int) ceil(Product::actif()->count() / self::PER_PAGE));

            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            $xml .= '<sitemap><loc>' . url('/sitemap-main.xml') . '</loc></sitemap>' . "\n";

            for ($i = 1; $i <= $pages; $i++) {
                $xml .= '<sitemap><loc>' . url("/sitemap-products-{$i}.xml") . '</loc></sitemap>' . "\n";
            }

            return $xml . '</sitemapindex>';
        });

        return $this->xml($xml);
    }

    // Accueil, pages principales et catégories
    public function sitemapMain(): Response
    {
        $xml = Cache::remember('sitemap_main_v2', self::TTL, function () {
            $urls = [url('/'), url('/products'), url('/vente-flash')];

            Category::where('actif', true)
                ->whereNotIn('slug', self::EXCLUDED_CATEGORIES)
                ->has('products')
                ->orderBy('nom')
                ->pluck('slug')
                ->each(function ($slug) use (&$urls) {
                    $urls[] = url('/products?category=' . $slug);
                });

            $xml = $this->urlsetStart();
            foreach ($urls as $loc) {
                $xml .= '<url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc></url>' . "\n";
            }

            return $xml . '</urlset>';
        });

        return $this->xml($xml);
    }

    // Produits, par paquets de 10 000
    public function sitemapProducts(int $page): Response
    {
        $xml = Cache::remember("sitemap_products_v2_{$page}", self::TTL, function () use ($page) {
            $products = Product::actif()
                ->select('id', 'updated_at')
                ->orderBy('id')
                ->forPage($page, self::PER_PAGE)
                ->get();

            $xml = $this->urlsetStart();
            foreach ($products as $product) {
                $xml .= '<url><loc>' . url('/products/' . $product->id) . '</loc>';
                if ($product->updated_at) {
                    $xml .= '<lastmod>' . $product->updated_at->toAtomString() . '</lastmod>';
                }
                $xml .= '</url>' . "\n";
            }

            return $xml . '</urlset>';
        });

        return $this->xml($xml);
    }

    private function urlsetStart(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}