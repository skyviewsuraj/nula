<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Services\DepositService;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Role;
use Yajra\Datatables\Datatables;

/**
 * BaseShopController
 *
 * Pharmacy, Grocery aur Florist teeno ke liye common logic yahan hai.
 * Child controller sirf ye properties/methods define karta hai:
 *
 *  protected string $modelClass        → Model class (Pharmacy::class etc.)
 *  protected string $statusClass       → Status enum (PharmacyStatus::class etc.)
 *  protected string $permission        → Permission prefix ('manage-pharmacy' etc.)
 *  protected string $routePrefix       → Route prefix ('admin.pharmacies' etc.)
 *  protected string $viewPrefix        → View prefix ('admin.pharmacy' etc.)
 *  protected string $mediaCollection   → Main image collection name ('pharmacy' etc.)
 *  protected string $logoCollection    → Logo collection name ('pharmacy_logo' etc.)
 *  protected string $businessCategory  → User ka business_category field value
 *  protected int    $ownerRole         → Role ID jo owner ko assign hota hai
 *  protected string $scopeMethod       → Model scope method name ('pharmacyowner' etc.)
 *  protected string $siteTitle         → Page title
 *
 *  protected function fillModel($model, Request $request)  → Model specific fields fill karo
 *  protected function getAdminRequest()                    → Admin FormRequest class name
 *  protected function getOwnerRequest()                    → Owner FormRequest class name
 */
abstract class BaseShopController extends Controller
{
    // Child class in properties ko define karega
    protected string $modelClass;
    protected string $statusClass;
    protected string $permission;
    protected string $routePrefix;
    protected string $viewPrefix;
    protected string $mediaCollection;
    protected string $logoCollection;
    protected string $businessCategory;
    protected int    $ownerRole        = 3;
    protected string $scopeMethod      = 'pharmacyowner'; 
    protected string $siteTitle        = 'Shop';

    public function __construct()
    {
        $this->data['siteTitle'] = $this->siteTitle;
        $this->middleware('auth');
        $this->middleware(["permission:{$this->permission}"])->only('index');
        $this->middleware(["permission:{$this->permission}_create"])->only('create', 'store');
        $this->middleware(["permission:{$this->permission}_edit"])->only('edit', 'update', 'show');
        $this->middleware(["permission:{$this->permission}_delete"])->only('destroy');
    }

    // -------------------------------------------------------------------------
    // ADMIN FLOW
    // -------------------------------------------------------------------------

    public function index()
    {
        if (auth()->user()->myrole == $this->ownerRole) {
            $model = auth()->user()->{$this->getRelationName()};
            $shopId = $model->id ?? 0;
            return $shopId === 0
                ? view("{$this->viewPrefix}.ownerCreate", $this->data)
                : $this->show($shopId);
        }
        // dd($this->data);
        return view("{$this->viewPrefix}.index", $this->data);
    }

    public function create()
    {
        return view("{$this->viewPrefix}.create");
    }

    public function store(Request $request)
    {
        $request = app($this->getAdminRequest());

        // 1. User banao
        $user = $this->createUser($request);
        $user->assignRole(Role::find($this->ownerRole)->name);

        // 2. Model banao
        $model = $this->fillModel(new $this->modelClass(), $request);
        $model->user_id = $user->id;
        $model->status  = $this->resolveStatus($user, $request->status);
        $model->applied = false;
        $model->save();

        // 3. Media save karo
        $this->syncMedia($model, $request);

        // 4. Deposit adjust karo
        $depositService = $this->adjustDeposit($user->id, $request);

        return $depositService->status
            ? redirect(route("{$this->routePrefix}.index"))->withSuccess('The data inserted successfully.')
            : redirect(route("{$this->routePrefix}.index"))->withError($depositService->message);
    }

    public function edit($id)
    {
        $this->data['shop'] = $this->modelClass::{$this->scopeMethod}()->findOrFail($id);
        return view("{$this->viewPrefix}.edit", $this->data);
    }

    public function update(Request $request, $id)
    {
        $model = $this->modelClass::{$this->scopeMethod}()->findOrFail($id);
        $user  = $model->user;

        if (blank($user)) {
            return redirect(route("{$this->routePrefix}.index"))->withError('The user not found.');
        }

        $depositService = $this->adjustDeposit($user->id, $request);
        if (!$depositService->status) {
            return redirect(route("{$this->routePrefix}.index"))->withError($depositService->message);
        }

        $this->updateUser($user, $request);
        $user->assignRole(Role::find($this->ownerRole)->name);

        $model         = $this->fillModel($model, $request);
        $model->status = $this->resolveStatus($user, $request->status);
        $model->save();

        $this->syncMedia($model, $request, true);

        return redirect(route("{$this->routePrefix}.index"))->withSuccess('The data updated successfully.');
    }

    public function show($id)
    {
        $model = $this->modelClass::{$this->scopeMethod}()->findOrFail($id);

        if (blank($model->user)) {
            return redirect(route("{$this->routePrefix}.index"))->withError('The user not found.');
        }

        $this->data['shop'] = $model;
        $this->data['user'] = $model->user;

        return view("{$this->viewPrefix}.show", $this->data);
    }

