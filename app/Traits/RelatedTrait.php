<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;

trait RelatedTrait
{
    /**
     * Up to 10 other public records sharing a category or a tag with this one, in random order.
     * Each record appears once, and the current record is never included.
     */
    public function related(): Attribute
    {
        return Attribute::get(function (): Collection {
            $categoryIds = $this->categories->pluck('id');
            $tagIds = $this->tags->pluck('id');

            return self::query()
                ->public()
                ->whereKeyNot($this->getKey())
                ->where(function (Builder $query) use ($categoryIds, $tagIds) {
                    $query
                        ->whereHas('categoriesToDisplay', fn (Builder $query) => $query->whereIn('categories.id', $categoryIds))
                        ->orWhereHas('tags', fn (Builder $query) => $query->whereIn('tags.id', $tagIds));
                })
                ->with(['categoriesToDisplay', 'tags'])
                ->when(method_exists($this, 'author'), fn (Builder $query) => $query->with('author'))
                ->when(method_exists($this, 'favourites'), fn (Builder $query) => $query->withCount('favourites'))
                ->inRandomOrder()
                ->limit(10)
                ->get();
        })->shouldCache();
    }
}
