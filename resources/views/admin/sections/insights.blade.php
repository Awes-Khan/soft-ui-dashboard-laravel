@extends('layouts.user_type.auth')

@section('content')
  @php
  $startInEdit = $errors->any();
  $meta = is_array($section->meta) ? $section->meta : [];
  $oldMeta = old('meta', []);
  $cards = $oldMeta['cards'] ?? ($meta['cards'] ?? []);

  $ctaMeta = is_array($meta['cta'] ?? null) ? $meta['cta'] : [];
  $cta_title = old('meta.cta.title', $ctaMeta['title'] ?? '');
  $cta_description = old('meta.cta.description', $ctaMeta['description'] ?? '');
  $cta_button_text = old('meta.cta.button_text', $ctaMeta['button_text'] ?? '');
  $cta_button_url = old('meta.cta.button_url', $ctaMeta['button_url'] ?? '');

  @endphp

  {{-- simple: $startInEdit tells if we should open the form in edit mode (errors present)
	   $cards is taken from old input first, then from saved meta. --}}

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
			  <h6 class="mb-0 text-capitalize">Insights section</h6>
			  <p class="text-sm mb-0">View mode (click Edit to modify)</p>
			</div>
			<div class="ms-auto">
			  <button type="button" id="insights-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">
				Edit
			  </button>
			</div>
		  </div>

		  <div class="card-body">
			<form id="insights-form" action="{{ url('admins/sections/insights') }}" method="POST" enctype="multipart/form-data">
			  @csrf
			  @method('PUT')

			  <div class="row g-3">
				<div class="col-md-6">
				  {{-- left column: title and CTA block --}}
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

				  <div class="mb-3">
					<label for="meta_video" class="form-control-label">Page background video</label>
					<input
					  id="meta_video"
					  name="video"
					  type="file"
					  accept="video/*"
					  class="form-control js-editable @error('video') is-invalid @enderror"
					  {{ $startInEdit ? '' : 'disabled' }}
					/>
					@error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
					@if(!empty($section->background_video))
					<div class="mt-2"><a href="{{ media_url($section->background_video) }}" target="_blank">Current Background video</a></div>
					@endif

					<hr />

					<label for="background_video_mobile" class="form-control-label mt-2">Mobile background video</label>
					<input
					  id="background_video_mobile"
					  name="background_video_mobile"
					  type="file"
					  accept="video/*"
					  class="form-control js-editable @error('background_video_mobile') is-invalid @enderror"
					  {{ $startInEdit ? '' : 'disabled' }}
					/>
					@error('background_video_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
					@if(!empty($meta['background_video_mobile'] ?? null))
					<div class="mt-2"><a href="{{ media_url($meta['background_video_mobile']) }}" target="_blank">Current Mobile Background video</a></div>
					@endif
				  </div>

				  <div class="mt-3">
					<div class="card border p-3">
					  <h6 class="mb-3">Call to Action Section</h6>

					  <div class="mb-3">
						<label for="meta_cta_title" class="form-control-label">Title</label>
						<input
						  id="meta_cta_title"
						  name="meta[cta][title]"
						  type="text"
						  class="form-control js-editable @error('meta.cta.title') is-invalid @enderror"
						  value="{{ $cta_title }}"
						  {{ $startInEdit ? '' : 'disabled' }}
						/>
						@error('meta.cta.title')
						  <div class="invalid-feedback">{{ $message }}</div>
						@enderror
					  </div>

					  <div class="mb-3">
						<label for="meta_cta_description" class="form-control-label">Description</label>
						<textarea
						  id="meta_cta_description"
						  name="meta[cta][description]"
						  rows="3"
						  class="form-control js-editable @error('meta.cta.description') is-invalid @enderror"
						  {{ $startInEdit ? '' : 'disabled' }}
						>{{ $cta_description }}</textarea>
						@error('meta.cta.description')
						  <div class="invalid-feedback">{{ $message }}</div>
						@enderror
					  </div>

					  <div>
						<label for="meta_cta_button_text" class="form-control-label">Button Text</label>
						<input
						  id="meta_cta_button_text"
						  name="meta[cta][button_text]"
						  type="text"
						  class="form-control js-editable @error('meta.cta.button_text') is-invalid @enderror"
						  value="{{ $cta_button_text }}"
						  {{ $startInEdit ? '' : 'disabled' }}
						/>
						@error('meta.cta.button_text')
						  <div class="invalid-feedback">{{ $message }}</div>
						@enderror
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
                            @error('meta.cta.button_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
					</div>
				  </div>
				</div>

				<div class="col-md-6">
				  {{-- right column: cards list and add button --}}
						<div class="d-flex justify-content-end">
							<button type="button" id="add-card-btn" class="btn btn-sm btn-outline-primary mb-3 {{ $startInEdit ? '' : 'd-none' }}">
							  Add Card
							</button>
						  </div>

						  <div class="mb-3">
							<label class="form-control-label">Cards section title</label>
							<input name="meta[cards_title]" type="text" class="form-control js-editable" value="{{ old('meta.cards_title', $meta['cards_title'] ?? '') }}" {{ $startInEdit ? '' : 'disabled' }} />
						  </div>

				  {{-- cards-container: each card is rendered inside .insight-card-wrapper
					   Inputs for cards are named meta[cards][i][value|text] so controller gets them
				  --}}
				  <div id="cards-container" class="row mt-2">
					@if(is_array($cards) && count($cards))
					  @foreach($cards as $i => $card)
						@php
						  $value = old("cards.$i.value", $card['value'] ?? '');
						  $text = old("cards.$i.text", $card['text'] ?? '');
						@endphp

						{{-- single card wrapper: full width row --}}
						<div class="col-12 insight-card-wrapper">
						  <div class="card card-body border p-3 mb-3 insight-card">
							<div class="d-flex justify-content-between align-items-start mb-2">
							  <h6 class="mb-0">Card {{ $loop->iteration }}</h6>
							  <button type="button" class="btn btn-sm btn-outline-danger remove-card {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
							</div>

								  {{-- card value input --}}
								  <div class="mb-2">
							  <label class="form-control-label">Value</label>
							  <input
								type="text"
								name="meta[cards][{{ $i }}][value]"
								class="form-control js-editable @error('meta.cards.' . $i . '.value') is-invalid @enderror"
								value="{{ $value }}"
								{{ $startInEdit ? '' : 'disabled' }}
							  />
							  @error('meta.cards.' . $i . '.value')
								<div class="invalid-feedback">{{ $message }}</div>
							  @enderror
							</div>

								  {{-- card text input --}}
								  <div>
							  <label class="form-control-label">Text</label>
									<textarea
									  name="meta[cards][{{ $i }}][text]"
									  rows="3"
									  class="form-control js-editable @error('meta.cards.' . $i . '.text') is-invalid @enderror"
									  {{ $startInEdit ? '' : 'disabled' }}
									>{{ $text }}</textarea>
									  @error('meta.cards.' . $i . '.text')
										<div class="invalid-feedback">{{ $message }}</div>
									  @enderror
							</div>
						  </div>
						</div>
					  @endforeach
					@else
					  {{-- Empty state: show one placeholder card by default
						  (admin can click Edit to add more) --}}
					  <div class="col-12 insight-card-wrapper">
						<div class="card card-body border p-3 mb-3 insight-card">
						  <div class="d-flex justify-content-between align-items-start mb-2">
							<h6 class="mb-0">Card 1</h6>
							<button type="button" class="btn btn-sm btn-outline-danger remove-card d-none" disabled>Remove</button>
									  </div>

						  <div class="mb-2">
							<label class="form-control-label">Value</label>
							<input
							  type="text"
							  name="meta[cards][0][value]"
							  class="form-control js-editable"
							  value=""
							  {{ $startInEdit ? '' : 'disabled' }}
							/>
						  </div>

						  <div>
							<label class="form-control-label">Text</label>
							<textarea
							  name="meta[cards][0][text]"
							  rows="3"
							  class="form-control js-editable"
							  {{ $startInEdit ? '' : 'disabled' }}
							></textarea>
						  </div>
						</div>
					  </div>

					  {{-- Empty state: show one placeholder card --}}
					  <div class="col-12 insight-card-wrapper">
						<div class="card card-body border p-3 mb-3 insight-card">
						  <div class="d-flex justify-content-between align-items-start mb-2">
							<h6 class="mb-0">Card 1</h6>
							<button type="button" class="btn btn-sm btn-outline-danger remove-card d-none" disabled>Remove</button>
						  </div>

						  <div class="mb-2">
							<label class="form-control-label">Value</label>
							<input
							  type="text"
							  name="meta[cards][0][value]"
							  class="form-control js-editable"
							  value=""
							  {{ $startInEdit ? '' : 'disabled' }}
							/>
						  </div>

						  <div>
							<label class="form-control-label">Text</label>
							<textarea
							  name="meta[cards][0][text]"
							  rows="3"
							  class="form-control js-editable"
							  {{ $startInEdit ? '' : 'disabled' }}
							></textarea>
						  </div>
						</div>
					  </div>
					@endif
				  </div>
				</div>
			  </div>

			  <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="insights-actions">
				<button type="submit" class="btn bg-gradient-success mb-0">Save</button>
				<button type="button" id="insights-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
			  </div>
			</form>
		  </div>
		</div>
	  </div>
	</div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
	// JS: manage edit mode, add/remove cards, renumbering and cancel revert
	document.addEventListener('DOMContentLoaded', function () {
	  // find important elements once
	  var form = document.getElementById('insights-form');
	  if (!form) return;

	  var editBtn = document.getElementById('insights-edit-btn');
	  var cancelBtn = document.getElementById('insights-cancel-btn');
	  var actions = document.getElementById('insights-actions');
	  var addBtn = document.getElementById('add-card-btn');
	  var cardsContainer = document.getElementById('cards-container');
	  var editable = function() { return [].slice.call(form.querySelectorAll('.js-editable')); };

	  // keep a snapshot of current DOM & values so Cancel can restore them
	  var originalCardsHtml = cardsContainer ? cardsContainer.innerHTML : '';
	  var originalValues = {};
	  editable().forEach(function (el) {
		// store non-file field values by name
		originalValues[el.name] = (el.type === 'file') ? null : el.value;
	  });

	  // Toggle UI between read-only and edit mode
	  function setEditMode(enabled) {
		// enable/disable all inputs marked editable
		editable().forEach(function (el) { el.disabled = !enabled; });

		// show or hide the Edit button and action buttons
		if (editBtn) editBtn.classList.toggle('d-none', enabled);
		if (actions) actions.classList.toggle('d-none', !enabled);

		// show/hide add and remove controls
		if (addBtn) { addBtn.classList.toggle('d-none', !enabled); addBtn.disabled = !enabled; }
		var removes = cardsContainer.querySelectorAll('.remove-card');
		removes.forEach(function (btn) {
		  btn.classList.toggle('d-none', !enabled);
		  btn.disabled = !enabled;
		});
	  }

	  // Ensure card inputs are sequentially named: meta[cards][0]..meta[cards][n]
	  function reindexCards() {
		var wrappers = cardsContainer.querySelectorAll('.insight-card-wrapper');
		wrappers.forEach(function (wrapper, idx) {
		  var card = wrapper.querySelector('.insight-card');
		  var heading = card ? card.querySelector('h6') : null;
		  if (heading) heading.textContent = 'Card ' + (idx + 1);

		  // rename inputs so backend receives a tight numeric array
		  var valueInput = card ? card.querySelector('input') : null;
		  var textInput = card ? card.querySelector('textarea') : null;
		  if (valueInput) valueInput.setAttribute('name', 'meta[cards][' + idx + '][value]');
		  if (textInput) textInput.setAttribute('name', 'meta[cards][' + idx + '][text]');
		});
	  }

	  // attach click handlers on remove buttons (idempotent)
	  function bindRemoveButtons() {
		var removes = cardsContainer.querySelectorAll('.remove-card');
		removes.forEach(function (btn) {
		  btn.removeEventListener('click', removeCardHandler);
		  btn.addEventListener('click', removeCardHandler);
		});
	  }

	  // remove one card from DOM and then reindex
	  function removeCardHandler(e) {
		var btn = e.currentTarget;
		var wrapper = btn.closest('.insight-card-wrapper');
		if (wrapper) {
		  wrapper.parentNode.removeChild(wrapper);
		  reindexCards();
		}
	  }

	  // build DOM nodes for a new card. Keep markup simple and consistent with server naming.
	  function buildCardHtml(idx, value, text) {
		var wrapper = document.createElement('div');
		wrapper.className = 'card card-body border p-3 mb-3 insight-card';

		var header = document.createElement('div'); header.className = 'd-flex justify-content-between align-items-start mb-2';
		var h = document.createElement('h6'); h.className = 'mb-0'; h.textContent = 'Card ' + (idx + 1);
		var removeBtn = document.createElement('button'); removeBtn.type = 'button'; removeBtn.className = 'btn btn-sm btn-outline-danger remove-card'; removeBtn.textContent = 'Remove';
		header.appendChild(h); header.appendChild(removeBtn);

		// value input
		var valueDiv = document.createElement('div'); valueDiv.className = 'mb-2';
		var valueLabel = document.createElement('label'); valueLabel.className = 'form-control-label'; valueLabel.textContent = 'Value';
		var valueInput = document.createElement('input'); valueInput.type = 'text'; valueInput.name = 'meta[cards][' + idx + '][value]'; valueInput.className = 'form-control js-editable'; valueInput.value = value || '';
		valueDiv.appendChild(valueLabel); valueDiv.appendChild(valueInput);

		// text textarea
		var textDiv = document.createElement('div');
		var textLabel = document.createElement('label'); textLabel.className = 'form-control-label'; textLabel.textContent = 'Text';
		var textArea = document.createElement('textarea'); textArea.name = 'meta[cards][' + idx + '][text]'; textArea.rows = 3; textArea.className = 'form-control js-editable'; textArea.textContent = text || '';
		textDiv.appendChild(textLabel); textDiv.appendChild(textArea);

		wrapper.appendChild(header); wrapper.appendChild(valueDiv); wrapper.appendChild(textDiv);
		return wrapper;
	  }

	  // when Edit is clicked -> enable inputs
	  if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });

	  // Cancel -> restore original HTML and primitive input values
	  if (cancelBtn) cancelBtn.addEventListener('click', function () {
		if (cardsContainer) cardsContainer.innerHTML = originalCardsHtml; // restore DOM
		Object.keys(originalValues).forEach(function (name) {
		  var el = form.querySelector('[name="' + name + '"]');
		  if (el && el.type !== 'file') el.value = originalValues[name];
		});
		bindRemoveButtons(); reindexCards(); setEditMode(false);
	  });

	  // Add card button -> create wrapper, append, then rebind
	  if (addBtn) addBtn.addEventListener('click', function () {
		var count = cardsContainer.querySelectorAll('.insight-card-wrapper').length;
		var newCard = buildCardHtml(count, '', '');
		var wrapper = document.createElement('div'); wrapper.className = 'col-12 insight-card-wrapper'; wrapper.appendChild(newCard);
		cardsContainer.appendChild(wrapper);
		reindexCards(); bindRemoveButtons(); setEditMode(true);
	  });

	  // initial setup: attach handlers and renumber
	  bindRemoveButtons();
	  reindexCards();

	  // set initial edit mode according to whether there were validation errors
	  setEditMode({{ $startInEdit ? 'true' : 'false' }});
	});
  </script>
@endsection

