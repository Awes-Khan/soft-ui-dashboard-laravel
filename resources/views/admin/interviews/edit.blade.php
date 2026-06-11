@extends('layouts.user_type.auth')

@section('content')

  <main class="main-content position-relative max-height-vh-100 h-100 mt-1 border-radius-lg ">
    <div class="container-fluid py-4">
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header pb-0 d-flex align-items-center">
              <div>
                <h6 class="mb-0">Edit Interview</h6>
                <p class="text-sm mb-0">Modify interview details</p>
              </div>
              <div class="ms-auto">
                <a href="{{ url('admins/interviews') }}" class="btn btn-sm btn-outline-secondary">Back to list</a>
              </div>
            </div>
            <div class="card-body">
              @php $meta = is_array($interview->meta) ? $interview->meta : []; @endphp
              <form id="interview-form" action="{{ url('admins/interviews/' . $interview->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row">
                  <div class="col-md-6">
                    <div class="mb-3">
                      <label class="form-label">Title</label>
                      <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $interview->title) }}" required />
                      @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Speaker Name</label>
                      <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $interview->name) }}" required />
                      @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Designation</label>
                      <input name="designation" class="form-control @error('designation') is-invalid @enderror" value="{{ old('designation', $interview->designation) }}" />
                      @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Video URL</label>
                      <input name="video_url" class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $interview->video_url) }}" placeholder="https://..." />
                      <div class="form-text text-xs text-muted">Paste a public Interview video URL.</div>
                      @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                      @if(!empty($interview->video_url))
                        <div class="mt-2">
                          <a href="{{ media_url($interview->video_url) }}" target="_blank">Current URL</a>
                        </div>
                      @endif
                    </div>

                  </div>

                  <div class="col-md-6">
                    <div class="mb-3 preview-wrapper">
                      <label class="form-label">Thumbnail (image)</label>
                      <input type="file" name="thumbnail" class="form-control resource-file-input @error('thumbnail') is-invalid @enderror" accept="image/*" />
                      <div class="form-text text-xs text-muted">Recommended size: 800x450</div>
                      @error('thumbnail')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        @if(!empty($interview->thumbnail))
                        <img src="{{ media_url($interview->thumbnail) }}" alt="thumbnail" class="resource-bg-img mt-2 border-radius-lg" style="max-width:200px;" />
                      @else
                        <img src="" alt="thumbnail" class="resource-bg-img mt-2 border-radius-lg d-none" style="max-width:200px;" />
                      @endif
                    </div>

                    <div class="mb-3 preview-wrapper">
                      <label class="form-label">Vertical Thumbnail (for homepage)</label>
                      <input type="file" id="meta_vertical_thumbnail" name="vertical_thumbnail" class="form-control resource-file-input @error('vertical_thumbnail') is-invalid @enderror" accept="image/*" />
                      <div class="form-text text-xs text-muted">Vertical image used on homepage cards (stored in meta)</div>
                      @error('vertical_thumbnail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(!empty($meta['vertical_thumbnail']))
                        <img id="meta_vertical_preview" src="{{ media_url($meta['vertical_thumbnail']) }}" alt="vertical thumbnail" class="resource-bg-img mt-2 border-radius-lg" style="max-width:120px;" />
                      @else
                        <img id="meta_vertical_preview" src="" alt="vertical thumbnail" class="resource-bg-img mt-2 border-radius-lg d-none" style="max-width:120px;" />
                      @endif
                    </div>

                    <div class="mb-3 form-check">
                      <input type="checkbox" name="is_active" class="form-check-input" id="is_active" {{ old('is_active', $interview->is_active) ? 'checked' : '' }}>
                      <label class="form-check-label" for="is_active">Active</label>
                    </div>

                    <div class="mb-3">
                      <label class="form-label">Slug (optional)</label>
                      <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $interview->slug) }}" />
                      @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label">Short Description</label>
                  <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $interview->description) }}</textarea>
                  @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <h6 class="mb-2">Meta</h6>
                <div class="row">
                  <div class="col-md-3">
                    <div class="mb-3">
                      <label class="form-label">Featured for Home</label>
                      <div class="form-check">
                        @php $currentFeatured = isset($meta['featured_home']) && $meta['featured_home']; $canFeature = (isset($featuredCount) ? $featuredCount : 0) <= (int)config('settings.max_featured_interviews', 6); @endphp
                        <input type="checkbox" name="meta[featured_home]" value="1" class="form-check-input" id="meta_featured_home" {{ old('meta.featured_home', $currentFeatured) ? 'checked' : '' }} {{ ($currentFeatured || $canFeature) ? '' : 'disabled' }} title="{{ ($currentFeatured || $canFeature) ? '' : 'Maximum featured interviews reached' }}">
                        <label class="form-check-label" for="meta_featured_home">Yes</label>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-3">
                    <div class="mb-3">
                      <label class="form-label">Featured Order</label>
                      <input name="meta[featured_order]" type="number" class="form-control" id="meta_featured_order" value="{{ old('meta.featured_order', $meta['featured_order'] ?? $nextFeaturedOrder ?? '') }}" {{ old('meta.featured_home', $currentFeatured) ? '' : 'disabled' }}>
                    </div>
                  </div>

                  <div class="col-md-3">
                    <div class="mb-3">
                      <label class="form-label">Sort Order</label>
                      <input name="meta[sort_order]" type="number" class="form-control" value="{{ old('meta.sort_order', $meta['sort_order'] ?? $nextSortOrder ?? '') }}">
                    </div>
                  </div>

                  <div class="col-md-3">
                    <div class="mb-3">
                      <label class="form-label">Duration</label>
                      <input name="meta[duration]" class="form-control" value="{{ old('meta.duration', $meta['duration'] ?? '') }}">
                    </div>
                  </div>
                </div>

                <div class="d-flex gap-2 justify-content-end align-items-center">
                  <button class="btn btn-sm btn-secondary py-1 px-3" type="button" onclick="window.location='{{ url('admins/interviews') }}'">Cancel</button>
                  <button class="btn btn-sm btn-primary py-1 px-3" type="submit">Save Changes</button>
                </div>

              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

@endsection

@push('dashboard')
<script src="{{ asset('js/admin-sections.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  try{
    var editor = new SectionEditor({
      formSelector: '#interview-form',
      containerSelector: '#interview-form',
      wrapperClass: 'preview-wrapper'
    });
    editor.init();
  } catch(e){ console.warn(e); }
});
// toggle featured order enable/disable
document.addEventListener('DOMContentLoaded', function(){
  var chk = document.getElementById('meta_featured_home');
  var order = document.getElementById('meta_featured_order');
  var vinput = document.getElementById('meta_vertical_thumbnail');
  var vpreview = document.getElementById('meta_vertical_preview');
  if(!chk || !order) return;
  function sync(){
    var disabled = !chk.checked;
    order.disabled = disabled;
    if(vinput) vinput.disabled = disabled;
    if(vpreview) { if(disabled) vpreview.classList.add('d-none'); else vpreview.classList.remove('d-none'); }
  }
  chk.addEventListener('change', sync);
  sync();
});
</script>
@endpush
