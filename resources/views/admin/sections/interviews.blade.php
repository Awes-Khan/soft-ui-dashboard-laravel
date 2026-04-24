@extends('layouts.user_type.auth')

@section('content')
  @php
	$startInEdit = $errors->any();
	$meta = is_array($section->meta) ? $section->meta : [];
	$cta_text = old('meta.cta_text', $meta['cta_text'] ?? '');
  @endphp

  <div class="container-fluid py-4">
	@if (session('success'))
	  <div class="alert alert-success text-white" role="alert">
		{{ session('success') }}
	  </div>
	@endif

	<div class="row">
	  <div class="col-12">
		<div class="card">
		  <div class="card-header pb-0 d-flex align-items-center">
			<div>
			  <h6 class="mb-0 text-capitalize">Interviews section</h6>
			  <p class="text-sm mb-0">View mode (click Edit to modify)</p>
			</div>
			<div class="ms-auto">
			  <button type="button" id="interviews-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
			</div>
		  </div>

		  <div class="card-body">
			<form id="interviews-form" action="{{ url('admin/sections/interviews') }}" method="POST">
			  @csrf
			  @method('PUT')

			  <div class="row g-3">
				<div class="col-12">
				  <div class="form-group">
					<label for="title" class="form-control-label">Title</label>
					<input
					  id="title"
					  name="title"
					  type="text"
					  class="form-control @error('title') is-invalid @enderror js-editable"
					  value="{{ old('title', $section->title) }}"
					  {{ $startInEdit ? '' : 'disabled' }}
					/>
					@error('title')
					  <div class="invalid-feedback">{{ $message }}</div>
					@enderror
				  </div>
				</div>

				<div class="col-12">
				  <div class="form-group">
					<label for="content" class="form-control-label">Content</label>
					<textarea
					  id="content"
					  name="content"
					  rows="5"
					  class="form-control @error('content') is-invalid @enderror js-editable"
					  {{ $startInEdit ? '' : 'disabled' }}
					>{{ old('content', $section->content) }}</textarea>
					@error('content')
					  <div class="invalid-feedback">{{ $message }}</div>
					@enderror
				  </div>
				</div>

				<div class="col-md-6">
				  <div class="form-group">
					<label for="meta_cta_text" class="form-control-label">CTA Text</label>
					<input
					  id="meta_cta_text"
					  name="meta[cta_text]"
					  type="text"
					  class="form-control @error('meta.cta_text') is-invalid @enderror js-editable"
					  value="{{ $cta_text }}"
					  {{ $startInEdit ? '' : 'disabled' }}
					/>
					@error('meta.cta_text')
					  <div class="invalid-feedback">{{ $message }}</div>
					@enderror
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
	// Interviews header JS
	// - toggles edit mode for simple header fields
	// - supports Cancel to revert unsaved changes
	document.addEventListener('DOMContentLoaded', function () {
	  var form = document.getElementById('interviews-form'); if (!form) return;
	  var editBtn = document.getElementById('interviews-edit-btn');
	  var cancelBtn = document.getElementById('interviews-cancel-btn');
	  var actions = document.getElementById('interviews-actions');
	  var editable = [].slice.call(form.querySelectorAll('.js-editable'));

	  // snapshot primitive values by name (files are ignored)
	  var original = {};
	  editable.forEach(function (el) { original[el.name] = (el.type === 'file') ? null : el.value; });

	  // toggle inputs and action visibility
	  function setEditMode(enabled) {
		editable.forEach(function (el) { el.disabled = !enabled; });
		if (editBtn) editBtn.classList.toggle('d-none', enabled);
		if (actions) actions.classList.toggle('d-none', !enabled);
	  }

	  // revert non-file inputs
	  function resetForm() {
		editable.forEach(function (el) { if (el.type === 'file') { el.value = ''; return; } if (typeof original[el.name] !== 'undefined') el.value = original[el.name]; });
	  }

	  if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });
	  if (cancelBtn) cancelBtn.addEventListener('click', function () { resetForm(); setEditMode(false); });

	  setEditMode({{ $startInEdit ? 'true' : 'false' }});
	});
  </script>
@endsection

