@extends('layouts.user_type.auth')

@section('content')
  @php
	$startInEdit = $errors->any();
	$meta = is_array($section->meta) ? $section->meta : [];
	$cta_text = old('meta.cta_text', $meta['cta_text'] ?? '');
	$cta_url = old('meta.cta_url', $meta['cta_url'] ?? '');
	$selectedIds = $meta['featured_interviews'] ?? [];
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
			  <h6 class="mb-0">Interviews section</h6>
			  <p class="text-sm mb-0">View mode (click Edit to modify)</p>
			</div>
			<div class="ms-auto">
			  <button type="button" id="interviews-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
			</div>
		  </div>

		  <div class="card-body">
			<form id="interviews-form" action="{{ url('admins/sections/interviews') }}" method="POST" enctype="multipart/form-data">
			  @csrf
			  @method('PUT')

			  <div class="row">
				<div class="col-md-6">
				  <div class="card p-3 mb-3">
					<h6 class="mb-2">Header Content</h6>

					<div class="mb-3">
					  <label class="form-control-label">Title</label>
					  <input name="title" type="text" class="form-control js-editable @error('title') is-invalid @enderror" value="{{ old('title', $section->title) }}" {{ $startInEdit ? '' : 'disabled' }} />
					  @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>

					<div class="mb-3">
					  <label class="form-control-label">Content</label>
					  <textarea name="content" rows="5" class="form-control js-editable @error('content') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }}>{{ old('content', $section->content) }}</textarea>
					  @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>

					<div class="mb-3">
					  <label class="form-control-label">CTA Text</label>
					  <input name="meta[cta_text]" type="text" class="form-control js-editable @error('meta.cta_text') is-invalid @enderror" value="{{ $cta_text }}" {{ $startInEdit ? '' : 'disabled' }} />
					  @error('meta.cta_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>

                      <div class="mb-3">
                          <label class="form-control-label">CTA URL</label>
                          <input name="meta[cta_url]" type="text" class="form-control js-editable @error('meta.cta_url') is-invalid @enderror" value="{{ $cta_url }}" {{ $startInEdit ? '' : 'disabled' }} />
                          @error('meta.cta_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
					  <div class="mb-3">
						<label class="form-control-label">Page background image</label>
                        <input type="file" name="image" accept="image/*" class="form-control js-editable @error('image') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }} />
                        <div class="form-text text-xs text-muted">Upload a background image for the Interviews section.</div>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(!empty($section->background_image))
                          <div class="mt-2"><img src="{{ media_url($section->background_image) }}" style="max-width:200px;" alt="current background" /></div>
                        @endif

                        <hr />

                        <label class="form-control-label mt-2">Mobile background image</label>
                        <input type="file" name="background_image_mobile" accept="image/*" class="form-control js-editable @error('background_image_mobile') is-invalid @enderror" {{ $startInEdit ? '' : 'disabled' }} />
                        <div class="form-text text-xs text-muted">Upload a mobile-specific background image.</div>
                        @error('background_image_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(!empty($meta['background_image_mobile'] ?? null))
                          <div class="mt-2"><img src="{{ media_url($meta['background_image_mobile']) }}" style="max-width:160px;" alt="current mobile background" /></div>
                        @endif
					  </div>
				  </div>
				</div>

				<div class="col-md-6">
				  <div class="card p-3 mb-3">
					<h6 class="mb-2">Featured Interviews for Home Page</h6>
					@php $maxFeatured = old('meta.max_featured_interviews', $meta['max_featured_interviews'] ?? config('settings.max_featured_interviews', 7)); $maxFeatured = intval($maxFeatured) > 0 ? intval($maxFeatured) : 7; @endphp
					<p class="text-xs text-secondary">Select and order up to {{ $maxFeatured }} interviews for homepage</p>
					<div class="mb-3">
					  <label class="form-control-label">Max featured on homepage</label>
					  <div class="input-group input-group-sm" style="max-width:240px;">
						<button type="button" id="max-featured-decr" class="btn btn-sm btn-outline-secondary js-editable" {{ $startInEdit ? '' : 'disabled' }} aria-label="decrease">−</button>
						<input id="meta_max_featured_interviews" name="meta[max_featured_interviews]" type="number" min="1" class="form-control form-control-sm text-center js-editable @error('meta.max_featured_interviews') is-invalid @enderror" style="max-width:96px; margin-bottom: 1rem;" value="{{ old('meta.max_featured_interviews', $meta['max_featured_interviews'] ?? $maxFeatured) }}" {{ $startInEdit ? '' : 'disabled' }} />
						<button type="button" id="max-featured-incr" class="btn btn-sm btn-outline-secondary js-editable" {{ $startInEdit ? '' : 'disabled' }} aria-label="increase">+</button>
					  </div>
					  @error('meta.max_featured_interviews')<div class="invalid-feedback">{{ $message }}</div>@enderror
					</div>

					<div class="row">
					  <div class="col-12">
						<div class="mb-2">
						  <label class="form-control-label">Available Interviews</label>
						  <div id="available-list" class="d-flex flex-column gap-2" style="max-height:360px;overflow:auto;">
							@foreach($interviews as $iv)
							  @php $isSelected = in_array($iv->id, $selectedIds); @endphp
							  <div class="card p-2 d-flex align-items-center available-item {{ $isSelected ? 'opacity-50' : '' }}" data-id="{{ $iv->id }}" style="cursor:pointer;">
								<div class="d-flex align-items-center w-100">
								  <div style="width:56px;height:56px;flex-shrink:0;">
									@if(!empty($iv->thumbnail))
									  <img src="{{ media_url($iv->thumbnail) }}" alt="thumb" class="img-fluid border-radius-lg" style="max-height:56px;" />
									@else
									  <div class="bg-light border" style="width:56px;height:56px;border-radius:6px"></div>
									@endif
								  </div>
								  <div class="ms-3">
									<div class="fw-600">{{ $iv->title }}</div>
									<div class="text-xs text-secondary">{{ $iv->speaker_name ?? '' }}</div>
								  </div>
								  <div class="ms-auto">
									@php $selectedCount = count($selectedIds); $maxFeatured = (int)config('settings.max_featured_interviews', 6); @endphp
									<button type="button" class="btn btn-plain btn-sm select-toggle" data-id="{{ $iv->id }}" onclick="toggleFeatureAjax({{ $iv->id }})" {{ (!$isSelected && $selectedCount >= $maxFeatured) ? 'disabled' : '' }}>{{ $isSelected ? 'Selected' : 'Click to add' }}</button>
								  </div>
								</div>
							  </div>
							@endforeach
						  </div>
						</div>
					  </div>

					  <div class="col-12 mt-3">
						<label class="form-control-label">Selected (drag to reorder)</label>
						<div id="featured-selected" class="mt-2" style="min-height:120px;">
						  @foreach($selectedIds as $sid)
							@php $item = $interviews->firstWhere('id', $sid); @endphp
							@if($item)
							  <div class="card p-2 mb-2 d-flex align-items-center selected-item" data-id="{{ $item->id }}" draggable="true">
								<div class="d-flex align-items-center w-100">
								  <div class="drag-handle me-2" title="Drag to reorder" style="cursor:grab;user-select:none">&#x2630;</div>
								  <div style="width:56px;height:56px;flex-shrink:0;">
									@if(!empty($item->thumbnail))
									  <img src="{{ media_url($item->thumbnail) }}" alt="thumb" class="img-fluid border-radius-lg" style="max-height:56px;" />
									@else
									  <div class="bg-light border" style="width:56px;height:56px;border-radius:6px"></div>
									@endif
								  </div>
								  <div class="ms-3">
									<div class="fw-600">{{ $item->title }}</div>
									<div class="text-xs text-secondary">{{ $item->speaker_name ?? '' }}</div>
								  </div>
								  <div class="ms-auto d-flex align-items-center gap-2">
									<button type="button" class="btn btn-plain btn-sm select-toggle" data-id="{{ $item->id }}" onclick="toggleFeatureAjax({{ $item->id }})">Selected</button>
									<button type="button" class="btn btn-sm btn-outline-danger remove-selected d-none">Remove</button>
								  </div>
								</div>
								<input type="hidden" name="meta[featured_interviews][]" value="{{ $item->id }}" />
							  </div>
							@endif
						  @endforeach
						</div>
						<div class="text-xs text-secondary mt-1" id="featured-helper">Select and order up to {{ $maxFeatured }} interviews for homepage</div>
					  </div>
					</div>

				  </div>
				</div>
			  </div>

			  <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="interviews-actions">
				<button type="submit" class="btn bg-gradient-success mb-0">Save</button>
				<button type="button" id="interviews-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
			  </div>

			</form>
		  </div>
		</div>
	  </div>
	</div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
		  document.addEventListener('DOMContentLoaded', function () {
		  // small style for drag handle
		  var s = document.createElement('style'); s.innerHTML = '.drag-handle{font-size:18px;color:#6c757d;display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:4px;margin-right:6px} .selected-item.dragging{opacity:0.7} .btn-plain{background:transparent;border:none;padding:0.25rem 0.5rem;color:#6c757d} .btn-plain[disabled]{opacity:.5;cursor:not-allowed}'; document.head.appendChild(s);
		  // loader overlay
		  var loaderEl = document.createElement('div'); loaderEl.id='page-loader'; loaderEl.style.cssText='display:none;position:fixed;inset:0;z-index:1050;align-items:center;justify-content:center;background:rgba(255,255,255,0.8)'; loaderEl.innerHTML='<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'; document.body.appendChild(loaderEl);
		  function showLoader(){var l=document.getElementById('page-loader'); if(l) l.style.display='flex'}
		  function hideLoader(){var l=document.getElementById('page-loader'); if(l) l.style.display='none'}
								  async function toggleFeatureAjax(id){ if(!id) return; if(document.getElementById('interviews-actions').classList.contains('d-none')) return; try{ showLoader(); var res = await fetch('/admins/interviews/'+id+'/toggle-feature',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}}); if(!res.ok){ try{ var j=await res.json(); alert(j.message||'Error'); }catch(_){ alert('Error'); } hideLoader(); return; } location.reload(); }catch(err){ hideLoader(); alert('Unable to toggle feature'); } }
	  var form = document.getElementById('interviews-form'); if (!form) return;
	  var editBtn = document.getElementById('interviews-edit-btn');
	  var cancelBtn = document.getElementById('interviews-cancel-btn');
	  var actions = document.getElementById('interviews-actions');
	  var availableList = document.getElementById('available-list');
	  var selectedList = document.getElementById('featured-selected');
	  var maxFeatured = {{ (int)config('settings.max_featured_interviews', 6) }};

	  // initialize SectionEditor to handle common edit/cancel behavior and snapshot
	  var editor = new SectionEditor({
		formSelector: '#interviews-form',
		editBtnSelector: '#interviews-edit-btn',
		cancelBtnSelector: '#interviews-cancel-btn',
		actionsSelector: '#interviews-actions',
		containerSelector: '#featured-selected',
		wrapperClass: 'selected-item',
		startInEdit: {{ $startInEdit ? 'true' : 'false' }}
	  });
	  editor.init();

	  function selectedCount() { return selectedList.querySelectorAll('.selected-item').length; }

	  function getMaxFeatured() { var el = document.getElementById('meta_max_featured_interviews'); var v = parseInt(el && el.value); if (isNaN(v) || v < 1) return 7; return v; }

	  function addToSelected(avEl) {
		var mf = getMaxFeatured(); if (selectedCount() >= mf) { alert('You can select up to ' + mf + ' interviews'); return; }
		var id = avEl.getAttribute('data-id'); if (!id) return;
		if (selectedList.querySelector('[data-id="' + id + '"]')) return;

		var clone = avEl.cloneNode(true);
		// remove available toggle from clone if present
		var existingToggle = clone.querySelector('.select-toggle'); if (existingToggle) existingToggle.remove();
		clone.classList.remove('available-item'); clone.classList.add('selected-item'); clone.classList.remove('opacity-50');
		clone.style.cursor = 'grab'; clone.setAttribute('draggable', 'true');

		var removeBtn = document.createElement('button'); removeBtn.type='button'; removeBtn.className='btn btn-sm btn-outline-danger remove-selected'; removeBtn.textContent='Remove';
		removeBtn.classList.remove('d-none');
		var selectBtn = document.createElement('button'); selectBtn.type='button'; selectBtn.className='btn btn-plain btn-sm select-toggle'; selectBtn.textContent='Selected'; selectBtn.setAttribute('data-id', id);
		var input = document.createElement('input'); input.type = 'hidden'; input.name = 'meta[featured_interviews][]'; input.value = id;
		var msAuto = clone.querySelector('.ms-auto'); if (msAuto) { msAuto.prepend(removeBtn); msAuto.prepend(selectBtn); }
		clone.appendChild(input);

		selectedList.appendChild(clone);
		avEl.classList.add('opacity-50');
		bindSelectedInteractions(); bindSelectToggles();
	  }

	  function removeSelected(el) { var id = el.getAttribute('data-id'); var avail = availableList.querySelector('[data-id="' + id + '"]'); if (avail) avail.classList.remove('opacity-50'); el.parentNode.removeChild(el); }

	  function bindAvailable() { var items = availableList.querySelectorAll('.available-item'); items.forEach(function (it) { /* cards inert; use button */ }); }
	  function bindSelectToggles(){ /* delegated via availableList click handler */ }
	  async function selectToggleClick(e){ if(document.getElementById('interviews-actions').classList.contains('d-none')) return; var btn=e.currentTarget; var id=btn.getAttribute('data-id'); if(!id) return; try{ showLoader(); var res = await fetch('/admins/interviews/'+id+'/toggle-feature', {method:'POST', headers: {'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}}); if(!res.ok){ try{ var j=await res.json(); alert(j.message||'Error'); }catch(_){ alert('Error'); } hideLoader(); return; } location.reload(); }catch(err){ hideLoader(); alert('Unable to toggle feature'); } }

	  function bindSelectedInteractions() {
		var items = selectedList.querySelectorAll('.selected-item');
		items.forEach(function (it) {
		  var rem = it.querySelector('.remove-selected'); if (rem) { rem.removeEventListener('click', function () {}); rem.addEventListener('click', function () { removeSelected(it); }); }
		  it.addEventListener('dragstart', function (ev) { ev.dataTransfer.setData('text/plain', it.getAttribute('data-id')); it.classList.add('dragging'); });
		  it.addEventListener('dragend', function (ev) { it.classList.remove('dragging'); });
		});
		selectedList.removeEventListener('dragover', selectedDragOver); selectedList.removeEventListener('drop', selectedDrop);
		selectedList.addEventListener('dragover', selectedDragOver); selectedList.addEventListener('drop', selectedDrop);
	  }

	  function selectedDragOver(e) { e.preventDefault(); var target = e.target.closest('.selected-item'); if (!target) return; target.classList.add('drag-over'); }
	  function selectedDrop(e) { e.preventDefault(); var id = e.dataTransfer.getData('text/plain'); var dragged = selectedList.querySelector('[data-id="' + id + '"]'); if (!dragged) return; var target = e.target.closest('.selected-item'); if (!target || target === dragged) return; selectedList.insertBefore(dragged, target); selectedList.querySelectorAll('.selected-item').forEach(function (el) { el.classList.remove('drag-over'); }); }

	  form.addEventListener('submit', function (e) { var mf = getMaxFeatured(); if (selectedCount() > mf) { e.preventDefault(); alert('Please select no more than ' + mf + ' interviews.'); return false; } });

	  if (editBtn) editBtn.addEventListener('click', function () { setTimeout(function(){ bindAvailable(); bindSelectedInteractions(); }, 50); });
	  if (cancelBtn) cancelBtn.addEventListener('click', function () { setTimeout(function(){ bindAvailable(); bindSelectedInteractions(); }, 50); });

// <<<<<<< Updated upstream
	  // init increment/decrement buttons
	  var incr = document.getElementById('max-featured-incr');
	  var decr = document.getElementById('max-featured-decr');
	  var input = document.getElementById('meta_max_featured_interviews');
      if (incr) incr.addEventListener('click', function () {
          if (!input) return; input.value = Math.max(1, (parseInt(input.value) || 0) + 1);
          input.dispatchEvent(new Event('input', { bubbles: true }));
      });
	  if (decr) decr.addEventListener('click', function () {
          if (!input) return; input.value = Math.max(1, (parseInt(input.value) || 1) - 1);
          input.dispatchEvent(new Event('input', { bubbles: true }));
      });
// =======
	  // delegate select-toggle clicks from availableList and selectedList
	  [availableList, selectedList].forEach(function(container){ if(!container) return; container.addEventListener('click', function(ev){ var btn = ev.target.closest('.select-toggle'); if(!btn) return; if(document.getElementById('interviews-actions').classList.contains('d-none')) return; selectToggleClick({ currentTarget: btn }); }); });

// >>>>>>> Stashed changes
	  bindAvailable(); bindSelectedInteractions();
	});
  </script>

@endsection
