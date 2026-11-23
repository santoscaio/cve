<?php

namespace App\Service\Products;

use App\Jobs\BackfillProductAlerts;
use App\Models\Product;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    /**
     * @return Collection<int, Product>
     */
    public function list(): Collection
    {
        return Product::query()->orderBy('name')->get();
    }

    /**
     * @param  array{name: string, terms: string, tech?: string|null, active?: bool}  $input
     */
    public function create(array $input): Product
    {
        $product = Product::query()->create($this->attributes($input));

        if ($product->active) {
            $product->forceFill(['backfill_status' => 'pending'])->save();
            BackfillProductAlerts::dispatch($product->id);
        }

        return $product;
    }

    /**
     * @param  array{name: string, terms: string, tech?: string|null, active?: bool}  $input
     */
    public function update(Product $product, array $input): Product
    {
        $product->fill($this->attributes($input, $product))->save();

        return $product;
    }

    public function delete(Product $product): void
    {
        $this->forgetQueuedSearch($product);
        $product->delete();
    }

    /**
     * @param  array{name: string, terms: string, tech?: string|null, active?: bool}  $input
     * @return array{name: string, slug: string, tech: ?string, terms: list<string>, active: bool}
     */
    private function attributes(array $input, ?Product $current = null): array
    {
        $terms = $this->terms($input['terms']);
        $tech = isset($input['tech']) ? trim((string) $input['tech']) : '';

        return [
            'name' => trim($input['name']),
            'slug' => $this->slug(trim($input['name']), $current),
            'tech' => $tech === '' ? null : $tech,
            'terms' => $terms,
            'active' => (bool) ($input['active'] ?? false),
        ];
    }

    /**
     * @return list<string>
     */
    private function terms(string $raw): array
    {
        $terms = collect(preg_split('/\R/u', $raw) ?: [])
            ->map(fn (string $term): string => trim($term))
            ->filter(fn (string $term): bool => $term !== '')
            ->unique()
            ->values()
            ->all();

        if ($terms === []) {
            throw ValidationException::withMessages([
                'terms' => 'Indique pelo menos um termo de correspondência.',
            ]);
        }

        return $terms;
    }

    private function slug(string $name, ?Product $current): string
    {
        $base = Str::slug($name);
        $base = $base === '' ? 'produto' : $base;
        $slug = $base;
        $suffix = 2;

        while ($this->slugTaken($slug, $current)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function slugTaken(string $slug, ?Product $current): bool
    {
        $query = Product::query()->where('slug', $slug);

        if ($current !== null) {
            $query->whereKeyNot($current->id);
        }

        return $query->exists();
    }

    /**
     * A deleted product must not keep a 30-day search waiting in the queue.
     */
    private function forgetQueuedSearch(Product $product): void
    {
        $marker = 'productId";i:'.$product->id.';';

        foreach (DB::table('jobs')->orderBy('id')->get() as $job) {
            $payload = json_decode((string) $job->payload, true);
            $commandName = $payload['data']['commandName'] ?? '';
            $command = $payload['data']['command'] ?? '';

            if ($commandName !== BackfillProductAlerts::class || ! str_contains((string) $command, $marker)) {
                continue;
            }

            DB::table('jobs')->where('id', $job->id)->delete();
        }

        app(UniqueLock::class)->release(new BackfillProductAlerts($product->id));
    }
}