    public function destroy($id)
    {
        $this->modelClass::{$this->scopeMethod}()->findOrFail($id)->delete();
        return redirect(route("{$this->routePrefix}.index"))->withSuccess('The data deleted successfully.');
    }

    public function getData(Request $request)
    {
        // dd($request->all());
        if (!request()->ajax()) return;

        $query = $this->modelClass::{$this->scopeMethod}()->descending();
        if (!empty($request->status) && (int) $request->status) {
            $query->where('status', $request->status);
        }
        if (!empty($request->applied)) {
            $query->where('applied', $request->applied);
        }
        return Datatables::of($query->select())
            ->addColumn('action', function ($model) {
                return action_button([
                    'view' => ['route' => route("{$this->routePrefix}.show", $model), 'permission' => "{$this->permission}_edit"],
                    'edit' => ['route' => route("{$this->routePrefix}.edit",  $model), 'permission' => "{$this->permission}_edit"],
                ]);
            })
            ->editColumn('user_id', fn($m) => Str::limit($m->user->name ?? null, 20))
            ->editColumn('status',  fn($m) => $m->statusName)
            ->rawColumns(['action', 'status'])
            ->make(true);
    }

    // -------------------------------------------------------------------------
    // OWNER FLOW
    // -------------------------------------------------------------------------

    public function ownerCreate()
    {
        return view("{$this->viewPrefix}.ownerCreate", $this->data);
    }

    public function ownerStore(Request $request)
    {
        $request = app($this->getOwnerRequest());
        $model          = $this->fillModel(new $this->modelClass(), $request);
        $model->user_id = auth()->id();
        $model->status  = $this->statusClass::INACTIVE;
        $model->applied = true;
        $model->save();

        $this->syncMedia($model, $request);

        return redirect(route("{$this->routePrefix}.index"))->withSuccess('The data inserted successfully.');
    }

    public function ownerEdit($id)
    {
        $this->data['shop'] = $this->modelClass::{$this->scopeMethod}()->findOrFail($id);
        return view("{$this->viewPrefix}.ownerEdit", $this->data);
    }

    public function ownerUpdate(Request $request, $id)
    {
        $model          = $this->modelClass::{$this->scopeMethod}()->findOrFail($id);
        $model          = $this->fillModel($model, $request);
        $model->applied = true;
        $model->save();

        $this->syncMedia($model, $request, true);

        return redirect(route("{$this->routePrefix}.index"))->withSuccess('The data updated successfully.');
    }

    // -------------------------------------------------------------------------
    // PRIVATE HELPERS
    // -------------------------------------------------------------------------

    private function createUser(Request $request): User
    {
        $user                    = new User();
        $user->business_category = $this->businessCategory;
        $user->first_name        = $request->first_name;
        $user->last_name         = $request->last_name;
        $user->email             = $request->email;
        $user->username          = $request->username ?? generateUsername($request->email);
        $user->phone             = $request->phone;
        $user->address           = $request->address;
        $user->status            = $request->userstatus;
        $user->password          = bcrypt($request->password);
        $user->save();

        return $user;
    }

    private function updateUser(User $user, Request $request): void
    {
        $user->first_name = $request->first_name;
        $user->last_name  = $request->last_name;
        $user->email      = $request->email;
        $user->username   = $request->username ?? generateUsername($request->email);
        $user->phone      = $request->phone;
        $user->address    = $request->address;
        $user->status     = $request->userstatus;

        if (!blank($request->password) && strlen($request->password) >= 4) {
            $user->password = bcrypt($request->password);
        }

        $user->save();
    }

    protected function syncMedia($model, Request $request, bool $deleteOld = false): void
    {
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            if ($deleteOld) $this->deleteMediaRecord($this->mediaCollection, $model->id);
            $model->addMediaFromRequest('image')->toMediaCollection($this->mediaCollection);
        }

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            if ($deleteOld) $this->deleteMediaRecord($this->logoCollection, $model->id);
            $model->addMediaFromRequest('logo')->toMediaCollection($this->logoCollection);
        }
    }

    public function deleteMediaRecord(string $collection, int $modelId): void
    {
        Media::where([
            'collection_name' => $collection,
            'model_id'        => $modelId,
            'model_type'      => $this->modelClass,
        ])->first()?->delete();
    }

    private function resolveStatus(User $user, $requestedStatus)
    {
        // Agar user inactive hai to shop bhi inactive
        if ($user->status == UserStatus::INACTIVE) {
            return $this->statusClass::INACTIVE;
        }
        return $requestedStatus;
    }

    private function adjustDeposit(int $userId, Request $request)
    {
        $depositAmount = $request->deposit_amount ?? 0;
        $limitAmount   = $request->limit_amount   ?? 0;
        return app(DepositService::class)->depositAdjust($userId, $depositAmount, $limitAmount);
    }

    private function getRelationName(): string
    {
        // Model class se relation name nikalo: App\Models\Pharmacy → pharmacy
        return Str::camel(class_basename($this->modelClass));
    }

    // Child class ye method implement karega — model-specific fields fill karne ke liye
    abstract protected function fillModel($model, Request $request);

    // Child class in methods se Request class name return karega
    abstract protected function getAdminRequest(): string;
    abstract protected function getOwnerRequest(): string;
}