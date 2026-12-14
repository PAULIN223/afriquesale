<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Génère les sitemaps du site';

    public function handle()
    {
        $base = 'https://africsales.com';
        $index = SitemapIndex::create();

        // Pages principales + catégories
        $main = Sitemap::create()
            ->add(Url::create($base . '/')->setPriority(1.0))
            ->add(Url::create($base . '/products'))
            ->add(Url::create($base . '/vente-flash'));

        foreach (Category::all() as $category) {
            $main->add(Url::create($base . '/products?category=' . $category->slug));
        }

        $main->writeToFile(public_path('sitemap-main.xml'));
        $index->add($base . '/sitemap-main.xml');

        // Produits, par paquets de 10 000
        $i = 1;
        Product::select('id', 'updated_at')
            ->chunkById(10000, function ($products) use (&$i, $index, $base) {
                $sitemap = Sitemap::create();

                foreach ($products as $product) {
                    $sitemap->add(
                        Url::create($base . '/products/' . $product->id)
                            ->setLastModificationDate($product->updated_at)
                    );
                }

                $sitemap->writeToFile(public_path("sitemap-products-{$i}.xml"));
                $index->add($base . "/sitemap-products-{$i}.xml");
                $i++;
            });

        $index->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemaps générés.');
    }
}
