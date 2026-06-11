<div class="modal fade" id="adminCreateModal" tabindex="-1" aria-labelledby="adminCreateModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="adminCreateModalLabel">Add Sub Admin</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="{{ url('admins/admins') }}">
        @csrf
        <div class="modal-body">
          @include('admin.admins.partials.form')
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn bg-gradient-primary">Create</button>
        </div>
      </form>
    </div>
  </div>
</div>
