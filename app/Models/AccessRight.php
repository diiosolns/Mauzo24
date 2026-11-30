<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessRight extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'access_rights';

    protected $fillable = [
        'businessid', 'userid', 'store', 'production', 'sales', 'expenses', 'banking', 
        'assets', 'settings', 'dashboard', 'wakala', 'income', 'created_at', 'updated_at'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createAccessRight($data) {
        return $this->create($data);
    }

    public function updateAccessRight($id, $data) {
        return $this->where('id', $id)->update($data);
    }

    public function deleteAccessRight($id) {
        return $this->where('id', $id)->delete();
    }
}
