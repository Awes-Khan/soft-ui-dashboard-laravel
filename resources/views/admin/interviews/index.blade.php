@extends('layouts.user_type.auth')

@section('content')

  <main class="main-content position-relative max-height-vh-100 h-100 mt-1 border-radius-lg ">
    <div class="container-fluid py-4">
  <!-- Page header -->
  <div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center">
      <h4 class="mb-0">Interviews Management</h4>
      <div>
        <a href="/admins/interviews/create" class="btn btn-sm btn-primary">Add Interview</a>
      </div>
    </div>
  </div>

  <!-- Controls: search / filter / manage featured -->
  <div class="row mb-3">
    <div class="col-md-8">
      <form method="get" class="d-flex">
        <input name="q" value="{{ $q ?? '' }}" class="form-control form-control-sm me-2" placeholder="Search title, speaker, designation" />
        <select name="filter" class="form-control form-control-sm me-2">
          <option value="">All</option>
          <option value="active" {{ (isset($filter) && $filter === 'active') ? 'selected' : '' }}>Active</option>
          <option value="featured" {{ (isset($filter) && $filter === 'featured') ? 'selected' : '' }}>Featured</option>
        </select>
        <button class="btn btn-sm btn-secondary">Search</button>
      </form>
    </div>
    <div class="col-md-4 text-end">
      <a href="#" class="btn btn-sm btn-outline-info">Manage Featured Top Six ({{ $featuredCount }})</a>
    </div>
  </div>

  <!-- Cards grid -->
  <div class="row">
    @forelse($interviews as $interview)
      <div class="col-12 col-md-6 mb-4">
        <div class="card h-100 shadow-sm overflow-hidden">
          <div class="row g-0 flex-column flex-md-row">
            <div class="col-md-5">
              <div class="position-relative">
                @if(!empty($interview->thumbnail))
                  <img src="{{ media_url($interview->thumbnail) }}" class="w-100 h-100 d-block" style="object-fit:cover;min-height:160px;" alt="{{ $interview->title }}">
                @else
                  <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="min-height:160px">No Image</div>
                @endif

                {{-- Active status overlay (top-left) --}}
                @if($interview->is_active)
                  <span class="position-absolute top-0 start-0 m-2 badge badge-status bg-success">Active</span>
                @else
                  <span class="position-absolute top-0 start-0 m-2 badge badge-status bg-secondary">Inactive</span>
                @endif

                {{-- Featured status overlay (top-right) --}}
                @if($interview->isFeatured())
                  <span class="position-absolute top-0 end-0 m-2 badge bg-warning text-dark badge-status">Featured @if($interview->featuredOrder()) #{{ $interview->featuredOrder() }} @endif</span>
                @endif
              </div>
            </div>
            <div class="col-md-7">
              <div class="card-body d-flex flex-column h-100">
                <h5 class="card-title mb-1">{{ $interview->title }}</h5>
                <p class="text-muted mb-1 small">{{ $interview->name }} @if($interview->designation) • {{ $interview->designation }} @endif</p>
                <p class="card-text text-sm mb-2">{{ \Illuminate\Support\Str::limit($interview->description, 180) }}</p>

                <div class="mt-auto d-flex justify-content-between align-items-center">
                  <div>
                    {{-- Status overlays are shown on the image --}}
                  </div>

                  <div class="d-flex gap-2 align-items-center">
                    {{-- Active / Deactive button: show Deactivate (dark) when active, Activate (green) when inactive --}}
                    @if($interview->is_active)
                      <button type="button" class="btn btn-sm btn-dark py-1 px-2" onclick="toggleActive({{ $interview->id }}, this)">Deactivate</button>
                    @else
                      <button type="button" class="btn btn-sm btn-success py-1 px-2" onclick="toggleActive({{ $interview->id }}, this)">Activate</button>
                    @endif

                    {{-- Featured / Unfeature button: show Unfeature (dark) when featured, Feature (yellow) when not --}}
                    @if($interview->isFeatured())
                      <button type="button" class="btn btn-sm btn-dark py-1 px-2" onclick="toggleFeature({{ $interview->id }}, this)">Unfeature</button>
                    @else
                      <button type="button" class="btn btn-sm btn-warning py-1 px-2" onclick="toggleFeature({{ $interview->id }}, this)">Feature</button>
                    @endif

                    <a href="/admins/interviews/{{ $interview->id }}/edit" class="btn btn-sm btn-gradient-edit py-1 px-2">Edit</a>
                    <button type="button" class="btn btn-sm btn-gradient-delete py-1 px-2" onclick="deleteInterview({{ $interview->id }}, this)">Delete</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="alert alert-info">No interviews found.</div>
      </div>
    @endforelse
  </div>
</div>

  </main>

@push('dashboard')
<style>
  /* status badge common styling */
  .badge-status{
    box-shadow: 0 1px 4px rgba(0,0,0,0.15);
    font-weight: 600;
  }
  /* (feature uses Bootstrap's bg-warning / btn-warning) */
  /* gradient styles for edit and delete buttons */
  .btn-gradient-edit{
    background: linear-gradient(90deg, #17a2b8 0%, #0dcaf0 100%);
    border: none;
    color: #fff;
  }
  .btn-gradient-edit:hover{
    filter: brightness(0.95);
  }
  .btn-gradient-delete{
    background: linear-gradient(90deg, #ff416c 0%, #ff4b2b 100%);
    border: none;
    color: #fff;
  }
  .btn-gradient-delete:hover{
    filter: brightness(0.95);
  }
</style>
<script>
  // Small helper for fetch with CSRF header
  async function csrfFetch(url, options = {}){
    options.headers = Object.assign({'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'}, options.headers || {});
    const res = await fetch(url, options);
    if (!res.ok) throw res;
    return res.json();
  }

  async function toggleActive(id){
    try{
      await csrfFetch(`/admins/interviews/${id}/toggle-active`, {method: 'POST'});
      location.reload();
    } catch(e){
      console.error(e);
      alert('Unable to toggle active state');
    }
  }

  async function toggleFeature(id){
    try{
      const res = await csrfFetch(`/admins/interviews/${id}/toggle-feature`, {method: 'POST'});
      if (!res.ok) { alert(res.message || 'Unable to toggle feature'); return; }
      location.reload();
    } catch(e){
      try { const j = await e.json(); alert(j.message || 'Unable to toggle feature'); } catch(_) { alert('Unable to toggle feature'); }
    }
  }

  async function deleteInterview(id){
    if (!confirm('Delete this interview?')) return;
    try{
      await csrfFetch(`/admins/interviews/${id}`, {method: 'DELETE'});
      location.reload();
    } catch(e){
      console.error(e);
      alert('Unable to delete interview');
    }
  }
</script>
@endpush


@endsection

