<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Enums\Status;
use App\Enums\UserRole;
use Yajra\Datatables\Datatables;

class ProductController extends Controller
{
    
    public function index(Request $request){
        // dd($request->all());
        return $this->getProduct($request);
    }
    
    private function getProduct($request)
    {
        $businessCategory = strtolower(auth()->user()->business_category);

        if (request()->ajax()) {
            $query = Product::query();

            // Business category filter
            // $query->where('product_category', $businessCategory);

            // If NOT admin → only own products
            if (auth()->user()->myrole != UserRole::ADMIN) {
                $query->where('user_id', auth()->user()->id);
                $query->where('product_category', $businessCategory);
                $query->where('status', Status::ACTIVE);
            }

            // Filters from request
            if ((int) $request->status) {
                $query->where('status', $request->status);
            }

            if ((int) $request->requested) {
                $query->where('requested', $request->requested);
            }

            $product = $query->latest()->get();

            return Datatables::of($product)
                ->addColumn('action', function ($product) use ($businessCategory) {
                    $button_array = [];
                    $button_array['edit'] = [
                        'route' => route('admin.products.edit', $product),
                        'permission' => 'manage-products_edit'
                    ];

                    return action_button($button_array);
                })
                ->editColumn('status', function ($product) {
                    $checked = $product->status == 5 ? 'checked' : '';

                    return '<label class="switch">
                                <input type="checkbox" class="status-toggle" onclick="changeStatus(this)" 
                                data-indexUrl="'.route('admin.products.index').'" 
                                data-url="'.route('admin.change.status.products').'" 
                                data-id="'.$product->id.'" '.$checked.'>
                                <span class="slider round"></span>
                            </label>';
                })
                ->editColumn('created_by', function ($product) {
                    return optional($product->creator)->name;
                })
                ->rawColumns(['action', 'status']) 
                ->escapeColumns([])
                ->make(true);
        }

        return view('admin.product.index');
    }
    private function getProductx($request)
    {
        $businessCategory = strtolower(auth()->user()->business_category);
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
            $product = Product::where('product_category',$businessCategory)->where('user_id',auth()->user()->id)->where($queryArray)->latest()->get();
            return Datatables::of($product)
                ->addColumn('action', function ($product) use ($businessCategory) {
                    $button_array           = [];
                    $button_array['edit']   = ['route' => route('admin.products.edit', $product),'permission' => 'manage-products_edit'];
                    //$button_array['delete'] = ['route' => route('admin.products.delete', $product),'permission' => 'manage-products_create_delete'];
                    
                    return action_button($button_array);
                })
                ->editColumn('status', function ($product) {
                    if($product->status==5)
                    {
                        $checked='checked';
                    }else{
                        $checked='';
                    }
                    return '<label class="switch">
                                <input type="checkbox" class="status-toggle" onclick="changeStatus(this)" data-indexUrl="'.route('admin.products.index').'" data-url="'.route('admin.change.status.products').'" data-id="'.$product->id.'" '.$checked.'>
                                <span class="slider round"></span>
                            </label>';
                    // return $product->statusName;
                })
                ->editColumn('created_by', function ($product) {
                    return optional($product->creator)->name;
                })
                ->rawColumns(['action'])

                ->escapeColumns([])
                ->make(true);

        }
        return view('admin.product.index');
    }
    
    public function create(){
        return view('admin.product.create');
    }
    
    public function store(Request $request){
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
                $file->move(public_path('product-images'), $fileName);
                $filePaths[] = 'product-images/' . $fileName;
            }
        }
        
        $product = new Product();
        $product->user_id = auth()->user()->id;
        $product->product_category = strtolower(auth()->user()->business_category);
        $product->product_name = $request->product_name;
        $product->price = $request->price;
        $product->unit = $request->unit;
        $product->quantity = $request->quantity;
        $product->status = $request->status;
        $product->description = $request->description;
        $product->product_img = json_encode($filePaths);
        $product->save();
    
        return redirect()->route('admin.products.index')->with('success', 'Product Added Successfully');
    }
    
    public function edit($id)
    {
        $product = Product::findOrFail($id);
        return view('admin.product.edit', compact('product'));
    }
    
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
    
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
    
        return redirect()->route('admin.products.index')->with('success', 'Product Updated Successfully');
    }
    
    public function changeStatusProducts(Request $request)
    {
        $product     = Product::find($request->id);
        if($product->status==Status::ACTIVE)
        {
            $status=Status::INACTIVE;
        }
        if($product->status==Status::INACTIVE){
            $status=Status::ACTIVE;
        }

        Product::where('id', $request->id)->update([
            'status' => $status,
        ]);
        return true;
    }
}
