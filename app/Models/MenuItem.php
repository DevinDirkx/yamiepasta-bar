<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['menu_category_id', 'name', 'description', 'price', 'image', 'is_available'])]
class MenuItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function menuCategory(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'menu_item_ingredients')
            ->withPivot(['quantity', 'out_of_stock_behavior'])
            ->withTimestamps();
    }

    public function stockStatus(int $quantity = 1): array
    {
        $wholeDishUnavailable = false;
        $missingIngredients = [];

        foreach ($this->ingredients as $ingredient) {
            $required = (float) $ingredient->pivot->quantity * $quantity;
            $available = (float) $ingredient->stock;

            if ($available < $required) {
                if (($ingredient->pivot->out_of_stock_behavior ?? 'whole_dish') === 'whole_dish') {
                    $wholeDishUnavailable = true;
                } else {
                    $missingIngredients[] = $ingredient->name;
                }
            }
        }

        return [
            'available' => ! $wholeDishUnavailable,
            'missing_ingredients' => $missingIngredients,
        ];
    }
}
