@extends('layouts.user_type.auth')

@section('content')
  @php
    $startInEdit = $errors->any();
    $meta = is_array($section->meta) ? $section->meta : [];
    $videoUrl = $meta['video_url'] ?? $section->background_video;
    $endImage = $meta['end_image'] ?? null;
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
              <h6 class="mb-0">Partnership section</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="partnership-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
            </div>
          </div>

          <div class="card-body">
            <form id="partnership-form" action="{{ url('admins/sections/' . $name) }}" method="POST" enctype="multipart/form-data">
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
                    <label class="form-control-label d-block">Image</label>
                    <img id="partnership-image-preview" src="{{ !empty($section->background_image) ? media_url($section->background_image) : '' }}" alt="Partnership image" class="img-fluid border-radius-lg shadow-sm mb-2 {{ !empty($section->background_image) ? '' : 'd-none' }}" style="max-height:180px;" />
                    <input id="image" name="image" type="file" class="form-control js-editable" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-control-label d-block">Video</label>
                    <video id="partnership-video-preview" class="w-100 border-radius-lg shadow-sm mb-2 {{ !empty($videoUrl) ? '' : 'd-none' }}" style="max-height:180px;" controls>
                      @if(!empty($videoUrl))
                        <source src="{{ media_url($videoUrl) }}" />
                      @endif
                    </video>
                    <input id="video" name="video" type="file" class="form-control js-editable" accept="video/mp4,video/webm,video/ogg" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-control-label d-block">End Image</label>
                    <img id="partnership-end-image-preview" src="{{ !empty($endImage) ? media_url($endImage) : '' }}" alt="End image" class="img-fluid border-radius-lg shadow-sm mb-2 {{ !empty($endImage) ? '' : 'd-none' }}" style="max-height:180px;" />
                    <input id="end_image" name="end_image" type="file" class="form-control js-editable" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('end_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

              </div>

              <div class="row mt-3">
                <div class="col-12">
                  <div class="form-group">
                    <label class="form-control-label d-block">Background Media (Mobile)</label>
                    <div class=" row mb-3">
                        <div class="col-md-6">
                            <img id="partnership-image-mobile-preview" src="{{ !empty($meta['background_image_mobile'] ?? null) ? media_url($meta['background_image_mobile']) : '' }}" alt="Partnership mobile image" class="img-fluid border-radius-lg shadow-sm mb-2 {{ !empty($meta['background_image_mobile'] ?? null) ? '' : 'd-none' }}" style="max-height:180px;" />
                        </div>
                        <div class="col-md-6">
                          <video id="partnership-video-mobile-preview" class="w-100 border-radius-lg shadow-sm mb-2 {{ !empty($meta['background_video_mobile'] ?? null) ? '' : 'd-none' }}" style="max-height:180px;" controls>
                            @if(!empty($meta['background_video_mobile']))
                              <source src="{{ media_url($meta['background_video_mobile']) }}" />
                            @endif
                          </video>
                        </div>
                    </div>
                    <div class="row g-2">
                      <div class="col-md-6">
                        <label class="form-control-label d-block">Mobile Image</label>
                        <input id="background_image_mobile" name="background_image_mobile" type="file" class="form-control js-editable" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
                        @error('background_image_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
                      <div class="col-md-6">
                        <label class="form-control-label d-block">Mobile Video</label>
                        <input id="background_video_mobile" name="background_video_mobile" type="file" class="form-control js-editable" accept="video/mp4,video/webm,video/ogg" {{ $startInEdit ? '' : 'disabled' }} />
                        @error('background_video_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      </div>
                    </div>
                    <p class="text-xs text-secondary mt-1 mb-0">Mobile image or MP4/WebM/Ogg video up to 50MB.</p>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="partnership-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="partnership-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- include shared helpers and small initializer for previews --}}
  <script src="{{ asset('js/admin-sections.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var editor = new SectionEditor({
        formSelector: '#partnership-form',
        editBtnSelector: '#partnership-edit-btn',
        cancelBtnSelector: '#partnership-cancel-btn',
        actionsSelector: '#partnership-actions',
        startInEdit: {{ $startInEdit ? 'true' : 'false' }}
      });
        editor.init();

        // bind previews for the partnership media inputs
        var imageInput = document.getElementById('image');
        var videoInput = document.getElementById('video');
        var endImageInput = document.getElementById('end_image');
        var backgroundImageMobileInput = document.getElementById('background_image_mobile');
        var backgroundVideoMobileInput = document.getElementById('background_video_mobile');

        var imagePreview = document.getElementById('partnership-image-preview');
        var videoPreview = document.getElementById('partnership-video-preview');
        var endImagePreview = document.getElementById('partnership-end-image-preview');
        var mobileImagePreview = document.getElementById('partnership-image-mobile-preview');
        var mobileVideoPreview = document.getElementById('partnership-video-mobile-preview');

        // keep original preview sources so Cancel can restore them
        var originalPreviews = {
          image: imagePreview ? imagePreview.getAttribute('src') || '' : '',
          video: (videoPreview && videoPreview.querySelector('source')) ? (videoPreview.querySelector('source').getAttribute('src') || '') : '',
          endImage: endImagePreview ? endImagePreview.getAttribute('src') || '' : '',
          mobileImage: mobileImagePreview ? mobileImagePreview.getAttribute('src') || '' : '',
          mobileVideo: (mobileVideoPreview && mobileVideoPreview.querySelector('source')) ? (mobileVideoPreview.querySelector('source').getAttribute('src') || '') : ''
        };

        function resetPreview(preview, src) {
          if (!preview) return;
          if (preview.tagName === 'VIDEO') {
            var sourceEl = preview.querySelector('source');
            if (!sourceEl) { sourceEl = document.createElement('source'); preview.appendChild(sourceEl); }
            if (src) { sourceEl.setAttribute('src', src); preview.load(); preview.classList.remove('d-none'); }
            else { sourceEl.setAttribute('src', ''); preview.load(); preview.classList.add('d-none'); }
            return;
          }
          if (src) { preview.src = src; preview.classList.remove('d-none'); }
          else { preview.src = ''; preview.classList.add('d-none'); }
        }

        // per-input bindings
        if (imageInput && imagePreview) {
          imageInput.addEventListener('change', function () {
            var f = imageInput.files && imageInput.files[0]; if (!f) return;
            imagePreview.src = URL.createObjectURL(f); imagePreview.classList.remove('d-none');
          });
        }
        if (endImageInput && endImagePreview) {
          endImageInput.addEventListener('change', function () {
            var f = endImageInput.files && endImageInput.files[0]; if (!f) return;
            endImagePreview.src = URL.createObjectURL(f); endImagePreview.classList.remove('d-none');
          });
        }
        if (videoInput && videoPreview) {
          videoInput.addEventListener('change', function () {
            var f = videoInput.files && videoInput.files[0]; if (!f) return;
            var sourceEl = videoPreview.querySelector('source'); if (!sourceEl) { sourceEl = document.createElement('source'); videoPreview.appendChild(sourceEl); }
            sourceEl.setAttribute('src', URL.createObjectURL(f)); videoPreview.load(); videoPreview.classList.remove('d-none');
          });
        }
        if (backgroundImageMobileInput && mobileImagePreview) {
          backgroundImageMobileInput.addEventListener('change', function () {
            var f = backgroundImageMobileInput.files && backgroundImageMobileInput.files[0]; if (!f) return;
            mobileImagePreview.src = URL.createObjectURL(f); mobileImagePreview.classList.remove('d-none');
            if (mobileVideoPreview) mobileVideoPreview.classList.add('d-none');
          });
        }
        if (backgroundVideoMobileInput && mobileVideoPreview) {
          backgroundVideoMobileInput.addEventListener('change', function () {
            var f = backgroundVideoMobileInput.files && backgroundVideoMobileInput.files[0]; if (!f) return;
            var s = mobileVideoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); mobileVideoPreview.appendChild(s); }
            s.setAttribute('src', URL.createObjectURL(f)); mobileVideoPreview.load(); mobileVideoPreview.classList.remove('d-none');
            if (mobileImagePreview) mobileImagePreview.classList.add('d-none');
          });
        }

        // also restore previews when Cancel is clicked (editor.restore handles inputs/DOM)
        var cancelBtn = document.getElementById('partnership-cancel-btn');
        if (cancelBtn) {
          cancelBtn.addEventListener('click', function () {
              resetPreview(imagePreview, originalPreviews.image);
              resetPreview(videoPreview, originalPreviews.video);
              resetPreview(endImagePreview, originalPreviews.endImage);
              resetPreview(mobileImagePreview, originalPreviews.mobileImage);
              resetPreview(mobileVideoPreview, originalPreviews.mobileVideo);
          });
        }
      });
    </script>
@endsection

