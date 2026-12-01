<?php

namespace App\Models\Documents;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class DocumentLine extends Model
{
    protected $table = 'document_lines';

    protected $fillable = ['document_id', 'businessid', 'product_id', 'description', 'unit', 'qty', 'unit_price', 'discount', 'discount_share',
        'tax_exempt', 'tax_amount', 'net_amount', 'total', 'source_line_id', 'sort'];

    protected $casts = ['qty' => 'float', 'unit_price' => 'float', 'discount' => 'float', 'discount_share' => 'float', 'tax_exempt' => 'bool',
        'tax_amount' => 'float', 'net_amount' => 'float', 'total' => 'float'];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
