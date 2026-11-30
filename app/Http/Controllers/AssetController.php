<?php

namespace App\Http\Controllers;


use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Import Carbon for date handling


class AssetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $period = "Today";
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

        // Fetch assets created today for the logged-in user's businessid
        $assets = Asset::where('businessid', $businessId)
            ->with('business')  // Eager load the business relation
            ->get();

        // Calculate total 
        $totalPriceWorking = $assets->where('working_status', 'Working')->sum('buying_price');
        $totalPriceDefault = $assets->where('working_status', 'Not working')->sum('buying_price');
        $totalPriceNew = $assets->where('condition', 'New')->sum('buying_price');
        $totalPriceOld = $assets->where('condition', 'Old')->sum('buying_price');
        $current_value = $assets->sum('current_value');
        $buying_price = $assets->sum('buying_price');

        return view('backend.asset.index', [
            'assets' => $assets,
            'totalPriceWorking' => $totalPriceWorking,
            'totalPriceDefault' => $totalPriceDefault,
            'current_value' => $current_value,
            'buying_price' => $buying_price,
            'totalPriceNew' => $totalPriceNew,
            'totalPriceOld' => $totalPriceOld,
            'period' => $period,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate the request data
        $request->validate([
            'name' => 'required|string',
            'buying_price' =>  'required|numeric',
            'qnty' => 'required|integer',
            'acquired_date' => 'required|date',
            'condition' => 'required|string|in:New,Old',
            'working_status' => 'required|string|in:Working,Not working',
            'need_repair' => 'required|string|in:Yes,No',
            'remarks' => 'nullable|string',
        ]);

        // Proceed to create the asset
        Asset::create([
            'businessid' => Auth::user()->businessid, // Get the logged-in user's businessid
            'userid' => Auth::id(), // Get the logged-in user's id
            'name' => $request->input('name'),
            'buying_price' => $request->input('buying_price'),
            'current_value' => $request->input('buying_price'),
            'acquired_date' => $request->input('acquired_date'),
            'condition' => $request->input('condition'),
            'working_status' => $request->input('working_status'),
            'need_repair' => $request->input('need_repair'),
            'qnty' => $request->input('qnty'),
            'remarks' => $request->input('remarks'),
            'status' => 'Active',
        ]);

        // Step 5: Commit the transaction
        DB::commit();

        // Redirect back with success message
        return redirect()->route('asset.index')->with('success', 'Asset added successfully');
    }


    /**
     * Display the specified resource.
     */
    public function show(Asset $asset)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Asset $asset)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Asset $asset)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Asset $asset)
    {
        // Now delete an asset
        $asset->delete();

        // Redirect with a success message
        return redirect()->route('asset.index')->with('success', 'Asset deleted successfully.');
    }


    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = Asset::where('businessid', $businessId)
                        ->with('business') ; // Eager load the business relation

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('acquired_date', $today);
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('acquired_date', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('acquired_date', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('acquired_date', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('acquired_date', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('acquired_date', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('acquired_date', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('acquired_date', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear()
                    ]);
                    $period = "Last Year";
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = "Life Time (all records)";
                    break;
            }

            $assets = $query->get();

        } else if ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = "From ".$stdate." To ".$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch assets created today for the logged-in user's businessid
            $assets = Asset::where('businessid', $businessId)
                ->whereBetween('acquired_date', [$startDate, $endDate])
                ->with('business')  // Eager load the business relation
                ->get();
        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch assets created today for the logged-in user's businessid
            $assets = Asset::where('businessid', $businessId)
                ->whereDate('acquired_date', $Date)
                ->with('business')  // Eager load the business relation
                ->get();
        } else {
            // Fetch assets created today for the logged-in user's businessid
            $assets = Asset::where('businessid', $businessId)
                ->whereDate('acquired_date', Carbon::today())
                ->with('business')  // Eager load the business relation
                ->get();
        }

        // Calculate total 
        $totalPriceWorking = $assets->where('working_status', 'Working')->sum('buying_price');
        $totalPriceDefault = $assets->where('working_status', 'Not working')->sum('buying_price');
        $totalPriceNew = $assets->where('condition', 'New')->sum('buying_price');
        $totalPriceOld = $assets->where('condition', 'Old')->sum('buying_price');
        $current_value = $assets->sum('current_value');
        $buying_price = $assets->sum('buying_price');

        return view('backend.asset.index', [
            'assets' => $assets,
            'totalPriceWorking' => $totalPriceWorking,
            'totalPriceDefault' => $totalPriceDefault,
            'current_value' => $current_value,
            'buying_price' => $buying_price,
            'totalPriceNew' => $totalPriceNew,
            'totalPriceOld' => $totalPriceOld,
            'period' => $period,
        ]);
    }
}
