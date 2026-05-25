@extends('layouts.user_type.auth')

@section('content')
  @php
	$startInEdit = $errors->any();
	$meta = is_array($section->meta) ? $section->meta : [];
	$oldMeta = old('meta', []);
	$cards = $oldMeta['cards'] ?? ($meta['cards'] ?? []);
    $ctaMeta = is_array($meta['cta'] ?? null) ? $meta['cta'] : [];
	$cta_button_text = old('meta.cta.button_text', $ctaMeta['button_text'] ?? '');
	$cta_button_url = old('meta.cta.button_url', $ctaMeta['button_url'] ?? '');
  @endphp

  <div class="container-fluid py-4">
	@if (session('success'))
	  <div class="alert alert-success text-white" role="alert">{{ session('success') }}</div>
	@endif

	<div class="row">
	  <div class="col-12">
		<div class="card">
		  <div class="card-header pb-0 d-flex align-items-center">
			<div>
			  <h6 class="mb-0 text-capitalize">Resources section</h6>
			  <p class="text-sm mb-0">View mode (click Edit to modify)</p>
			</div>
			<div class="ms-auto">
			  <button type="button" id="resources-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
			</div>
		  </div>

		  <div class="card-body">
			<form id="resources-form" action="{{ url('admins/sections/resources') }}" method="POST" enctype="multipart/form-data">
			  @csrf
			  @method('PUT')

			  <div class="row g-3">
				<div class="col-12">
				  <div class="form-group">
					<label for="title" class="form-control-label">Title</label>
					<input id="title" name="title" type="text" class="form-control @error('title') is-invalid @enderror js-editable"
						   value="{{ old('title', $section->title) }}" {{ $startInEdit ? '' : 'disabled' }} />
					@error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
				  </div>
				</div>
                  <div class="col-12">
                      <div class="form-group">
                          <label for="content" class="form-control-label">Description</label>
                          <input id="content" name="content" type="text" class="form-control @error('content') is-invalid @enderror js-editable"
                                 value="{{ old('content', $section->content) }}" {{ $startInEdit ? '' : 'disabled' }} />
                          @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
                  </div>
				  <div class="col-12">
					<div class="mb-3">
					  <label class="form-control-label">Background video</label>
					  <input type="file" name="video" accept="video/*" class="form-control js-editable @error('video') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }} />
					  <div class="form-text text-xs text-muted">Upload a background video for the resources section.</div>
					  @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
					  @if(!empty($section->background_video))
						<div class="mt-2"><a href="{{ media_url($section->background_video) }}" target="_blank">Current Background Video</a></div>
					  @endif

							<hr />

							<label class="form-control-label mt-2">Mobile background video</label>
							<input type="file" name="background_video_mobile" accept="video/*" class="form-control js-editable @error('background_video_mobile') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }} />
							@error('background_video_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
							@if(!empty($meta['background_video_mobile'] ?? null))
								<div class="mt-2"><a href="{{ media_url($meta['background_video_mobile']) }}" target="_blank">Current Mobile Background Video</a></div>
							@endif
					</div>
				  </div>

				<div class="col-12">
				  <div class="card border p-3">
					<h6 class="mb-3">Button Section</h6>
					<div class="mb-3">
					  <label for="meta_cta_button_text" class="form-control-label">Button Text</label>
					  <input
						id="meta_cta_button_text"
						name="meta[cta][button_text]"
						type="text"
						class="form-control js-editable @error('meta.cta.button_text') is-invalid @enderror"
						value="{{ $cta_button_text }}"
						{{ $startInEdit ? '' : 'disabled' }}
					  />
					  @error('meta.cta.button_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>

					<div>
					  <label for="meta_cta_button_url" class="form-control-label">Button URL</label>
					  <input
						id="meta_cta_button_url"
						name="meta[cta][button_url]"
						type="text"
						class="form-control js-editable @error('meta.cta.button_url') is-invalid @enderror"
						value="{{ $cta_button_url }}"
						{{ $startInEdit ? '' : 'disabled' }}
					  />
					  @error('meta.cta.button_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>
				  </div>
				</div>

				<div class="col-12 d-flex justify-content-between align-items-center">
				  <h6 class="mb-0">Cards</h6>
				  <button type="button" id="add-resource-card" class="btn btn-sm btn-outline-primary {{ $startInEdit ? '' : 'd-none' }}">Add Card</button>
				</div>

				<div class="col-12">
				  <div id="resource-cards" class="row">
					@if(is_array($cards) && count($cards))
					  @foreach($cards as $i => $card)
						@php
						  $ctitle = old("meta.cards.$i.title", $card['title'] ?? '');
						  $cdesc = old("meta.cards.$i.description", $card['description'] ?? '');
						  $cbackground = old("meta.cards.$i.background", $card['background'] ?? '');
						  $isColor = !empty($cbackground) && preg_match('/^(#|rgb\()/', $cbackground);
						@endphp

						<div class="col-12 resource-card-wrapper">
						  <div class="card card-body border p-3 mb-3 resource-card">
							<div class="d-flex justify-content-between align-items-start mb-2">
							  <h6 class="mb-0">Card {{ $loop->iteration }}</h6>
							  <button type="button" class="btn btn-sm btn-outline-danger remove-resource-card {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
							</div>

								  <div class="mb-2">
									<label class="form-control-label">Title</label>
									<input type="text" name="meta[cards][{{ $i }}][title]" class="form-control js-editable @error('meta.cards.' . $i . '.title') is-invalid @enderror" value="{{ $ctitle }}" {{ $startInEdit ? '' : 'disabled' }} />
									@error('meta.cards.' . $i . '.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
								  </div>

								  <div class="mb-2">
									<label class="form-control-label">Description</label>
									<textarea name="meta[cards][{{ $i }}][description]" rows="3" class="form-control js-editable @error('meta.cards.' . $i . '.description') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }}>{{ $cdesc }}</textarea>
									@error('meta.cards.' . $i . '.description')<div class="invalid-feedback">{{ $message }}</div>@enderror
								  </div>

								  <div class="mb-2">
									<label class="form-control-label">Card URL</label>
									<input type="text" name="meta[cards][{{ $i }}][url]" class="form-control js-editable @error('meta.cards.' . $i . '.url') is-invalid @enderror" value="{{ old("meta.cards.$i.url", $card['url'] ?? '') }}" {{ $startInEdit ? '' : 'disabled' }} />
									@error('meta.cards.' . $i . '.url')<div class="invalid-feedback">{{ $message }}</div>@enderror
								  </div>

							<div class="row">
							  <div class="col-md-8">
								<div class="mb-2">
								  <label class="form-control-label">Upload background image</label>
								  <input id="background_file_{{ $i }}" type="file" name="meta[cards][{{ $i }}][background_file]" class="form-control js-editable resource-file-input @error('meta.cards.' . $i . '.background_file') is-invalid @enderror" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
								  @error('meta.cards.' . $i . '.background_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
								</div>
							  </div>

							  <div class="col-md-4">
								<label class="form-control-label d-block">Preview</label>
								<div class="mt-2 resource-bg-preview" style="min-height:80px;">
								  <img alt="background preview" class="img-fluid border-radius-lg resource-bg-img {{ (!empty($cbackground) ? '' : 'd-none') }}" id="resource-bg-img-{{ $i }}" src="{{ !empty($cbackground) ? media_url($cbackground) : '' }}" style="max-height:80px;" />
								</div>
							  </div>
							</div>

						  </div>
						</div>
					  @endforeach
					@else
					  <div class="col-12 resource-card-wrapper">
						<div class="card card-body border p-3 mb-3 resource-card">
						  <div class="d-flex justify-content-between align-items-start mb-2">
							<h6 class="mb-0">Card 1</h6>
							<button type="button" class="btn btn-sm btn-outline-danger remove-resource-card d-none" disabled>Remove</button>
						  </div>

						  <div class="mb-2">
							<label class="form-control-label">Title</label>
							<input type="text" name="meta[cards][0][title]" class="form-control js-editable" value="" {{ $startInEdit ? '' : 'disabled' }} />
						  </div>

						  <div class="mb-2">
							<label class="form-control-label">Description</label>
							<textarea name="meta[cards][0][description]" rows="3" class="form-control js-editable" {{ $startInEdit ? '' : 'disabled' }}></textarea>
						  </div>

						  <div class="mb-2">
							<label class="form-control-label">Card URL</label>
							<input type="text" name="meta[cards][0][url]" class="form-control js-editable" value="" {{ $startInEdit ? '' : 'disabled' }} />
						  </div>

						  <div class="row">
							<div class="col-md-8">
							  <div class="mb-2">
								<label class="form-control-label">Upload background image</label>
								<input type="file" name="meta[cards][0][background_file]" class="form-control js-editable resource-file-input" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
							  </div>
							</div>

							<div class="col-md-4">
							  <label class="form-control-label d-block">Preview</label>
							  <div class="mt-2 resource-bg-preview" style="min-height:80px;">
								<img alt="background preview" class="img-fluid border-radius-lg resource-bg-img d-none" id="resource-bg-img-0" src="" style="max-height:80px;" />
							  </div>
							</div>
						  </div>

						</div>
					  </div>
					@endif
				  </div>
				</div>

			  </div>

			  <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="resources-actions">
				<button type="submit" class="btn bg-gradient-success mb-0">Save</button>
				<button type="button" id="resources-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
			  </div>
			</form>
		  </div>
		</div>
	  </div>
	</div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
	// Resources section JS: edit toggle, repeatable cards, per-card image preview
	document.addEventListener('DOMContentLoaded', function () {
	  var form = document.getElementById('resources-form');
	  if (!form) return;

	  var editBtn = document.getElementById('resources-edit-btn');
	  var cancelBtn = document.getElementById('resources-cancel-btn');
	  var actions = document.getElementById('resources-actions');
	  var addBtn = document.getElementById('add-resource-card');
	  var container = document.getElementById('resource-cards');
	  var editable = function() { return [].slice.call(form.querySelectorAll('.js-editable')); };

	  var originalHtml = container ? container.innerHTML : '';
	  var originalValues = {};
	  editable().forEach(function (el) { originalValues[el.name] = (el.type === 'file') ? null : el.value; });

	  // enable/disable inputs and show/hide controls
	  function setEditMode(enabled) {
		editable().forEach(function (el) { el.disabled = !enabled; });
		if (editBtn) editBtn.classList.toggle('d-none', enabled);
		if (actions) actions.classList.toggle('d-none', !enabled);
		if (addBtn) { addBtn.classList.toggle('d-none', !enabled); addBtn.disabled = !enabled; }
		var removes = container.querySelectorAll('.remove-resource-card');
		removes.forEach(function (b) { if (enabled) { b.classList.remove('d-none'); b.disabled = false; } else { b.classList.add('d-none'); b.disabled = true; } });
	  }

	  // reindex card wrappers so names are sequential (meta[cards][0]...)
	  function reindex() {
		var wrappers = container.querySelectorAll('.resource-card-wrapper');
		wrappers.forEach(function (w, idx) {
		  var card = w.querySelector('.resource-card');
		  var heading = card.querySelector('h6'); if (heading) heading.textContent = 'Card ' + (idx + 1);
		  var input = card.querySelector('input[type="text"][name^="meta[cards]"]');
		  var textarea = card.querySelector('textarea[name^="meta[cards]"]');
		  var file = card.querySelector('input[type="file"]');
		  if (input) input.setAttribute('name', 'meta[cards][' + idx + '][title]');
		  if (textarea) textarea.setAttribute('name', 'meta[cards][' + idx + '][description]');
		  if (file) file.setAttribute('name', 'meta[cards][' + idx + '][background_file]');
		  var bgInput = card.querySelector('input[name^="meta[cards]"][type="text"][name$="[background]"]');
		  if (bgInput) bgInput.setAttribute('name', 'meta[cards][' + idx + '][background]');
		  var urlInput = card.querySelector('input[name^="meta[cards]"][type="text"][name$="[url]"]');
		  if (urlInput) urlInput.setAttribute('name', 'meta[cards][' + idx + '][url]');
		});
	  }

	  function bindRemoves() {
		var removes = container.querySelectorAll('.remove-resource-card');
		removes.forEach(function (btn) { btn.removeEventListener('click', handleRemove); btn.addEventListener('click', handleRemove); });
	  }

      // Bind preview handlers for existing cards (file select)
      // When a user selects a file, replace the preview img src with a blob url
      function bindPreviews() {
		var wrappers = container.querySelectorAll('.resource-card-wrapper');
		wrappers.forEach(function (w) {
		  var card = w.querySelector('.resource-card');
		  if (!card) return;

		  var fileInput = card.querySelector('.resource-file-input');
		  var imgEl = card.querySelector('.resource-bg-img');

		  if (fileInput) {
			fileInput.onchange = function () {
			  var file = fileInput.files && fileInput.files[0];
			  if (!file) return;
			  if (imgEl) {
				imgEl.src = URL.createObjectURL(file);
				imgEl.classList.remove('d-none');
			  }
			};
		  }
		});
	  }



	  // Build DOM for a new resource card (used by Add Card)
	  function buildCard(idx, title, desc) {
		var wrapper = document.createElement('div'); wrapper.className = 'col-12 resource-card-wrapper';
		var card = document.createElement('div'); card.className = 'card card-body border p-3 mb-3 resource-card';

		var header = document.createElement('div'); header.className = 'd-flex justify-content-between align-items-start mb-2';
		var h = document.createElement('h6'); h.className = 'mb-0'; h.textContent = 'Card ' + (idx + 1);
		var rem = document.createElement('button'); rem.type = 'button'; rem.className = 'btn btn-sm btn-outline-danger remove-resource-card'; rem.textContent = 'Remove';
		header.appendChild(h); header.appendChild(rem);

		var titleDiv = document.createElement('div'); titleDiv.className = 'mb-2';
		var tLabel = document.createElement('label'); tLabel.className = 'form-control-label'; tLabel.textContent = 'Title';
		var tInput = document.createElement('input'); tInput.type = 'text'; tInput.name = 'meta[cards][' + idx + '][title]'; tInput.className = 'form-control js-editable'; tInput.value = title || '';
		titleDiv.appendChild(tLabel); titleDiv.appendChild(tInput);

		var descDiv = document.createElement('div'); descDiv.className = 'mb-2';
		var dLabel = document.createElement('label'); dLabel.className = 'form-control-label'; dLabel.textContent = 'Description';
		var dArea = document.createElement('textarea'); dArea.name = 'meta[cards][' + idx + '][description]'; dArea.rows = 3; dArea.className = 'form-control js-editable'; dArea.textContent = desc || '';
		descDiv.appendChild(dLabel); descDiv.appendChild(dArea);

		var fileDiv = document.createElement('div'); fileDiv.className = 'mb-2';
		var bfLabel = document.createElement('label'); bfLabel.className = 'form-control-label'; bfLabel.textContent = 'Upload background image';
		var bfInput = document.createElement('input'); bfInput.type = 'file'; bfInput.name = 'meta[cards][' + idx + '][background_file]'; bfInput.accept = 'image/*'; bfInput.className = 'form-control js-editable resource-file-input';
		fileDiv.appendChild(bfLabel); fileDiv.appendChild(bfInput);

		var urlDiv = document.createElement('div'); urlDiv.className = 'mb-2';
		var urlLabel = document.createElement('label'); urlLabel.className = 'form-control-label'; urlLabel.textContent = 'Card URL';
		var urlInput = document.createElement('input'); urlInput.type = 'text'; urlInput.name = 'meta[cards][' + idx + '][url]'; urlInput.className = 'form-control js-editable'; urlInput.value = '';
		urlDiv.appendChild(urlLabel); urlDiv.appendChild(urlInput);

		var previewCol = document.createElement('div'); previewCol.className = 'mt-2';
		var pLabel = document.createElement('label'); pLabel.className = 'form-control-label'; pLabel.textContent = 'Preview';
		var pInner = document.createElement('div'); pInner.className = 'mt-2 resource-bg-preview'; pInner.style.minHeight = '80px';
		var imgEl = document.createElement('img'); imgEl.className = 'img-fluid border-radius-lg resource-bg-img d-none'; imgEl.style.maxHeight = '80px';
		pInner.appendChild(imgEl);
		previewCol.appendChild(pLabel); previewCol.appendChild(pInner);

		bfInput.addEventListener('change', function () { var file = bfInput.files && bfInput.files[0]; if (!file) return; imgEl.src = URL.createObjectURL(file); imgEl.classList.remove('d-none'); });

		card.appendChild(header);
		card.appendChild(titleDiv);
		card.appendChild(descDiv);
		card.appendChild(urlDiv);
		var row = document.createElement('div'); row.className = 'row';
		var colFile = document.createElement('div'); colFile.className = 'col-md-8'; colFile.appendChild(fileDiv);
		var colPreview = document.createElement('div'); colPreview.className = 'col-md-4'; colPreview.appendChild(previewCol);
		row.appendChild(colFile); row.appendChild(colPreview);
		card.appendChild(row);

		wrapper.appendChild(card);
		return wrapper;
	  }

	  function handleRemove(e) { var btn = e.currentTarget; var wrapper = btn.closest('.resource-card-wrapper'); if (wrapper) { wrapper.parentNode.removeChild(wrapper); reindex(); } }

	  if (addBtn) addBtn.addEventListener('click', function () { var count = container.querySelectorAll('.resource-card-wrapper').length; var newWrapper = buildCard(count, '', ''); container.appendChild(newWrapper); reindex(); bindRemoves(); bindPreviews(); setEditMode(true); });

	  bindRemoves(); reindex(); bindPreviews();

	  if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });
	  if (cancelBtn) cancelBtn.addEventListener('click', function () { container.innerHTML = originalHtml; Object.keys(originalValues).forEach(function (n) { var el = form.querySelector('[name="' + n + '"]'); if (el && el.type !== 'file') el.value = originalValues[n]; }); bindRemoves(); reindex(); bindPreviews(); setEditMode(false); });

	  setEditMode({{ $startInEdit ? 'true' : 'false' }});
	});
  </script>
@endsection






