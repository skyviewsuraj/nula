<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryStatus;
use App\Enums\Status;
use App\Http\Controllers\BackendController;
use App\Http\Requests\CuisineRequest;
use App\Models\Category;
use App\Models\Cuisine;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\Datatables\Datatables;

class CuisineController extends BackendController
{

    /**
     * Category Controller constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->data['siteTitle'] = 'Cuisines';

        $this->middleware(['permission:cuisine'])->only('index');
        $this->middleware(['permission:cuisine_create'])->only('create', 'store');
        $this->middleware(['permission:cuisine_edit'])->only('edit', 'update');
        $this->middleware(['permission:cuisine_delete'])->only('destroy');

    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        return $this->getCuisine($request);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.cuisine.create');
    }

    /**
     * @param CuisineRequest $request
     * @return mixed
     */
    public function store(CuisineRequest $request)
    {
        $cuisine              = new Cuisine;
        $cuisine->name        = $request->name;
        $cuisine->description = $request->description;
        $cuisine->parent_id   = 0;
        $cuisine->depth       = 0;
        $cuisine->left        = 0;
        $cuisine->right       = 0;
        $cuisine->status      = $request->status;
        $cuisine->save();

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $cuisine->addMediaFromRequest('image')->toMediaCollection('cuisines');
        }

        return redirect(route('admin.cuisine.index'))->withSuccess('The data inserted successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $this->data['cuisine'] = Cuisine::owner()->findOrFail($id);
        return view('admin.cuisine.edit', $this->data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(CuisineRequest $request, $id)
    {
        $cuisine              = Cuisine::owner()->findOrFail($id);

        $cuisine->name        = $request->name;
        $cuisine->description = $request->description;
        $cuisine->parent_id   = 0;
        $cuisine->depth       = 0;
        $cuisine->left        = 0;
        $cuisine->right       = 0;
        $cuisine->save();

        if ($request->hasFile('image') && $request->file('image')->isValid()) {

            // $cuisine->media()->delete($id);

            $cuisine->deleteMedia('cuisines', $cuisine->id);

            $cuisine->addMediaFromRequest('image')->toMediaCollection('cuisines');
        }

        return redirect(route('admin.cuisine.index'))->withSuccess('The data updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Cuisine::owner()->findOrFail($id)->delete();
        return redirect(route('admin.cuisine.index'))->withSuccess('The data deleted successfully.');
    }

    private function getCuisine($request)
    {
        if (request()->ajax()) {
            $queryArray = [];
            if ((int) $request->status) {
                $queryArray['status'] = $request->status;
            }
            if ((int) $request->requested) {
                $queryArray['requested'] = $request->requested;
            }

            $cuisines = Cuisine::where($queryArray)->descending()->get();

            $i = 0;
            return Datatables::of($cuisines)
                ->addColumn('action', function ($cuisine) {
                    
                    $button_array   = [];
                    $button_array['edit']   = ['route' => route('admin.cuisine.edit', $cuisine),'permission' => 'category_edit'];
                    // $button_array['delete'] = ['route' => route('admin.cuisine.destroy', $cuisine),'permission' => 'category_delete'];
                    
                    return action_button($button_array);
                })
                ->editColumn('status', function ($cuisine) {
                    if($cuisine->status == 5){
                        $checked = 'checked';
                    }else{
                        $checked = '';
                    }
                    return '<label class="switch">
                                <input type="checkbox" class="status-toggle" onclick="changeCuisineStatus(this)" data-indexUrl="'.route('admin.cuisine.index').'" data-url="'.route('admin.cuisine-change.status').'" data-id="'.$cuisine->id.'" '.$checked.'>
                                <span class="slider round"></span>
                            </label>';
                    // return $cuisine->statusName;
                })
                ->editColumn('created_by', function ($cuisine) {
                    return optional($cuisine->creator)->name;
                })
                ->rawColumns(['status','action'])
                ->make(true);
        }
        return view('admin.cuisine.index');
    }
    
    public function cuisineChangeStatus(Request $request)
    {
        $cuisine = Cuisine::find($request->id);
        if ($cuisine->status == Status::ACTIVE) {
            $status = Status::INACTIVE;
        }
        if ($cuisine->status == Status::INACTIVE) {
            $status = Status::ACTIVE;
        }

        Cuisine::where('id', $request->id)->update([
            'status' => $status,
        ]);
        return true;
    }
}
