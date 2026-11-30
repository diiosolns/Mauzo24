<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankInfo extends Model
{
    protected $table = 'bank_info';

    protected $fillable = [
        'businessid', 'userid', 'bank', 'accno', 'accname', 'balance', 'acctype', 'remarks', 'status', 'created_at', 'updated_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createBankInfo($data) {
        return $this->create($data);
    }

    public function updateBankInfo($id, $data) {
        return $this->where('id', $id)->update($data);
    }

    public function deleteBankInfo($id) {
        return $this->where('id', $id)->delete();
    }
}
