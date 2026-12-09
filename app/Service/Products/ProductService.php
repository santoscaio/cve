<?php

namespace App\Service\Products;

use App\Jobs\BackfillProductAlerts;
use App\Models\Product;
use App\Service\Cve\CveSyncService;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(private readonly CveSyncService $sync) {}

    /**
     * @return Collection<int, Product>
     */
    public function list(): Collection
    {
        return Product::query()->orderBy('name')->get();
    }

    /**
     * @param  array{name: string, terms: string, excludes?: string|null, tech?: string|null, active?: bool}  $input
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
     * @param  array{name: string, terms: string, excludes?: string|null, tech?: string|null, active?: bool}  $input
     */
    public function update(Product $product, array $input): Product
    {
        $product->fill($this->attributes($input, $product))->save();
        $this->sync->purgeProduct($product);

        return $product;
    }

    public function delete(Product $product, string $confirmation): void
    {
        if (mb_strtolower(trim($confirmation)) !== mb_strtolower($product->name)) {
            throw ValidationException::withMessages([
                'name' => 'Type the product name to confirm the removal.',
            ]);
        }

        $this->forgetQueuedSearch($product);
        $product->delete();
    }

    /**
     * @param  array{name: string, terms: string, excludes?: string|null, tech?: string|null, active?: bool}  $input
     * @return array{name: string, slug: string, tech: ?string, terms: list<string>, excludes: list<string>, active: bool}
     */
    private function attributes(array $input, ?Product $current = null): array
    {
        $terms = $this->lines($input['terms']);
        $tech = isset($input['tech']) ? trim((string) $input['tech']) : '';

        if ($terms === []) {
            throw ValidationException::withMessages([
                'terms' => 'Enter at least one match term.',
            ]);
        }

        return [
            'name' => trim($input['name']),
            'slug' => $this->slug(trim($input['name']), $current),
            'tech' => $tech === '' ? null : $tech,
            'terms' => $terms,
            'excludes' => $this->lines((string) ($input['excludes'] ?? '')),
            'active' => (bool) ($input['active'] ?? false),
        ];
    }

    /**
     * @return list<string>
     */
    private function lines(string $raw): array
    {
        return collect(preg_split('/\R/u', $raw) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '')
            ->unique()
            ->values()
            ->all();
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
     * A deleted product must not keep a 10-day search waiting in the queue.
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
