<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Product;
use App\Enums\Status;
use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;

class ProductManager extends Component
{
    use WithFileUploads, WithPagination;

    // ─── List / Filter State ───────────────────────────────────────────────────
    public $statusFilter    = '';
    public $requestedFilter = '';
    public $search          = '';

    // ─── Modal State ──────────────────────────────────────────────────────────
    public $showCreateModal = false;
    public $showEditModal   = false;
    public $editingId       = null;

    // ─── Form Fields ──────────────────────────────────────────────────────────
    public $product_name  = '';
    public $price         = '';
    public $unit          = '';
    public $quantity      = '';
    public $status        = '';
    public $description   = '';
    public $product_img   = [];   // new uploads (TemporaryUploadedFile[])

    // ─── Edit-only: existing images already on disk ───────────────────────────
    public $existingImages  = [];  // paths currently shown
    public $removedImages   = [];  // paths the user clicked ×

    // ─── Listeners ────────────────────────────────────────────────────────────
    protected $listeners = ['descriptionUpdated'];

    // ─── Validation Rules ─────────────────────────────────────────────────────
    protected function rules(): array
    {
        $imgRule = $this->editingId
            ? 'nullable|array'
            : 'required|array|min:1';

        return [
            'product_name'    => 'required|string|max:255',
            'price'           => 'required|numeric',
            'unit'            => 'required|string|max:50',
            'quantity'        => 'required|integer',
            'status'          => 'required',
            'description'     => 'nullable|string',
            'product_img'     => $imgRule,
            'product_img.*'   => 'nullable|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    protected $messages = [
        'product_img.required'   => 'Please upload at least one image.',
        'product_img.*.mimes'    => 'Each image must be jpg, jpeg, png, or webp (max 5 MB).',
        'product_img.*.max'      => 'Each image must not exceed 5 MB.',
    ];

    // ─── Lifecycle ────────────────────────────────────────────────────────────
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRequestedFilter(): void
    {
        $this->resetPage();
    }

    // ─── CKEditor bridge ──────────────────────────────────────────────────────
    public function descriptionUpdated(string $value): void
    {
        $this->description = $value;
    }

    // ─── CREATE ───────────────────────────────────────────────────────────────
    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function store(): void
    {
        $this->validate();

        $filePaths = $this->uploadImages('product-images');

        Product::create([
            'user_id'          => Auth::id(),
            'product_category' => strtolower(Auth::user()->business_category),
            'product_name'     => $this->product_name,
            'price'            => $this->price,
            'unit'             => $this->unit,
            'quantity'         => $this->quantity,
            'status'           => $this->status,
            'description'      => $this->description,
            'product_img'      => json_encode($filePaths),
        ]);

        $this->showCreateModal = false;
        $this->resetForm();
        session()->flash('success', 'Product added successfully.');
    }

    // ─── EDIT ─────────────────────────────────────────────────────────────────
    public function openEditModal(int $id): void
    {
        $product = Product::findOrFail($id);

        $this->editingId     = $id;
        $this->product_name  = $product->product_name;
        $this->price         = $product->price;
        $this->unit          = $product->unit;
        $this->quantity      = $product->quantity;
        $this->status        = $product->status;
        $this->description   = $product->description ?? '';
        $this->existingImages = is_array($product->product_img)
            ? $product->product_img
            : (json_decode($product->product_img, true) ?? []);
        $this->removedImages = [];
        $this->product_img   = [];

        $this->showEditModal = true;
    }

    public function removeExistingImage(string $path): void
    {
        $this->removedImages[]  = $path;
        $this->existingImages   = array_values(
            array_filter($this->existingImages, fn($p) => $p !== $path)
        );
    }

    public function update(): void
    {
        $this->validate();

        $product = Product::findOrFail($this->editingId);

        // Delete removed files from disk
        foreach ($this->removedImages as $img) {
            $abs = public_path($img);
            if (file_exists($abs)) {
                unlink($abs);
            }
        }

        $newImages   = $this->uploadImages('product-images');
        $finalImages = array_values(array_merge($this->existingImages, $newImages));

        $product->update([
            'product_name' => $this->product_name,
            'price'        => $this->price,
            'unit'         => $this->unit,
            'quantity'     => $this->quantity,
            'status'       => $this->status,
            'description'  => $this->description,
            'product_img'  => json_encode($finalImages),
        ]);

        $this->showEditModal = false;
        $this->resetForm();
        session()->flash('success', 'Product updated successfully.');
    }

    // ─── STATUS TOGGLE ────────────────────────────────────────────────────────
    public function toggleStatus(int $id): void
    {
        $product = Product::findOrFail($id);

        $product->update([
            'status' => $product->status == Status::ACTIVE
                ? Status::INACTIVE
                : Status::ACTIVE,
        ]);
    }

    // ─── HELPERS ──────────────────────────────────────────────────────────────
    private function uploadImages(string $folder): array
    {
        $paths = [];
        foreach ($this->product_img as $file) {
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path($folder), $fileName);
            $paths[] = $folder . '/' . $fileName;
        }
        return $paths;
    }

    private function resetForm(): void
    {
        $this->reset([
            'product_name', 'price', 'unit', 'quantity',
            'status', 'description', 'product_img',
            'existingImages', 'removedImages', 'editingId',
        ]);
        $this->resetValidation();
    }

    // ─── RENDER ───────────────────────────────────────────────────────────────
    public function render()
    {
        $user             = Auth::user();
        $businessCategory = strtolower($user->business_category ?? 'product');

        $query = Product::query();

        if ($user->myrole != UserRole::ADMIN) {
            $query->where('user_id', $user->id)
                  ->where('product_category', $businessCategory)
                  ->where('status', Status::ACTIVE);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->requestedFilter !== '') {
            $query->where('requested', $this->requestedFilter);
        }

        if ($this->search !== '') {
            $query->where('product_name', 'like', '%' . $this->search . '%');
        }

        $products = $query->latest()->paginate(10);

        return view('livewire.admin.product-manager', [
            'products'         => $products,
            'businessCategory' => $businessCategory,
            'statuses'         => trans('statuses'),
        ])->extends('admin.app')
          ->section('content');
    }
}