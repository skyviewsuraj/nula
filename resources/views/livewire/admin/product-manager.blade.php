{{-- resources/views/livewire/admin/product-manager.blade.php --}}

@push('css')
    <link rel="stylesheet" href="{{ asset('backend/lib/datatable/css/dataTables.tailwindcss.css') }}">
    <style>
        /* ── Toggle Switch ────────────────────────────────── */
        .switch { position:relative; display:inline-block; width:52px; height:28px; }
        .switch input { opacity:0; width:0; height:0; }
        .slider { position:absolute; cursor:pointer; inset:0; background:#ccc; transition:.3s; }
        .slider:before { position:absolute; content:""; height:20px; width:20px; left:4px; bottom:4px; background:#fff; transition:.3s; }
        input:checked + .slider { background:#2196F3; }
        input:checked + .slider:before { transform:translateX(24px); }
        .slider.round { border-radius:28px; }
        .slider.round:before { border-radius:50%; }

        /* ── Image Upload Drop-Zone ───────────────────────── */
        .drop-zone {
            border: 2px dashed #d1d5db;
            border-radius: 10px;
            padding: 32px 20px;
            text-align: center;
            background: #fafafa;
            cursor: pointer;
            transition: .2s;
        }
        .drop-zone.dragover { border-color:#3b82f6; background:rgba(59,130,246,.05); }
        .drop-zone i { font-size:36px; color:#f43f8e; margin-bottom:8px; }
        .preview-area { display:flex; flex-wrap:wrap; gap:10px; margin-top:14px; }
        .preview { position:relative; width:90px; height:90px; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden; background:#f3f4f6; }
        .preview img { width:100%; height:100%; object-fit:contain; }
        .preview .rm-btn {
            position:absolute; top:3px; right:3px;
            background:rgba(220,38,38,.85); color:#fff;
            border:none; border-radius:50%;
            width:20px; height:20px; font-size:13px;
            cursor:pointer; line-height:19px; text-align:center;
        }

        /* ── Modal Backdrop ──────────────────────────────── */
        .lw-modal-backdrop {
            position:fixed; inset:0; background:rgba(0,0,0,.45);
            display:flex; align-items:center; justify-content:center;
            z-index:1050; padding:16px;
        }
        .lw-modal {
            background:#fff; border-radius:12px;
            width:100%; max-width:760px;
            max-height:90vh; overflow-y:auto;
            box-shadow:0 20px 60px rgba(0,0,0,.2);
        }
        .lw-modal-header {
            display:flex; align-items:center; justify-content:space-between;
            padding:18px 24px; border-bottom:1px solid #e5e7eb;
        }
        .lw-modal-header h5 { margin:0; font-size:1.1rem; font-weight:600; }
        .lw-modal-header .close-btn {
            background:none; border:none; font-size:1.4rem;
            cursor:pointer; line-height:1; color:#6b7280;
        }
        .lw-modal-body { padding:24px; }
        .lw-modal-footer {
            padding:14px 24px; border-top:1px solid #e5e7eb;
            display:flex; justify-content:flex-end; gap:10px;
        }
    </style>
@endpush

<div>

    {{-- ── Flash Messages ──────────────────────────────────────── --}}
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="margin-bottom:16px;">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── Page Card ────────────────────────────────────────────── --}}
    <div class="row">
        <div class="col-12">
            <div class="custome-breadcrumb">
                {{ Breadcrumbs::render('product') }}
            </div>
        </div>

        <div class="col-12">
            <div class="db-card">

                {{-- Header --}}
                <div class="db-card-header border-none">
                    <h3 class="db-card-title">
                        {{ __('product.'.$businessCategory.'_details') }}
                    </h3>
                    <div class="db-card-filter" style="display:flex;align-items:center;gap:10px;">
                        {{-- Search --}}
                        <input
                            type="text"
                            wire:model.debounce.400ms="search"
                            placeholder="{{ __('product.product_name') }}…"
                            class="db-field-control"
                            style="max-width:200px;"
                        >

                        {{-- Status filter --}}
                        <select wire:model="statusFilter" class="db-field-control" style="max-width:140px;">
                            <option value="">— Status —</option>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>

                        {{-- Add button --}}
                        @can('manage-products_create')
                            <button
                                wire:click="openCreateModal"
                                class="db-btn h-[38px] text-white bg-primary"
                            >
                                <i class="fa-solid fa-circle-plus"></i>
                                <span>{{ __('product.add_'.$businessCategory) }}</span>
                            </button>
                        @endcan
                    </div>
                </div>

                {{-- Table --}}
                <div class="db-table-responsive">
                    <table class="db-table table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">#</th>
                                <th class="db-table-head-th">{{ __('product.product_name') }}</th>
                                <th class="db-table-head-th">{{ __('product.price') }}</th>
                                <th class="db-table-head-th">{{ __('product.unit') }}</th>
                                <th class="db-table-head-th">{{ __('product.quantity') }}</th>
                                <th class="db-table-head-th">{{ __('levels.description') }}</th>
                                <th class="db-table-head-th">{{ __('levels.status') }}</th>
                                <th class="db-table-head-th">{{ __('levels.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $i => $product)
                                <tr>
                                    <td>{{ $products->firstItem() + $i }}</td>
                                    <td>{{ $product->product_name }}</td>
                                    <td>{{ $product->price }}</td>
                                    <td>{{ $product->unit }}</td>
                                    <td>{{ $product->quantity }}</td>
                                    <td>
                                        {{ \Illuminate\Support\Str::limit(strip_tags($product->description), 50) }}
                                    </td>
                                    <td>
                                        <label class="switch">
                                            <input
                                                type="checkbox"
                                                wire:click="toggleStatus({{ $product->id }})"
                                                {{ $product->status == \App\Enums\Status::ACTIVE ? 'checked' : '' }}
                                            >
                                            <span class="slider round"></span>
                                        </label>
                                    </td>
                                    <td>
                                        @can('manage-products_edit')
                                            <button
                                                wire:click="openEditModal({{ $product->id }})"
                                                class="db-btn text-white bg-primary"
                                                style="padding:4px 10px;font-size:.8rem;"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align:center;padding:24px;color:#9ca3af;">
                                        No products found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div style="padding:16px;">
                    {{ $products->links() }}
                </div>

            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════════
         CREATE MODAL
    ═══════════════════════════════════════════════════════════════ --}}
    @if($showCreateModal)
        <div class="lw-modal-backdrop" wire:click.self="$set('showCreateModal', false)">
            <div class="lw-modal">
                <div class="lw-modal-header">
                    <h5>{{ __('product.add_'.$businessCategory) }}</h5>
                    <button class="close-btn" wire:click="$set('showCreateModal', false)">&times;</button>
                </div>
                <div class="lw-modal-body">
                    <form wire:submit.prevent="store" id="create-form">
                        @include('livewire.admin.partials.product-form', ['mode' => 'create'])
                    </form>
                </div>
                <div class="lw-modal-footer">
                    <button type="button" class="db-btn bg-gray-200" wire:click="$set('showCreateModal', false)">
                        Cancel
                    </button>
                    <button type="submit" form="create-form" class="db-btn text-white bg-primary">
                        <i class="fa-solid fa-circle-check"></i> Save
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ════════════════════════════════════════════════════════════
         EDIT MODAL
    ═══════════════════════════════════════════════════════════════ --}}
    @if($showEditModal)
        <div class="lw-modal-backdrop" wire:click.self="$set('showEditModal', false)">
            <div class="lw-modal">
                <div class="lw-modal-header">
                    <h5>Edit {{ ucfirst($businessCategory) }}</h5>
                    <button class="close-btn" wire:click="$set('showEditModal', false)">&times;</button>
                </div>
                <div class="lw-modal-body">
                    <form wire:submit.prevent="update" id="edit-form">
                        @include('livewire.admin.partials.product-form', ['mode' => 'edit'])
                    </form>
                </div>
                <div class="lw-modal-footer">
                    <button type="button" class="db-btn bg-gray-200" wire:click="$set('showEditModal', false)">
                        Cancel
                    </button>
                    <button type="submit" form="edit-form" class="db-btn text-white bg-primary">
                        <i class="fa-solid fa-circle-check"></i> Update
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

@push('js')
<script src="https://cdn.ckeditor.com/ckeditor5/36.0.1/classic/ckeditor.js"></script>
<script>
    // ── CKEditor init / destroy on Livewire navigation ──────────
    let ckEditorInstance = null;

    function initCKEditor() {
        const el = document.getElementById('editor');
        if (!el || ckEditorInstance) return;

        ClassicEditor.create(el)
            .then(editor => {
                ckEditorInstance = editor;
                editor.ui.view.editable.element.style.height  = '130px';
                editor.ui.view.editable.element.style.overflow = 'auto';

                editor.model.document.on('change:data', () => {
                    @this.call('descriptionUpdated', editor.getData());
                });

                // Seed existing value (edit mode)
                const existing = el.dataset.value;
                if (existing) editor.setData(existing);
            })
            .catch(console.error);
    }

    function destroyCKEditor() {
        if (ckEditorInstance) {
            ckEditorInstance.destroy().then(() => { ckEditorInstance = null; });
        }
    }

    document.addEventListener('livewire:load', initCKEditor);
    document.addEventListener('livewire:update', () => {
        destroyCKEditor();
        setTimeout(initCKEditor, 50);
    });

    // ── Drag-and-drop image upload ────────────────────────────────
    document.addEventListener('livewire:update', () => {
        setupDropZone();
    });
    document.addEventListener('livewire:load', setupDropZone);

    function setupDropZone() {
        const dropZone   = document.getElementById('drop-zone');
        const fileInput  = document.getElementById('file-input');
        const previewArea = document.getElementById('new-preview-area');
        if (!dropZone || !fileInput) return;

        let selectedFiles = [];

        dropZone.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', e => addFiles(e.target.files));

        dropZone.addEventListener('dragover', e => {
            e.preventDefault(); dropZone.classList.add('dragover');
        });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
        dropZone.addEventListener('drop', e => {
            e.preventDefault(); dropZone.classList.remove('dragover');
            addFiles(e.dataTransfer.files);
        });

        function addFiles(files) {
            Array.from(files).forEach(file => {
                if (!file.type.startsWith('image/')) return;
                selectedFiles.push(file);

                const wrap = document.createElement('div');
                wrap.classList.add('preview');
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                const btn = document.createElement('button');
                btn.classList.add('rm-btn');
                btn.innerHTML = '&times;';
                btn.type = 'button';
                btn.onclick = () => {
                    selectedFiles = selectedFiles.filter(f => f !== file);
                    wrap.remove();
                    syncInput();
                };
                wrap.appendChild(img);
                wrap.appendChild(btn);
                previewArea.appendChild(wrap);
                syncInput();
            });
        }

        function syncInput() {
            const dt = new DataTransfer();
            selectedFiles.forEach(f => dt.items.add(f));
            fileInput.files = dt.files;
            // Trigger Livewire's file upload listener
            fileInput.dispatchEvent(new Event('change'));
        }
    }
</script>
@endpush