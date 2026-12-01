<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Support\Platform\Period;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $period = Period::fromRequest($request);

        return response()->json(Expense::forBusiness($this->businessId())->countable()->whereBetween('expdate', [$period->from, $period->to])
            ->orderByDesc('expdate')->paginate(50, ['id', 'orderno', 'expensename', 'amount', 'approval', 'expdate']));
    }
}
