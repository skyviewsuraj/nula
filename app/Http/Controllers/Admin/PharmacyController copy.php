<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Pharmacy;
use App\Models\PharmacyProduct;
use App\Enums\Status;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Spatie\Permission\Models\Role;
use App\Http\Requests\PharmacyRequest;
use Yajra\Datatables\Datatables;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PharmacyController extends Controller
{
    public function __construct()
    {
        // parent::__construct();
        $this->data['siteTitle'] = 'Pharmacy';
        $this->middleware('auth');
        $this->middleware(['permission:manage-pharmacy'])->only('index');
        $this->middleware(['permission:manage-pharmacy_create'])->only('create', 'store');
        $this->middleware(['permission:manage-pharmacy_edit'])->only('edit', 'update');
        $this->middleware(['permission:manage-pharmacy_delete'])->only('destroy');
        $this->middleware(['permission:manage-pharmacy_show'])->only('show');
    }
   public function index()
    {
        if (auth()->user()->myrole == 3) {
            $bussinussCategory = auth()->user()->business_category ?? '';
            if ($bussinussCategory === 'Pharmacy') {
                return view('admin.pharmacy.pharmacyCreate');
            }
            return $this->show($bussinussCategory);
        }
        return view('admin.pharmacy.index');
    }

    public function create()
    {
        return view('admin.pharmacy.create');
    }
    public function store(PharmacyRequest $request)
    {
        // dd($request->all());
        $user             = new User;
        $user->business_category = 'Pharmacy';
        $user->first_name = $request->get('first_name');
        $user->last_name  = $request->get('last_name');
        $user->email      = $request->get('email');
        $user->username   = $request->username ?? generateUsername($request->email);
        $user->phone      = $request->get('phone');
        $user->address    = $request->get('address');
        $user->status     = $request->get('userstatus');
        $user->password   = bcrypt($request->get('password'));
        $user->save();

        $role = Role::find(3);
        $user->assignRole($role->name);

        $pharmacy                  = new Pharmacy;
        $pharmacy->user_id         = $user->id;
        $pharmacy->name            = $request->name;
        $pharmacy->description     = $request->description;
        $pharmacy->lat             = $request->lat;
        $pharmacy->long            = $request->long;
        $pharmacy->opening_time    = date('H:i:s', strtotime($request->opening_time));
        $pharmacy->closing_time    = date('H:i:s', strtotime($request->closing_time));
        $pharmacy->address         = $request->pharmacyaddress;
        $pharmacy->current_status  = $request->current_status;
        $pharmacy->delivery_status = $request->delivery_status;
        $pharmacy->pickup_status   = $request->pickup_status;
        $pharmacy->status          = $request->status;
        if ($user->status == UserStatus::INACTIVE) {
            $pharmacy->status = PharmacyStatus::INACTIVE;
        }
        $pharmacy->applied = false;
        $pharmacy->save();

        
        //Store Image
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $pharmacy->addMediaFromRequest('image')->toMediaCollection('pharmacy');
        }
        if ($request->hasFile('pharmacy_logo') && $request->file('pharmacy_logo')->isValid()) {
            $pharmacy->addMediaFromRequest('pharmacy_logo')->toMediaCollection('pharmacy_logo');
        }
        return redirect(route('admin.index.pharmacy'))->withSuccess('The Data Inserted Successfully');
    }
    public function edit($id)
    {
        $this->data['pharmacy']          = Pharmacy::pharmacyowner()->findOrFail($id);
        return view('admin.pharmacy.edit', $this->data);
    }
     public function update(PharmacyRequest $request, Pharmacy $pharmacy)
    {
        dd($request->all(), $pharmacy);
        if (!blank($pharmacy->user)) {
            $user = $pharmacy->user;
            $user->first_name = $request->get('first_name');
            $user->last_name  = $request->get('last_name');
            $user->email      = $request->get('email');
            $user->username   = $request->username ?? generateUsername($request->email);
            $user->phone      = $request->get('phone');
            $user->address    = $request->get('address');
            $user->status     = $request->get('userstatus');

            if (!blank($request->get('password')) && (strlen($request->get('password')) >= 4)) {
                $user->password = bcrypt($request->get('password'));
            }

            $user->save();

            $role = Role::find(3);
            $user->assignRole($role->name);

            $pharmacy->user_id         = $user->id;
            $pharmacy->name            = $request->name;
            $pharmacy->description     = $request->description;
            $pharmacy->lat             = $request->lat;
            $pharmacy->long            = $request->long;
            $pharmacy->opening_time    = date('H:i:s', strtotime($request->opening_time));
            $pharmacy->closing_time    = date('H:i:s', strtotime($request->closing_time));
            $pharmacy->address         = $request->pharmacyaddress;
            $pharmacy->current_status  = $request->current_status;
            $pharmacy->delivery_status = $request->delivery_status;
            $pharmacy->pickup_status   = $request->pickup_status;
            $pharmacy->status          = $request->status;
            if ($user->status == UserStatus::INACTIVE) {
                $pharmacy->status = PharmacyStatus::INACTIVE;
            }
            $pharmacy->save();


            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                $this->deleteMedia('pharmacy', $pharmacy->id);
                $pharmacy->addMediaFromRequest('image')->toMediaCollection('pharmacy');
            }

            if ($request->hasFile('pharmacy_logo') && $request->file('pharmacy_logo')->isValid()) {
                $this->deleteMedia('pharmacy_logo', $pharmacy->id);
                $pharmacy->addMediaFromRequest('pharmacy_logo')->toMediaCollection('pharmacy_logo');
            }

            return redirect(route('admin.manage-pharmacy.index'))->withSuccess('The data updated successfully.');
            
        }
        return redirect(route('admin.manage-pharmacy.index'))->withError('The user not found.');
    }
    public function getPharmacy(Request $request)
    {
        if (request()->ajax()) {

            $queryArray = [];
            if (!empty($request->status) && (int) $request->status) {
                $queryArray['status'] = $request->status;
            }

            if (!empty($request->applied)) {
                $queryArray['applied'] = $request->applied;
            }

            if (!blank($queryArray)) {
                $restaurants = Pharmacy::where($queryArray)->pharmacyowner()->descending()->select();
            } else {
                $restaurants = Pharmacy::pharmacyowner()->descending()->select();
            }
            // dd($restaurants->get());
            $i = 0;
            return Datatables::of($restaurants)
                ->addColumn('action', function ($restaurant) {
                    $button_array   = [];
                    $button_array['view']   = ['route' => route('admin.manage-pharmacy.show', $restaurant),'permission' => 'manage-pharmacy_show'];
                    $button_array['edit']   = ['route' => route('admin.manage-pharmacy.edit', $restaurant),'permission' => 'manage-pharmacy_edit'];
                    // $button_array['delete'] = ['route' => route('admin.manage-pharmacy.destroy', $restaurant),'permission' => 'manage-pharmacy_delete'];
                    
                    return action_button($button_array);
                })
                ->editColumn('user_id', function ($restaurant) {
                    return Str::limit($restaurant->user->name ?? null, 20);
                })
                ->editColumn('status', function ($restaurant) {
                    return $restaurant->statusName;
                })
                ->editColumn('waiter_status', function ($restaurant) {
                    return $restaurant->waiterStatusName;
                })
                ->rawColumns(['action', 'status', 'waiter_status'])
                ->make(true);
        }
    }

    public function managePharmacy(Request $request){
        return $this->getPharmacyProduct($request);
    }
    
    
    private function getPharmacyProduct($request)
    {
        if (request()->ajax()) {
            $queryArray = [];
            
            if(!auth()->user()->myrole == UserRole::ADMIN ){
                $queryArray['status'] = Status::ACTIVE;
            }

            if ((int) $request->status) {
                $queryArray['status'] = $request->status;
            }
            if ((int) $request->requested) {
                $queryArray['requested'] = $request->requested;
            }

            $pharmacyProduct = PharmacyProduct::where('user_id',auth()->user()->id)->where($queryArray)->latest()->get();
            return Datatables::of($pharmacyProduct)
                ->addColumn('action', function ($pharmacy) {
                    $button_array           = [];
                    $button_array['edit']   = ['route' => route('admin.edit.pharmacy', $pharmacy),'permission' => 'manage-pharmacy_edit'];
                    //$button_array['delete'] = ['route' => route('admin.category.destroy', $pharmacy),'permission' => 'manage-pharmacy_delete'];
                    
                    return action_button($button_array);
                })
                ->editColumn('status', function ($pharmacy) {
                    if($pharmacy->status==5)
                    {
                        $checked='checked';
                    }else{
                        $checked='';
                    }
                    return '<label class="switch">
                                <input type="checkbox" class="status-toggle" onclick="changeStatus(this)" data-indexUrl="'.route('admin.index.pharmacy').'" data-url="'.route('admin.change.status.pharmacy').'" data-id="'.$pharmacy->id.'" '.$checked.'>
                                <span class="slider round"></span>
                            </label>';
                    // return $pharmacy->statusName;
                })
                ->editColumn('created_by', function ($pharmacy) {
                    return optional($pharmacy->creator)->name;
                })
                ->rawColumns(['action'])

                ->escapeColumns([])
                ->make(true);

        }
        return view('admin.pharmacy.index');
    }
    
    public function addPharmacy(){
        return view('admin.pharmacy.create');
    }
    
    public function storePharmacy(Request $request){
        $request->validate([
            'product_name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'unit' => 'required|string|max:50',
            'quantity' => 'required|integer',
            'status' => 'required',
            'product_img' => 'required|array',
            'product_img.*' => 'mimes:jpg,jpeg,png,webp|max:5120'
        ],
        [
            'product_img.required' => 'Please upload at least one file.',
            'product_img.*.mimes' => 'The product image must be a file of type: jpg,jpeg,png,webp,size: 5MB.',
        ]
        );
        
        $filePaths = [];
        if ($request->hasFile('product_img')) {
            foreach ($request->file('product_img') as $file) {
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('pharmacy-images'), $fileName);
                $filePaths[] = 'pharmacy-images/' . $fileName;
            }
        }
        
        $product = new PharmacyProduct();
        $product->user_id = auth()->user()->id;
        $product->product_category = auth()->user()->business_category;
        $product->product_name = $request->product_name;
        $product->price = $request->price;
        $product->unit = $request->unit;
        $product->quantity = $request->quantity;
        $product->status = $request->status;
        $product->description = $request->description;
        $product->product_img = json_encode($filePaths);
        $product->save();
    
        return redirect()->route('admin.index.pharmacy')->with('success', 'Product Added Successfully');
    }
    
    public function editPharmacy($id)
    {
        $product = PharmacyProduct::findOrFail($id);
        return view('admin.pharmacy.edit', compact('product'));
    }
    
    public function updatePharmacy(Request $request, $id)
    {
        $product = PharmacyProduct::findOrFail($id);
    
        $request->validate([
            'product_name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'unit' => 'required|string|max:50',
            'quantity' => 'required|integer',
            'status' => 'required',
            'product_img.*' => 'mimes:jpg,jpeg,png,webp|max:5120'
        ],[
            'product_img.*.mimes' => 'The product image must be a file of type: jpg,jpeg,png,webp,size: 5MB.',
        ]);
        // $oldImages = json_decode($product->product_img, true) ?? [];
        
        $oldImages = is_array($product->product_img) 
        ? $product->product_img 
        : json_decode($product->product_img, true);
        
        if ($request->removed_images) {
            $removedImages = json_decode($request->removed_images, true);
    
            foreach ($removedImages as $img) {
                if (file_exists(public_path($img))) {
                    unlink(public_path($img));
                }
                $oldImages = array_diff($oldImages, [$img]);
            }
        }
        
        $newImages = [];
        if ($request->hasFile('product_img')) {
            foreach ($request->file('product_img') as $file) {
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('pharmacy-images'), $fileName);
                $newImages[] = 'pharmacy-images/' . $fileName;
            }
        }
        
        $finalImages = array_merge($oldImages, $newImages);
    
        $product->product_name = $request->product_name;
        $product->price = $request->price;
        $product->unit = $request->unit;
        $product->quantity = $request->quantity;
        $product->status = $request->status;
        $product->description = $request->description;
        $product->product_img = json_encode(array_values($finalImages));
        $product->save();
    
        return redirect()->route('admin.index.pharmacy')->with('success', 'Product Updated Successfully');
    }
    
    public function changeStatusPharmacy(Request $request)
    {
        $pharmacy     = PharmacyProduct::find($request->id);
        if($pharmacy->status==Status::ACTIVE)
        {
            $status=Status::INACTIVE;
        }
        if($pharmacy->status==Status::INACTIVE){
            $status=Status::ACTIVE;
        }

        PharmacyProduct::where('id', $request->id)->update([
            'status' => $status,
        ]);
        return true;
    }
}
