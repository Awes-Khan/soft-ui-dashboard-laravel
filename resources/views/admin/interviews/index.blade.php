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
              @if(!empty($interview->thumbnail))
                <img src="{{ media_url($interview->thumbnail) }}" class="w-100 h-100 d-block" style="object-fit:cover;min-height:160px;" alt="{{ $interview->title }}">
              @else
                <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="min-height:160px">No Image</div>
              @endif
            </div>
            <div class="col-md-7">
              <div class="card-body d-flex flex-column h-100">
                <h5 class="card-title mb-1">{{ $interview->title }}</h5>
                <p class="text-muted mb-1 small">{{ $interview->name }} @if($interview->designation) • {{ $interview->designation }} @endif</p>
                <p class="card-text text-sm mb-2">{{ \Illuminate\Support\Str::limit($interview->description, 180) }}</p>

                <div class="mt-auto d-flex justify-content-between align-items-center">
                  <div>
                    @if($interview->is_active)
                      <span class="badge bg-success me-1">Active</span>
                    @else
                      <span class="badge bg-secondary me-1">Inactive</span>
                    @endif

                    @if($interview->isFeatured())
                      <span class="badge bg-warning text-dark">Featured @if($interview->featuredOrder()) #{{ $interview->featuredOrder() }} @endif</span>
                    @endif
                  </div>

                  <div class="d-flex gap-2 align-items-center">
                    <a href="/admins/interviews/{{ $interview->id }}/edit" class="btn btn-sm btn-outline-primary py-1 px-2">Edit</a>
                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" onclick="deleteInterview({{ $interview->id }}, this)">Delete</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="toggleActive({{ $interview->id }}, this)">Active</button>
                    <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2" onclick="toggleFeature({{ $interview->id }}, this)">Feature</button>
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

    </div>
  </main>

@endsection

