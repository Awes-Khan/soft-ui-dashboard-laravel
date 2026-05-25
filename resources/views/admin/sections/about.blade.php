@extends('layouts.user_type.auth')

@section('content')
  @php
    $startInEdit = $errors->any();
    $meta = is_array($section->meta) ? $section->meta : [];
    $title = old('title', $section->title);
    $content = old('content', $section->content);
    // controller stores uploaded file to $section->background_image
    $imagePath = old('image', $section->background_image ?? '');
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
              <h6 class="mb-0 text-capitalize">About section</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="about-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">
                Edit
              </button>
            </div>
          </div>

          <div class="card-body">
            <form id="about-form" action="{{ url('admins/sections/about') }}" method="POST" enctype="multipart/form-data">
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
                      rows="6"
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
                        <label for="content" class="form-control-label">Background Image</label>
                      <div class="d-flex align-items-start gap-3">
                        <div class="flex-shrink-0">
                          <img
                            id="about-image-preview"
                            src="{{ !empty($imagePath) ? media_url($imagePath) : '' }}"
                            alt="Background image"
                            class="img-fluid border-radius-lg shadow-sm {{ (!empty($imagePath) ? '' : 'd-none') }}"
                            style="max-height: 180px; max-width: 280px;"
                          />
                        </div>

                        <div class="flex-grow-1">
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
                          <p class="text-xs text-secondary mt-1 mb-0">Recommended size: suitable for your layout.</p>
                        </div>
                      </div>

                          <hr />

                          <label for="background_image_mobile" class="form-control-label mt-2">Mobile background image</label>
                          <div class="d-flex align-items-start gap-3">
                            <div class="flex-shrink-0">
                              <img
                                id="about-image-mobile-preview"
                                src="{{ !empty($meta['background_image_mobile'] ?? null) ? media_url($meta['background_image_mobile']) : '' }}"
                                alt="Mobile background image"
                                class="img-fluid border-radius-lg shadow-sm mb-2 {{ !empty($meta['background_image_mobile'] ?? null) ? '' : 'd-none' }}"
                                style="max-height: 120px;"
                              />
                            </div>
                            <div class="flex-grow-1">
                              <input
                                id="background_image_mobile"
                                name="background_image_mobile"
                                type="file"
                                class="form-control @error('background_image_mobile') is-invalid @enderror js-editable"
                                accept="image/*"
                                {{ $startInEdit ? '' : 'disabled' }}
                              />
                              @error('background_image_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                              <p class="text-xs text-secondary mt-1 mb-0">Recommended mobile image.</p>
                            </div>
                          </div>
                    </div>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="about-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="about-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
      // About section JS
      // - toggles edit mode
      // - shows image preview on file select
      // - restores previous values on cancel
      document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('about-form'); if (!form) return;
        var editBtn = document.getElementById('about-edit-btn');
        var cancelBtn = document.getElementById('about-cancel-btn');
        var actions = document.getElementById('about-actions');
        var editable = [].slice.call(form.querySelectorAll('.js-editable'));

        var imageInput = document.getElementById('image');
        var imagePreview = document.getElementById('about-image-preview');
        var mobileImageInput = document.getElementById('background_image_mobile');
        var mobileImagePreview = document.getElementById('about-image-mobile-preview');

        // snapshot original values for cancel
        var original = {};
        editable.forEach(function (el) { original[el.name] = (el.type === 'file') ? null : el.value; });
        var originalImageSrc = imagePreview ? imagePreview.getAttribute('src') || '' : '';
        var originalMobileImageSrc = mobileImagePreview ? mobileImagePreview.getAttribute('src') || '' : '';

        // enable/disable inputs and show/hide action buttons
        function setEditMode(enabled) {
          editable.forEach(function (el) { el.disabled = !enabled; });
          if (editBtn) editBtn.classList.toggle('d-none', enabled);
          if (actions) actions.classList.toggle('d-none', !enabled);
        }

        // restore preview image (or hide)
        function resetPreview(preview, src) {
          if (!preview) return;
          if (src) { preview.src = src; preview.classList.remove('d-none'); }
          else { preview.src = ''; preview.classList.add('d-none'); }
        }

        // revert form to original values
        function resetForm() {
          editable.forEach(function (el) { if (el.type === 'file') { el.value = ''; return; } if (typeof original[el.name] !== 'undefined') el.value = original[el.name]; });
          resetPreview(imagePreview, originalImageSrc);
          resetPreview(mobileImagePreview, originalMobileImageSrc);
        }

        if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });
        if (cancelBtn) cancelBtn.addEventListener('click', function () { resetForm(); setEditMode(false); });

        // live preview for image input
        if (imageInput && imagePreview) {
          imageInput.addEventListener('change', function () { var file = imageInput.files && imageInput.files[0]; if (!file) return; imagePreview.src = URL.createObjectURL(file); imagePreview.classList.remove('d-none'); });
        }

        // live preview for mobile image input
        if (mobileImageInput && mobileImagePreview) {
          mobileImageInput.addEventListener('change', function () { var file = mobileImageInput.files && mobileImageInput.files[0]; if (!file) return; mobileImagePreview.src = URL.createObjectURL(file); mobileImagePreview.classList.remove('d-none'); });
        }

        // set initial mode based on validation errors
        setEditMode({{ $startInEdit ? 'true' : 'false' }});
      });
    </script>
@endsection
