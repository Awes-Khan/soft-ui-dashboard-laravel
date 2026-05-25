@extends('layouts.user_type.auth')

@section('content')
  @php
    $startInEdit = $errors->any();
    $meta = is_array($section->meta) ? $section->meta : [];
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
              <h6 class="mb-0">Landing section</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="landing-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
            </div>
          </div>

          <div class="card-body">
            <form id="landing-form" action="{{ url('admins/sections/' . $name) }}" method="POST" enctype="multipart/form-data">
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
                    <input id="title" name="title" type="text" class="form-control @error('title') is-invalid @enderror js-editable" value="{{ old('title', $section->title) }}" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="meta_search_placeholder" class="form-control-label">Search Placeholder</label>
                    <input id="meta_search_placeholder" name="meta[search_placeholder]" type="text" class="form-control @error('meta.search_placeholder') is-invalid @enderror js-editable" value="{{ old('meta.search_placeholder', ($meta['search_placeholder'] ?? '')) }}" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('meta.search_placeholder')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="form-group">
                    <label for="content" class="form-control-label">Content</label>
                    <textarea id="content" name="content" rows="5" class="form-control @error('content') is-invalid @enderror js-editable" {{ $startInEdit ? '' : 'disabled' }}>{{ old('content', $section->content) }}</textarea>
                    @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="form-group">
                    <label class="form-control-label d-block">Background Media</label>

                    <div class="btn-group mb-3" role="group" aria-label="Media type">
                      <button type="button" id="media-kind-image" class="btn btn-sm btn-outline-secondary mb-0 js-editable-btn">Image</button>
                      <button type="button" id="media-kind-video" class="btn btn-sm btn-outline-secondary mb-0 js-editable-btn">Video</button>
                    </div>

                    <div class="mb-3">
                      <img id="landing-image-preview" src="{{ !empty($section->background_image) ? media_url($section->background_image) : '' }}" alt="Background image" class="img-fluid border-radius-lg shadow-sm {{ (!empty($section->background_image) ? '' : 'd-none') }}" style="max-height: 220px;" />

                      <video id="landing-video-preview" class="w-100 border-radius-lg shadow-sm {{ (!empty($section->background_video) ? '' : 'd-none') }}" style="max-height: 220px;" controls>
                        @if (!empty($section->background_video))
                          <source src="{{ media_url($section->background_video) }}" />
                        @endif
                      </video>

                    </div>

                    <input id="media" name="media" type="file" class="form-control @error('media') is-invalid @enderror js-editable" accept="image/*,video/*" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('media')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <p class="text-xs text-secondary mt-1 mb-0">Image or MP4/WebM/Ogg video up to 50MB.</p>

                  </div>
                </div>
              </div>

              <div class="row mt-3">
                <div class="col-12">
                  <div class="form-group">
                    <label class="form-control-label d-block">Background Media (Mobile)</label>

                    <div class="btn-group mb-3" role="group" aria-label="Mobile media type">
                      <button type="button" id="media-kind-image-mobile" class="btn btn-sm btn-outline-secondary mb-0 js-editable-btn">Image</button>
                      <button type="button" id="media-kind-video-mobile" class="btn btn-sm btn-outline-secondary mb-0 js-editable-btn">Video</button>
                    </div>

                    <div class="mb-3">
                      <img id="landing-image-mobile-preview" src="{{ !empty($meta['background_image_mobile'] ?? null) ? media_url($meta['background_image_mobile']) : '' }}" alt="Mobile background image" class="img-fluid border-radius-lg shadow-sm {{ (!empty($meta['background_image_mobile'] ?? null) ? '' : 'd-none') }} mb-2" style="max-height:220px;" />

                      <video id="landing-mobile-preview" class="w-100 border-radius-lg shadow-sm {{ (!empty($meta['background_video_mobile'] ?? null) ? '' : 'd-none') }}" style="max-height:240px;" controls>
                        @if (!empty($meta['background_video_mobile']))
                          <source src="{{ media_url($meta['background_video_mobile']) }}" />
                        @endif
                      </video>
                    </div>

                    <input id="media_mobile" name="media_mobile" type="file" class="form-control @error('media_mobile') is-invalid @enderror js-editable" accept="image/*,video/*" {{ $startInEdit ? '' : 'disabled' }} />
                    @error('media_mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <input type="hidden" id="media_kind_mobile" name="media_kind_mobile" value="{{ old('media_kind_mobile', (!empty($meta['background_video_mobile']) ? 'video' : 'image')) }}" />
                    <p class="text-xs text-secondary mt-1 mb-0">Mobile image or MP4/WebM/Ogg video up to 50MB.</p>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 {{ $startInEdit ? '' : 'd-none' }}" id="landing-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="landing-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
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
      var editor = new SectionEditor({
        formSelector: '#landing-form',
        editBtnSelector: '#landing-edit-btn',
        cancelBtnSelector: '#landing-cancel-btn',
        actionsSelector: '#landing-actions',
        startInEdit: {{ $startInEdit ? 'true' : 'false' }}
      });
      editor.init();

      var imagePreview = document.getElementById('landing-image-preview');
      var videoPreview = document.getElementById('landing-video-preview');
      var mobilePreviewCard = document.getElementById('landing-mobile-preview');
      var mobileImagePreview = document.getElementById('landing-image-mobile-preview');
      var mediaMobileInput = document.getElementById('media_mobile');
      var mediaKindMobileInput = document.getElementById('media_kind_mobile');
      var mediaKindImageMobileBtn = document.getElementById('media-kind-image-mobile');
      var mediaKindVideoMobileBtn = document.getElementById('media-kind-video-mobile');
      var mediaInput = document.getElementById('media');
      var mediaKindInput = document.getElementById('media_kind');
      var mediaKindImageBtn = document.getElementById('media-kind-image');
      var mediaKindVideoBtn = document.getElementById('media-kind-video');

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

      function setMediaKindMobile(kind) {
        if (!mediaKindMobileInput) return;
        mediaKindMobileInput.value = kind;
        if (mediaKindImageMobileBtn) {
          mediaKindImageMobileBtn.classList.toggle('btn-outline-secondary', kind !== 'image');
          mediaKindImageMobileBtn.classList.toggle('bg-gradient-primary', kind === 'image');
          mediaKindImageMobileBtn.classList.toggle('text-white', kind === 'image');
        }
        if (mediaKindVideoMobileBtn) {
          mediaKindVideoMobileBtn.classList.toggle('btn-outline-secondary', kind !== 'video');
          mediaKindVideoMobileBtn.classList.toggle('bg-gradient-primary', kind === 'video');
          mediaKindVideoMobileBtn.classList.toggle('text-white', kind === 'video');
        }
      }

      var originalPreviews = {
        image: imagePreview ? imagePreview.getAttribute('src') || '' : '',
        video: (videoPreview && videoPreview.querySelector('source')) ? (videoPreview.querySelector('source').getAttribute('src') || '') : '',
        mobile_video: (mobilePreviewCard && mobilePreviewCard.querySelector('source')) ? (mobilePreviewCard.querySelector('source').getAttribute('src') || '') : '',
        mobile_image: (mobileImagePreview) ? (mobileImagePreview.getAttribute('src') || '') : ''
      };

      if (mediaInput && imagePreview && videoPreview) {
        mediaInput.addEventListener('change', function () {
          var file = mediaInput.files && mediaInput.files[0]; if (!file) return;
          var isVideo = file.type && file.type.indexOf('video/') === 0;
          var url = URL.createObjectURL(file);
          if (isVideo) {
            imagePreview.classList.add('d-none');
            var sourceEl = videoPreview.querySelector('source'); if (!sourceEl) { sourceEl = document.createElement('source'); videoPreview.appendChild(sourceEl); }
            sourceEl.setAttribute('src', url); videoPreview.load(); videoPreview.classList.remove('d-none');
            setMediaKind('video');
          } else {
            videoPreview.classList.add('d-none'); imagePreview.src = url; imagePreview.classList.remove('d-none');
            setMediaKind('image');
          }
        });
      }

      if (mediaMobileInput && (mobilePreviewCard || mobileImagePreview)) {
        mediaMobileInput.addEventListener('change', function () {
          var file = mediaMobileInput.files && mediaMobileInput.files[0]; if (!file) return;
          var isVideo = file.type && file.type.indexOf('video/') === 0;
          var url = URL.createObjectURL(file);
          if (isVideo) {
            if (mobileImagePreview) mobileImagePreview.classList.add('d-none');
            if (mobilePreviewCard) {
              var s = mobilePreviewCard.querySelector('source'); if (!s) { s = document.createElement('source'); mobilePreviewCard.appendChild(s); }
              s.setAttribute('src', url); mobilePreviewCard.load(); mobilePreviewCard.classList.remove('d-none');
            }
            setMediaKindMobile('video');
          } else {
            if (mobilePreviewCard) mobilePreviewCard.classList.add('d-none');
            if (mobileImagePreview) { mobileImagePreview.src = url; mobileImagePreview.classList.remove('d-none'); }
            setMediaKindMobile('image');
          }
        });
      }

      var cancelBtn = document.getElementById('landing-cancel-btn');
      if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
          if (imagePreview) { imagePreview.src = originalPreviews.image; if (originalPreviews.image) imagePreview.classList.remove('d-none'); else imagePreview.classList.add('d-none'); }
          if (videoPreview) { var s = videoPreview.querySelector('source'); if (!s) { s = document.createElement('source'); videoPreview.appendChild(s); } s.setAttribute('src', originalPreviews.video); videoPreview.load(); if (originalPreviews.video) videoPreview.classList.remove('d-none'); else videoPreview.classList.add('d-none'); }
                          if (mobilePreviewCard) { var sm2 = mobilePreviewCard.querySelector('source'); if (!sm2) { sm2 = document.createElement('source'); mobilePreviewCard.appendChild(sm2); } sm2.setAttribute('src', originalPreviews.mobile_video); mobilePreviewCard.load(); if (originalPreviews.mobile_video) mobilePreviewCard.classList.remove('d-none'); else mobilePreviewCard.classList.add('d-none'); }
                          if (mobileImagePreview) { mobileImagePreview.src = originalPreviews.mobile_image; if (originalPreviews.mobile_image) mobileImagePreview.classList.remove('d-none'); else mobileImagePreview.classList.add('d-none'); }
        });
      }
              if (mediaKindInput) setMediaKind(mediaKindInput.value || '{{ $savedMediaKind }}');
              if (mediaKindMobileInput) setMediaKindMobile(mediaKindMobileInput.value || '{{ !empty($meta['background_video_mobile']) ? 'video' : 'image' }}');
      if (mediaKindImageBtn) mediaKindImageBtn.addEventListener('click', function () { setMediaKind('image'); });
      if (mediaKindVideoBtn) mediaKindVideoBtn.addEventListener('click', function () { setMediaKind('video'); });
              if (mediaKindImageMobileBtn) mediaKindImageMobileBtn.addEventListener('click', function () { setMediaKindMobile('image'); });
              if (mediaKindVideoMobileBtn) mediaKindVideoMobileBtn.addEventListener('click', function () { setMediaKindMobile('video'); });
    });
  </script>
@endsection



