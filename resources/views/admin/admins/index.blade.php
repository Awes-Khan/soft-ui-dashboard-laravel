@extends('layouts.user_type.auth')

@section('content')
<div class="container-fluid py-4">
  @if (session('success'))
    <div class="alert alert-success text-white" role="alert">{{ session('success') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger text-white" role="alert">{{ session('error') }}</div>
  @endif

  <div class="row">
    <div class="col-12">
      <div class="card mb-4">
        <div class="card-header pb-0 d-flex align-items-center">
          <div>
            <h6 class="mb-0">Sub Admins</h6>
            <p class="text-sm mb-0">Manage sub-admin accounts (super admin only)</p>
          </div>
          <div class="ms-auto d-flex gap-2">
            <button type="button" class="btn btn-sm bg-gradient-primary js-open-modal" data-url="{{ url('admins/admins/create-modal') }}">Add Sub Admin</button>
          </div>
        </div>
        <div class="card-body px-0 pt-0 pb-2">
          <div class="table-responsive p-0">
            <table class="table align-items-center mb-0">
              <thead>
                <tr>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">S.No.</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Name</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Email</th>
                  <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Role</th>
                  <th class="text-secondary opacity-7">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($admins as $a)
                  <tr>
                    <td class="text-sm text-sm-center">{{ ($admins->currentPage() - 1) * $admins->perPage() + $loop->iteration }}</td>
                    <td class="text-sm">{{ $a->name }}</td>
                    <td class="text-sm">{{ $a->email }}</td>
                    <td class="text-sm">
                      @if($a->isSuperAdmin())
                        <span class="badge bg-gradient-dark">Super Admin</span>
                      @else
                        <span class="badge bg-gradient-secondary">Admin</span>
                      @endif
                    </td>
                    <td>
                      @if(!$a->isSuperAdmin())
                        <button type="button" class="btn btn-sm btn-outline-primary js-open-modal" data-url="{{ url('admins/admins/' . $a->id . '/edit-modal') }}">Edit</button>
                        <form action="{{ url('admins/admins/' . $a->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this sub-admin?');">
                          @csrf
                          @method('DELETE')
                          <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                      @else
                        <span class="text-xs text-secondary">Protected</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-secondary py-4">No admins found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="px-3 mt-3">{{ $admins->links() }}</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="modal-root"></div>
<script>
  (function(){
    function openModalFromUrl(url){
      fetch(url, {headers: {'X-Requested-With':'XMLHttpRequest'}})
        .then(function(r){ return r.text(); })
        .then(function(html){
          var root = document.getElementById('modal-root');
          root.innerHTML = html;
          // Find the first modal element in injected HTML
          var modalEl = root.querySelector('.modal');
          if (!modalEl) return;
          var modal = new bootstrap.Modal(modalEl);
          modal.show();
        })
        .catch(function(){ alert('Failed to load modal.'); });
    }
    document.addEventListener('click', function(e){
      var btn = e.target.closest('.js-open-modal');
      if(btn){
        e.preventDefault();
        var url = btn.getAttribute('data-url');
        if(url){ openModalFromUrl(url); }
      }
    });
  })();
</script>
@endsection
