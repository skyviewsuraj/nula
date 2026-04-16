<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Status;
use App\Enums\UserRole;
use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Enums\CategoryStatus;
use Yajra\Datatables\Datatables;
use App\Http\Requests\CategoryRequest;
use App\Http\Controllers\BackendController;

class CategoryController extends BackendController
{


    public function __construct()
    {
        parent::__construct();
        $this->data['siteTitle'] = 'Categories';

        $this->middleware(['permission:category'])->only('index');
        $this->middleware(['permission:category_create'])->only('create', 'store');
        $this->middleware(['permission:category_edit'])->only('edit', 'update');
        $this->middleware(['permission:category_delete'])->only('destroy');

    }

    public function index(Request $request)
    {
        return $this->getCategory($request);
    }


    public function create()
    {
        return view('admin.category.create');
    }


    public function store(CategoryRequest $request)
    {
        $category              = new Category;
        $category->name        = $request->name;
        $category->description = $request->description;
        $category->parent_id   = 0;
        $category->depth       = 0;
        $category->left        = 0;
        $category->right       = 0;
        $category->status      = $request->status ? $request->status : Status::INACTIVE;
        $category->save();

        //Store Image Media Libraty Spati
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $category->addMediaFromRequest('image')->toMediaCollection('categories');
        }

        return redirect(route('admin.category.index'))->withSuccess('The data inserted successfully.');
    }


    public function edit($id)
    {
        // ****************New Method**************
        $categoryOwnerCheck = Category::owner()->where('id', $id)->first();
        if (!$categoryOwnerCheck) {
            return redirect()->back()->with('error', 'You are not the owner of this category.');
        }
        $this->data['category'] = $categoryOwnerCheck;
        return view('admin.category.edit', $this->data);
        // ****************New Method End**************

        // ***********Old Method*******************
        // $this->data['category'] = Category::owner()->findOrFail($id);
        // return view('admin.category.edit', $this->data);
    }


    public function update(CategoryRequest $request, $id)
    {
        $category              = Category::owner()->findOrFail($id);
        $category->name        = $request->name;
        $category->description = $request->description;
        $category->parent_id   = 0;
        $category->depth       = 0;
        $category->left        = 0;
        $category->right       = 0;
        $category->save();

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $category->media()->delete($id);
            $category->addMediaFromRequest('image')->toMediaCollection('categories');
        }

        return redirect(route('admin.category.index'))->withSuccess('The data updated successfully.');
    }


    public function destroy($id)
    {
        // ****************New Method**************
        $categoryOwnerCheck = Category::owner()->where('id', $id)->first();
        if (!$categoryOwnerCheck) {
            return redirect()->back()->with('error', 'You are not the owner of this category.');
        }
        $categoryOwnerCheck->delete();
        return redirect(route('admin.category.index'))->withSuccess('The data deleted successfully.');
        // ****************New Method End**************

        // ***********Old Method*******************
        // Category::owner()->findOrFail($id)->delete();
        // return redirect(route('admin.category.index'))->withSuccess('The data deleted successfully.');
    }

    private function getCategory($request)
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

            $categories = Category::where($queryArray)->descending()->get();
            return Datatables::of($categories)
                ->addColumn('action', function ($category) {
                    $button_array           = [];
                    $button_array['edit']   = ['route' => route('admin.category.edit', $category),'permission' => 'category_edit'];
                    //$button_array['delete'] = ['route' => route('admin.category.destroy', $category),'permission' => 'category_delete'];
                    
                    return action_button($button_array);
                })
                ->editColumn('status', function ($category) {
                    if($category->status==5)
                    {
                        $checked='checked';
                    }else{
                        $checked='';
                    }
                    return '<label class="switch">
                                <input type="checkbox" class="status-toggle" onclick="changeStatus(this)" data-indexUrl="'.route('admin.category.index').'" data-url="'.route('admin.change.status').'" data-id="'.$category->id.'" '.$checked.'>
                                <span class="slider round"></span>
                            </label>';
                    // return $category->statusName;
                })
                ->editColumn('created_by', function ($category) {
                    return optional($category->creator)->name;
                })
                ->rawColumns(['action'])

                ->escapeColumns([])
                ->make(true);

        }
        return view('admin.category.index');
    }
    
    public function changeStatus(Request $request)
    {
        $category              = Category::find($request->id);
        if($category->status==Status::ACTIVE)
        {
            $status=Status::INACTIVE;
        }
        if($category->status==Status::INACTIVE){
            $status=Status::ACTIVE;
        }

        Category::where('id', $request->id)->update([
            'status' => $status,
        ]);
        return true;
    }
}
