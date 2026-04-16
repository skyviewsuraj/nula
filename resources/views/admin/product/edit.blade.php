@extends('admin.app')

@push('css')
    <link rel="stylesheet" href="{{ asset('backend/lib/summernote/summernote-bs4.css') }}">
@endpush

@section('content')

    <style>
        .drop-zone {
        border: 3px dashed #ccc;
        border-radius: 10px;
        padding: 40px 20px;
        text-align: center;
        background: #fff;
        transition: 0.3s;
        cursor: pointer;
    }

    .drop-zone.dragover {
        border-color: #09f;
        background: rgba(0, 153, 255, .05);
    }

    .drop-zone i {
        font-size: 40px;
        color: #ff008c;
        margin-bottom: 10px;
    }

    .drop-zone p {
        font-size: 16px;
        color: #666;
    }

    .preview-area {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 20px;
    }

    .preview {
        position: relative;
        width: 100px;
        height: 100px;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
        background: #f9f9f9;
    }

    .preview img,
    .preview video {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .preview button {
        position: absolute;
        top: 3px;
        right: 3px;
        background: rgba(255, 0, 0, 0.8);
        color: #fff;
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 14px;
        cursor: pointer;
        line-height: 18px;
    }
    </style>
	
	<div class="row">
        <div class="col-12">
			<div class="custome-breadcrumb">
            {{ Breadcrumbs::render('product/edit') }}
			</div>
        </div>
        @php
            $businessCategory = auth()->user()->business_category;
        @endphp
		<div class="col-12">
			<div class="db-card">
				<div class="db-card-header">
					<h3 class="db-card-title">{{ __('product.' .$businessCategory) }}</h3>
				</div>
				<div class="db-card-body">
					<form action="{{ route('admin.products.update',$product->id) }}" method="POST" enctype="multipart/form-data">
						@csrf
						<div class="row">
						    <div class="form-col-12 sm:form-col-6 md:form-col-6">
                                <label class="db-field-title required">{{ __('product.upload_product_images') }}</label>
                                <div class="upload-wrapper">
                                    <div class="drop-zone" id="drop-zone">
                                        <i class="fa fa-cloud-upload"></i>
                                        <p>{{ __('product.drag_drop') }} <br> {{ __('product.browse') }}</p>
                                        <input type="file" id="file-input" name="product_img[]" accept="image/*" multiple hidden>
                                        <small class="text-danger">{{ __('product.attachments_file') }}</small>
                                        @error('product_img')
                                        <small class="db-field-alert block">{{ $message }}</small>
                                        @enderror
                                        @error('product_img.*')
                                        <small class="db-field-alert block">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            @php
                                $productImg = is_array($product->product_img) 
                                            ? $product->product_img 
                                            : json_decode($product->product_img, true);
                            @endphp
                            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                                <div class="preview-area" id="preview-area">
                                    @foreach($productImg as $img)
                                        <div class="preview">
                                            <img src="{{ asset($img) }}">
                                            <button type="button" onclick="removeExistingImage(this, '{{ $img }}')">&times;</button>
                                        </div>
                                    @endforeach
                                </div>
                                <input type="hidden" name="removed_images" id="removed_images">
                            </div>
							<div class="form-col-12 sm:form-col-6 md:form-col-4">
								<label class="db-field-title required">{{ __('product.product_name') }}</label>
								<input type="text" name="product_name" class="db-field-control @error('product_name') invalid @enderror" value="{{ old('product_name', $product->product_name) }}">
	
								@error('product_name')
								<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
							<div class="form-col-12 sm:form-col-6 md:form-col-4">
								<label class="db-field-title required">{{ __('product.price') }}</label>
								<input type="text" name="price" class="db-field-control @error('price') invalid @enderror" value="{{ old('price', $product->price) }}">
	
								@error('price')
								<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
							<div class="form-col-12 sm:form-col-6 md:form-col-4">
								<label class="db-field-title required">{{ __('product.unit') }}</label>
								<input type="text" name="unit" class="db-field-control @error('unit') invalid @enderror" value="{{ old('unit', $product->unit) }}">
	
								@error('unit')
								<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
							<div class="form-col-12 sm:form-col-6 md:form-col-4">
								<label class="db-field-title required">{{ __('product.quantity') }}</label>
								<input type="text" name="quantity" class="db-field-control @error('quantity') invalid @enderror" value="{{ old('quantity', $product->quantity) }}">
								@error('quantity')
								<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
							
							<div class="form-col-12 sm:form-col-6 md:form-col-4">
								<label class="db-field-title required">{{ __('levels.status') }}</label>
								<div class="db-field-down-arrow">
									<select name="status" class="db-field-control appearance-none @error('status') invalid @enderror">
										<option value="">---</option>
										@foreach(trans('statuses') as $key => $status)
											<option value="{{ $key }}" {{ (old('status', $product->status) == $key) ? 'selected' : '' }}>{{ $status }}</option>
										@endforeach
									</select>
								</div>
	
								@error('status')
								<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
							

							<div class="form-col-12">
								<label class="db-field-title">{{ __('levels.description') }}</label>
								<textarea name="description"
									class="db-field-control @error('description') invalid @enderror"
									id="editor" cols="30" rows="10">{{ old('description', $product->description) }}</textarea>
								@error('description')
									<small class="db-field-alert">{{ $message }}</small>
								@enderror
							</div>
	
							<div class="col-12">
								<button type="submit" class="db-btn text-white bg-primary">
									<i class="fa-solid fa-circle-check"></i>
									<span>{{ __('levels.save') }}</span>
								</button>
							</div>
							
						</div>
					</form>
				</div>
			</div>
		</div>


    </div>

@endsection

@push('js')
<script src="https://cdn.ckeditor.com/ckeditor5/36.0.1/classic/ckeditor.js"></script>

<script>
    ClassicEditor
        .create(document.querySelector('#editor'), {
            editorContainer: {
                height: '500px',
                width: '100%',
            }
        })
        .then(editor => {
            editor.ui.view.editable.element.style.height = "130px";
            editor.ui.view.editable.element.style.overflow = "auto";
        })
        .catch(error => {
            console.error(error);
        });
</script>
<script>
    // --- SCRIPT START ---

    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('file-input');
    const previewArea = document.getElementById('preview-area');

    let selectedFiles = [];

    // --- Handle browse click ---
    dropZone.addEventListener('click', () => fileInput.click());

    // --- Handle file input change ---
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
    });

    // --- Handle drag and drop events ---
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });

    // --- Handle selected files ---
    function handleFiles(files) {
        Array.from(files).forEach(file => {
            if (!file.type.startsWith('image/') && !file.type.startsWith('video/')) return;

            selectedFiles.push(file);
            const preview = document.createElement('div');
            preview.classList.add('preview');

            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = (event) => {
                event.preventDefault();
                removeFile(file, preview);
            };

            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                preview.appendChild(img);
            } else if (file.type.startsWith('video/')) {
                const video = document.createElement('video');
                video.src = URL.createObjectURL(file);
                video.controls = false;
                preview.appendChild(video);
            }

            preview.appendChild(removeBtn);
            previewArea.appendChild(preview);
        });

        updateFileInput();
    }

    // --- Remove file from preview + list ---
    function removeFile(file, previewElement) {
        selectedFiles = selectedFiles.filter(f => f !== file);
        previewElement.remove();
        updateFileInput();
    }

    function updateFileInput() {
        const dataTransfer = new DataTransfer();
        selectedFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }
    
    let removedImages = [];

    function removeExistingImage(button, imagePath) {
        removedImages.push(imagePath);
    
        document.getElementById('removed_images').value = JSON.stringify(removedImages);
    
        button.parentElement.remove();
    }

    // --- SCRIPT END ---
</script>
@endpush
