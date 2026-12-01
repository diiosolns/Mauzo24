<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Support\Legacy\TransactionTypes;
use App\Support\Platform\Period;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $period = Period::fromRequest($request, 'today');
        $sales = Transaction::forBusiness($this->businessId())->countable()->whereIn('type', TransactionTypes::SALE_ALIASES)
            ->whereBetween('transdate', [$period->from, $period->to])->orderByDesc('transdate')
            ->paginate(50, ['transid', 'transdate', 'amounttotal', 'amountpaid', 'payment', 'customerid']);

        return response()->json($sales);
    }
}
