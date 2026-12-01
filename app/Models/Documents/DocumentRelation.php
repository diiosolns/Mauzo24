<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;

class DocumentRelation extends Model
{
    protected $table = 'document_relations';

    protected $fillable = ['businessid', 'from_document_id', 'to_document_id', 'relation', 'created_by'];

    public function from()
    {
        return $this->belongsTo(Document::class, 'from_document_id');
    }

    public function to()
    {
        return $this->belongsTo(Document::class, 'to_document_id');
    }
}
