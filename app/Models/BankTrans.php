<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTrans extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'bank_trans';

    protected $fillable = [
        'businessid', 'userid', 'accid', 'amount', 'type', 'remarks', 'status', 'transdate', 'created_at', 'updated_at'
    ];

    public function account()
    {
        return $this->belongsTo(BankInfo::class, 'accid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createBankTransaction($data) {
        return $this->create($data);
    }

    public function updateBankTransaction($id, $data) {
        return $this->where('id', $id)->update($data);
    }

    public function deleteBankTransaction($id) {
        return $this->where('id', $id)->delete();
    }
}
