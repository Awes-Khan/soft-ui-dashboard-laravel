@extends('layouts.user_type.auth')

@section('content')
  @php
    $startInEdit = $errors->any();
    $meta = is_array($section->meta) ? $section->meta : [];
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
              <h6 class="mb-0 text-capitalize">Playbook Main Section</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="hero-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">
                Edit
              </button>
            </div>
          </div>

          <div class="card-body">
            <form id="hero-form" action="{{ url('admins/sections/playbook-main') }}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')

              @php
                $savedMediaKind = !empty($section->background_video) ? 'video' : 'image';
              @endphp

              <input type="hidden" id="media_kind" name="media_kind" value="{{ old('media_kind', $savedMediaKind) }}" />

              <div class="row">
                <div class="col-md-6">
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


                <div class="col-6">
                  <div class="form-group">
                    <label for="content" class="form-control-label">Content</label>
                    <textarea
                      id="content"
                      name="content"
                      rows="1"
                      class="form-control @error('content') is-invalid @enderror js-editable"
                      {{ $startInEdit ? '' : 'disabled' }}
                    >{{ old('content', $section->content) }}</textarea>
                    @error('content')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="form-group">
                    <label class="form-control-label d-block">Background Image</label>
                    <div class="mb-3">
                      <img
                        id="hero-image-preview"
                        src="{{ !empty($section->background_image) ? media_url($section->background_image) : '' }}"
                        alt="Background image"
                        class="img-fluid border-radius-lg shadow-sm {{ (!empty($section->background_image) ? '' : 'd-none') }}"
                        style="max-height: 220px;"
                      />
                    </div>
                    <input
                      id="image"
                      name="image"
                      type="file"
                      class="form-control @error('image') is-invalid @enderror js-editable"
                      accept="image/*"
                      {{ $startInEdit ? '' : 'disabled' }}
                    />
                    @error('image')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="text-xs text-secondary mt-1 mb-0">Image up to 50MB.</p>
                  </div>
                </div>
                <div class="col-12">
                  <div class="form-group">
                    <label class="form-control-label d-block">Background Video</label>
                    <div class="mb-3">
                      <video
                        id="hero-video-preview"
                        class="w-100 border-radius-lg shadow-sm {{ (!empty($section->background_video) ? '' : 'd-none') }}"
                        style="max-height: 220px;"
                        controls
                      >
                        @if (!empty($section->background_video))
                          <source src="{{ media_url($section->background_video) }}" />
                        @endif
                      </video>
                    </div>
                    <input
                      id="video"
                      name="video"
                      type="file"
                      class="form-control @error('video') is-invalid @enderror js-editable"
                      accept="video/*"
                      {{ $startInEdit ? '' : 'disabled' }}
                    />
                    @error('video')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="text-xs text-secondary mt-1 mb-0">MP4/WebM/Ogg video up to 50MB.</p>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 {{ $startInEdit ? '' : 'd-none' }}" id="hero-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="hero-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
    // JS for generic section editor (hero/edit fallback)
    // Handles: edit toggle, media picker preview, and cancel revert
    document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('hero-form');
      if (!form) return;

      // cache dom refs used by this script
      var editBtn = document.getElementById('hero-edit-btn');
      var cancelBtn = document.getElementById('hero-cancel-btn');
      var actions = document.getElementById('hero-actions');
      var editable = [].slice.call(form.querySelectorAll('.js-editable'));
      var editableButtons = [].slice.call(form.querySelectorAll('.js-editable-btn'));
      var imagePreview = document.getElementById('hero-image-preview');
      var videoPreview = document.getElementById('hero-video-preview');
      var mediaInput = document.getElementById('media');
      var mediaKindInput = document.getElementById('media_kind');
      var mediaKindImageBtn = document.getElementById('media-kind-image');
      var mediaKindVideoBtn = document.getElementById('media-kind-video');

      // snapshot current values so Cancel can put them back
      var original = {};
      editable.forEach(function (el) { original[el.name] = (el.type === 'file') ? null : el.value; });
      var originalPreviewSrc = imagePreview ? imagePreview.getAttribute('src') || '' : '';
      var originalVideoSrc = (videoPreview && videoPreview.querySelector('source')) ? (videoPreview.querySelector('source').getAttribute('src') || '') : '';

      // toggle media kind buttons style and hidden inputs
      function setMediaKind(kind) {
        if (!mediaKindInput) return;
        mediaKindInput.value = kind;
        if (mediaKindImageBtn) {
          mediaKindImageBtn.classList.toggle('btn-outline-secondary', kind !== 'image');
          mediaKindImageBtn.classList.toggle('bg-gradient-primary', kind === 'image');
          mediaKindImageBtn.classList.toggle('text-white', kind === 'image');
        }
        if (mediaKindVideoBtn) {
          mediaKindVideoBtn.classList.toggle('btn-outline-secondary', kind !== 'video');
          mediaKindVideoBtn.classList.toggle('bg-gradient-primary', kind === 'video');
          mediaKindVideoBtn.classList.toggle('text-white', kind === 'video');
        }
      }

      // enable/disable editables and toggle the action buttons
      function setEditMode(enabled) {
        editable.forEach(function (el) { el.disabled = !enabled; });
        editableButtons.forEach(function (btn) { btn.disabled = !enabled; });
        if (editBtn) editBtn.classList.toggle('d-none', enabled);
        if (actions) actions.classList.toggle('d-none', !enabled);
      }

      // restore form values to snapshot
      function resetForm() {
        editable.forEach(function (el) {
          if (el.type === 'file') { el.value = ''; return; }
          if (typeof original[el.name] !== 'undefined') el.value = original[el.name];
        });
        if (mediaKindInput && typeof original[mediaKindInput.name] !== 'undefined') setMediaKind(original[mediaKindInput.name]);

        // restore previews for image/video
        if (imagePreview && videoPreview) {
          if (mediaKindInput && mediaKindInput.value === 'video') {
            imagePreview.classList.add('d-none');
            if (originalVideoSrc) {
              var sourceEl = videoPreview.querySelector('source'); if (sourceEl) sourceEl.setAttribute('src', originalVideoSrc);
              videoPreview.load(); videoPreview.classList.remove('d-none');
            } else { videoPreview.classList.add('d-none'); }
          } else {
            videoPreview.classList.add('d-none');
            if (originalPreviewSrc) { imagePreview.src = originalPreviewSrc; imagePreview.classList.remove('d-none'); }
            else { imagePreview.src = ''; imagePreview.classList.add('d-none'); }
          }
        }
      }

      // wire up UI buttons
      if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });
      if (cancelBtn) cancelBtn.addEventListener('click', function () { resetForm(); setEditMode(false); });
      if (mediaKindImageBtn) mediaKindImageBtn.addEventListener('click', function () { setMediaKind('image'); });
      if (mediaKindVideoBtn) mediaKindVideoBtn.addEventListener('click', function () { setMediaKind('video'); });

      // live preview for media input: detect type and show image or video
      if (mediaInput && imagePreview && videoPreview) {
        mediaInput.addEventListener('change', function () {
          var file = mediaInput.files && mediaInput.files[0]; if (!file) return;
          var isVideo = file.type && file.type.indexOf('video/') === 0;
          setMediaKind(isVideo ? 'video' : 'image');
          var url = URL.createObjectURL(file);
          if (isVideo) {
            imagePreview.classList.add('d-none');
            var sourceEl = videoPreview.querySelector('source'); if (!sourceEl) { sourceEl = document.createElement('source'); videoPreview.appendChild(sourceEl); }
            sourceEl.setAttribute('src', url); videoPreview.load(); videoPreview.classList.remove('d-none');
          } else {
            videoPreview.classList.add('d-none'); imagePreview.src = url; imagePreview.classList.remove('d-none');
          }
        });
      }

      if (mediaKindInput) { original[mediaKindInput.name] = mediaKindInput.value; setMediaKind(mediaKindInput.value); }
      setEditMode({{ $startInEdit ? 'true' : 'false' }});
    });
  </script>
@endsection

