<?php

namespace App\Http\Controllers\Admin;

use App\Models\Zone;
use App\Models\User;
use App\Models\Restaurant;
use App\Models\Pharmacy;
use App\Models\Florist;
use App\Models\Grocery;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Yajra\DataTables\DataTables;
use Carbon\Carbon;

class ZoneController extends Controller
{
    public function index()
    {
        $zones = Zone::withCount('deliveryBoys')->latest()->get();
        return view('admin.zones.index', compact('zones'));
    }

    public function create()
    {
        $role = Role::find(4);
        $deliveryBoys = User::role($role->name)->latest()->get();
        // Get all vendors with their type
        $vendors = $this->getAllVendors();
        // dd($vendors);
        return view('admin.zones.create', compact('deliveryBoys', 'vendors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255|unique:zones,name',
            'coordinates' => 'required|json',
        ], [
            'name.required'        => 'The zone name is required.',
            'name.unique'          => 'This zone name is already taken. Please choose a different name.',
            'coordinates.required' => 'Please draw a boundary on the map to define the zone.',
            'coordinates.json'     => 'Invalid coordinate data. Please try again.',
        ]);

        $coords = json_decode($request->coordinates, true);

        if (count($coords) < 3) {
            return back()
                ->withInput()
                ->withErrors(['coordinates' => 'At least 3 points are required to define a valid zone boundary.']);
        }

        $zone = Zone::create([
            'name'        => $request->name,
            'coordinates' => $coords,
            'is_active'   => $request->has('is_active'),
            'color'       => $request->color ?? '#6366f1',
        ]);

        if ($request->delivery_boy_ids) {
            $zone->deliveryBoys()->sync($request->delivery_boy_ids);
        }
         // Assign vendors
        // $this->assignVendorsToZone($zone, $request->vendor_ids ?? []);
        return redirect()
            ->route('admin.zones.index')
            ->with('success', "Zone \"{$zone->name}\" has been successfully created.");
    }

    public function edit(Zone $zone)
    {
        $role = Role::find(4);
        $deliveryBoys = User::role($role->name)->latest()->get();
        $assignedIds = $zone->deliveryBoys->pluck('id')->toArray();

        $vendors = $this->getAllVendors();
         // Get IDs of vendors already assigned to this zone
        $assignedVendorIds = $vendors->where('zone_id', $zone->id)->pluck('id')->toArray();

        return view('admin.zones.edit', compact('zone', 'deliveryBoys', 'assignedIds', 'vendors', 'assignedVendorIds'));
    }

    public function update(Request $request, Zone $zone)
    {
        $request->validate([
            'name'        => 'required|string|max:255|unique:zones,name,' . $zone->id,
            'coordinates' => 'required|json',
        ], [
            'name.required'        => 'The zone name is required.',
            'name.unique'          => 'This zone name is already taken. Please choose a different name.',
            'coordinates.required' => 'Please draw a boundary on the map to define the zone.',
            'coordinates.json'     => 'Invalid coordinate data. Please try again.',
        ]);

        $coords = json_decode($request->coordinates, true);

        if (count($coords) < 3) {
            return back()
                ->withInput()
                ->withErrors(['coordinates' => 'At least 3 points are required to define a valid zone boundary.']);
        }

        $zone->update([
            'name'        => $request->name,
            'coordinates' => $coords,
            'is_active'   => $request->has('is_active'),
            'color'       => $request->color ?? '#6366f1',
        ]);

        $zone->deliveryBoys()->sync($request->delivery_boy_ids ?? []);
        // Sync vendors
        // $this->assignVendorsToZone($zone, $request->vendor_ids ?? []);
        return redirect()
            ->route('admin.zones.index')
            ->with('success', "Zone \"{$zone->name}\" has been successfully updated.");
    }

    public function destroy(Zone $zone)
    {
        $name = $zone->name;
        $zone->deliveryBoys()->detach();
        $zone->delete();

        return redirect()
            ->route('admin.zones.index')
            ->with('success', "Zone \"{$name}\" has been deleted.");
    }

    public function getData(Request $request)
    {
        try {
            if ($request->ajax()) {
                $zones = Zone::withCount('deliveryBoys')->latest();

                return DataTables::of($zones)
                    ->addIndexColumn()
                    ->addColumn('is_active', function ($zone) {
                        return $zone->is_active
                            ? '<span class="db-table-badge text-green-600 bg-green-100">Active</span>'
                            : '<span class="db-table-badge text-red-600 bg-red-100">Inactive</span>';
                    })
                    ->addColumn('delivery_boys_count', function ($zone) {
                        return $zone->delivery_boys_count;
                    })
                    ->addColumn('created_at', function ($zone) {  
                        return Carbon::parse($zone->created_at)->format('d M Y, h:i A');
                    })
                    ->addColumn('action', function ($zone) {
                        $editUrl = route('admin.zones.edit', $zone->id);
                        $deleteUrl = route('admin.zones.destroy', $zone->id);
                        return '
                            <div class="flex items-center justify-end gap-2">
                                <a href="' . $editUrl . '" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="' . $deleteUrl . '" method="POST" onsubmit="return confirm(\'Are you sure you want to delete this zone?\')">
                                    ' . csrf_field() . '
                                    ' . method_field('DELETE') . '
                                    <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        ';
                    })
                    ->rawColumns(['is_active', 'action'])
                    ->make(true);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    private function getAllVendors()
    {
        $vendors = collect();

        Restaurant::with('zone')->get()->each(function ($item) use ($vendors) {
            $vendors->push((object) [
                'id'      => $item->id,
                'name'    => $item->name . ' (Restaurant)',
                'type'    => 'restaurant',
                'zone_id' => $item->zone_id,
            ]);
        });

        Pharmacy::with('zone')->get()->each(function ($item) use ($vendors) {
            $vendors->push((object) [
                'id'      => $item->id,
                'name'    => $item->name . ' (Pharmacy)',
                'type'    => 'pharmacy',
                'zone_id' => $item->zone_id,
            ]);
        });

        Florist::with('zone')->get()->each(function ($item) use ($vendors) {
            $vendors->push((object) [
                'id'      => $item->id,
                'name'    => $item->name . ' (Florist)',
                'type'    => 'florist',
                'zone_id' => $item->zone_id,
            ]);
        });

        Grocery::with('zone')->get()->each(function ($item) use ($vendors) {
            $vendors->push((object) [
                'id'      => $item->id,
                'name'    => $item->name . ' (Grocery)',
                'type'    => 'grocery',
                'zone_id' => $item->zone_id,
            ]);
        });

        return $vendors->sortBy('name');
    }
}