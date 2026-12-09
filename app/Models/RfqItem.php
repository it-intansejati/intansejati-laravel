<?php

namespace App\Models;

use Database\Factories\RfqItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product snapshot inside an RFQ; product_id becomes NULL if the product is removed, the snapshot stays.
 */
#[Fillable(['rfq_id', 'product_id', 'product_name', 'product_sku', 'quantity', 'unit', 'specifications_snapshot', 'target_date'])]
class RfqItem extends Model
{
    /** @use HasFactory<RfqItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'specifications_snapshot' => 'array',
            'target_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Rfq, $this>
     */
    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
