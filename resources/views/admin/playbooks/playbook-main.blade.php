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
                  <div class="form-group row">
                      <div class="col-6">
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
                      </div>
                      <div class="col-6">
                          <label class="form-control-label d-block">Background Video</label>
                          <div class="mb-3">
                              <video id="hero-video-preview" class="w-100 border-radius-lg shadow-sm {{ (!empty($section->background_video) ? '' : 'd-none') }}" style="max-height: 220px;" controls>
                                  @if (!empty($section->background_video))
                                      <source src="{{ media_url($section->background_video) }}" />
                                  @endif
                              </video>
                          </div>
                      </div>
                  </div>
                </div>
                <div class="col-12">
                  <div class="form-group row">
                      <div class="col-6">
                          <input
                            id="image"
                            name="image"
                            type="file"
                            class="form-control {{ $errors->has('image') ? 'is-invalid' : '' }} js-editable"
                            accept="image/*"
                            {{ $startInEdit ? '' : 'disabled' }}
                          />
                          @error('image')
                            <div class="invalid-feedback">{{ $message }}</div>
                          @enderror
                          <p class="text-xs text-secondary mt-1 mb-0">Image up to 50MB.</p>
                      </div>
                      <div class="col-6">
                          <input id="video" name="video" type="file" class="form-control {{ $errors->has('video') ? 'is-invalid' : '' }} js-editable" accept="video/*" {{ $startInEdit ? '' : 'disabled' }} />
                          @error('video') <div class="invalid-feedback">{{ $message }}</div> @enderror
                          <p class="text-xs text-secondary mt-1 mb-0">MP4/WebM/Ogg video up to 50MB.</p>
                      </div>

                      <div class="col-12 mt-2">
                        <label class="form-control-label d-block">Playbook video (optional)</label>
                        <input id="playbook_video" name="playbook_video" type="file" class="form-control js-editable {{ $errors->has('playbook_video') ? 'is-invalid' : '' }}" accept="video/*" {{ $startInEdit ? '' : 'disabled' }} />
                        @error('playbook_video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(!empty($meta['playbook_video']))
                          <div class="mt-2"><a href="{{ media_url($meta['playbook_video']) }}" target="_blank">Current playbook video</a></div>
                        @endif
                        <video id="playbook-video-preview" class="w-100 border-radius-lg shadow-sm mt-2 {{ (!empty($meta['playbook_video']) ? '' : 'd-none') }}" style="max-height:220px;" controls>
                          @if(!empty($meta['playbook_video']))
                            <source src="{{ media_url($meta['playbook_video']) }}" />
                          @endif
                        </video>
                      </div>

                    </div>
                  </div>
                <div class="col-12 mt-3">
                  <div class="p-3">
                    <h6 class="mb-2">Background Media (Mobile)</h6>
                    <div class="row mb-3">
                      <div class="col-md-6">
                        <img id="playbook-image-mobile-preview" src="{{ !empty($meta['background_image_mobile'] ?? null) ? media_url($meta['background_image_mobile']) : '' }}" alt="Mobile background image" class="img-fluid border-radius-lg shadow-sm mb-2 {{ (!empty($meta['background_image_mobile'] ?? null) ? '' : 'd-none') }}" style="max-height:180px;" />
                      </div>
                      <div class="col-md-6">
                        <video id="playbook-video-mobile-preview" class="w-100 border-radius-lg shadow-sm mb-2 {{ (!empty($meta['background_video_mobile'] ?? null) ? '' : 'd-none') }}" style="max-height:180px;" controls>
                          @if(!empty($meta['background_video_mobile']))
                            <source src="{{ media_url($meta['background_video_mobile']) }}" />
                          @endif
                        </video>
                      </div>
                    </div>

                    <div class="row g-2">
                      <div class="col-md-6">
                        <label class="form-control-label d-block">Mobile Image</label>
                        <input id="background_image_mobile" name="background_image_mobile" type="file" class="form-control js-editable {{ $errors->has('background_image_mobile') ? 'is-invalid' : '' }}" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
                        @error('background_image_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
                      <div class="col-md-6">
                        <label class="form-control-label d-block">Mobile Video</label>
                        <input id="background_video_mobile" name="background_video_mobile" type="file" class="form-control js-editable {{ $errors->has('background_video_mobile') ? 'is-invalid' : '' }}" accept="video/mp4,video/webm,video/ogg" {{ $startInEdit ? '' : 'disabled' }} />
                        @error('background_video_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
                    </div>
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
      var mobileImagePreview = document.getElementById('playbook-image-mobile-preview');
      var mobileVideoPreview = document.getElementById('playbook-video-mobile-preview');
      var playbookVideoPreview = document.getElementById('playbook-video-preview');
      var playbookVideoInput = document.getElementById('playbook_video');
      var backgroundImageMobileInput = document.getElementById('background_image_mobile');
      var backgroundVideoMobileInput = document.getElementById('background_video_mobile');

      // snapshot current values so Cancel can put them back
      var original = {};
      editable.forEach(function (el) { original[el.name] = (el.type === 'file') ? null : el.value; });
      var originalPreviewSrc = imagePreview ? imagePreview.getAttribute('src') || '' : '';
      var originalVideoSrc = (videoPreview && videoPreview.querySelector('source')) ? (videoPreview.querySelector('source').getAttribute('src') || '') : '';
      var originalMobileImageSrc = mobileImagePreview ? (mobileImagePreview.getAttribute('src') || '') : '';
      var originalMobileVideoSrc = (mobileVideoPreview && mobileVideoPreview.querySelector('source')) ? (mobileVideoPreview.querySelector('source').getAttribute('src') || '') : '';
      var originalPlaybookVideoSrc = (playbookVideoPreview && playbookVideoPreview.querySelector('source')) ? (playbookVideoPreview.querySelector('source').getAttribute('src') || '') : '';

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
        // restore mobile previews
        if (mobileImagePreview || mobileVideoPreview) {
          if (originalMobileVideoSrc && mobileVideoPreview) { var s = mobileVideoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); mobileVideoPreview.appendChild(s); } s.setAttribute('src', originalMobileVideoSrc); mobileVideoPreview.load(); mobileVideoPreview.classList.remove('d-none'); } else if (mobileVideoPreview) { mobileVideoPreview.classList.add('d-none'); }
          if (originalMobileImageSrc && mobileImagePreview) { mobileImagePreview.src = originalMobileImageSrc; mobileImagePreview.classList.remove('d-none'); } else if (mobileImagePreview) { mobileImagePreview.classList.add('d-none'); }
        }
        // restore playbook video preview
        if (playbookVideoPreview) {
          if (originalPlaybookVideoSrc) {
            var s = playbookVideoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); playbookVideoPreview.appendChild(s); }
            s.setAttribute('src', originalPlaybookVideoSrc); playbookVideoPreview.load(); playbookVideoPreview.classList.remove('d-none');
          } else { playbookVideoPreview.classList.add('d-none'); }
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

      if (backgroundImageMobileInput && mobileImagePreview) {
        backgroundImageMobileInput.addEventListener('change', function () { var f = backgroundImageMobileInput.files && backgroundImageMobileInput.files[0]; if (!f) return; mobileImagePreview.src = URL.createObjectURL(f); mobileImagePreview.classList.remove('d-none'); if (mobileVideoPreview) mobileVideoPreview.classList.add('d-none'); });
      }
      if (backgroundVideoMobileInput && mobileVideoPreview) {
        backgroundVideoMobileInput.addEventListener('change', function () { var f = backgroundVideoMobileInput.files && backgroundVideoMobileInput.files[0]; if (!f) return; var s = mobileVideoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); mobileVideoPreview.appendChild(s); } s.setAttribute('src', URL.createObjectURL(f)); mobileVideoPreview.load(); mobileVideoPreview.classList.remove('d-none'); if (mobileImagePreview) mobileImagePreview.classList.add('d-none'); });
      }

      if (playbookVideoInput && playbookVideoPreview) {
        playbookVideoInput.addEventListener('change', function () {
          var f = playbookVideoInput.files && playbookVideoInput.files[0]; if (!f) return;
          var s = playbookVideoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); playbookVideoPreview.appendChild(s); }
          s.setAttribute('src', URL.createObjectURL(f)); playbookVideoPreview.load(); playbookVideoPreview.classList.remove('d-none');
        });
      }

      if (mediaKindInput) { original[mediaKindInput.name] = mediaKindInput.value; setMediaKind(mediaKindInput.value); }
      setEditMode({{ $startInEdit ? 'true' : 'false' }});
    });
  </script>
@endsection

