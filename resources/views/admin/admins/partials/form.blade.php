@php
  $isEdit = isset($admin);
@endphp
<div class="mb-3">
  <label class="form-control-label">Name</label>
  <input type="text" name="name" value="{{ old('name', $isEdit ? $admin->name : '') }}" class="form-control @error('name') is-invalid @enderror">
  @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
  <label class="form-control-label">Email</label>
  <input type="email" name="email" value="{{ old('email', $isEdit ? $admin->email : '') }}" class="form-control @error('email') is-invalid @enderror">
  @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
  <label class="form-control-label">{{ $isEdit ? 'New Password (optional)' : 'Password' }}</label>
  <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $isEdit ? 'Leave blank to keep current' : '' }}">
  @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
  <label class="form-control-label">Confirm {{ $isEdit ? 'New ' : '' }}Password</label>
  <input type="password" name="password_confirmation" class="form-control">
</div>
