@extends('layouts.app')
@section('title', 'Profile Settings')
@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item active">Settings</li>
@endsection
@section('content')
@php($user = auth()->user())
@php($emp = $user->employeeProfile)
@include('settings._tabs')

@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
@if($emp?->email ?? false)@endif

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-transparent border-bottom py-3">
        <h6 class="mb-0 fw-semibold">Employee Information</h6>
        <small class="text-muted">Provide the information below.</small>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
          @csrf
          <div class="d-flex align-items-center gap-3 mb-4">
            @if($emp?->profile_image)
              <img src="{{ asset('storage/' . $emp->profile_image) }}" class="rounded-circle" width="72" height="72" style="object-fit:cover;">
            @else
              <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white" style="width:72px;height:72px;background:var(--primary);font-size:1.4rem;">{{ strtoupper(substr($user->name,0,1)) }}</span>
            @endif
            <div>
              <label class="form-label mb-1">Profile Photo</label>
              <div class="d-flex gap-2">
                <input type="file" name="photo" id="profilePhotoInput" accept=".jpg,.jpeg,.png,.webp" class="d-none">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('profilePhotoInput').click()">Upload File</button>
                @if($emp?->profile_image)
                  <div class="form-check d-flex align-items-center">
                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="removePhoto">
                    <label class="form-check-label small" for="removePhoto">Remove</label>
                  </div>
                @endif
              </div>
              <img id="photoPreview" class="mt-2 rounded d-none" width="72" height="72" style="object-fit:cover;">
              <small class="text-muted d-block">JPG, PNG or WEBP, max 2MB.</small>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="{{ explode(' ', $user->name)[0] ?? $user->name }}" disabled title="Edit full name below"></div>
            <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="{{ implode(' ', array_slice(explode(' ', $user->name), 1)) }}" disabled title="Edit full name below"></div>
            <div class="col-md-6"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ $user->name }}" required></div>
            <div class="col-md-6"><label class="form-label">Email Address <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="{{ $user->email }}" required><small class="text-muted">Changing email requires verification.</small></div>
            <div class="col-md-6"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control" value="{{ $emp?->phone }}"><small class="text-muted">{{ $emp?->phone_verified_at ? 'Verified' : 'Not verified' }}</small></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-transparent border-bottom py-3"><h6 class="mb-0 fw-semibold">Address</h6></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2">{{ $emp?->address }}</textarea></div>
          <div class="col-md-4"><label class="form-label">Country</label><input type="text" name="country" class="form-control" value="{{ $emp?->country }}"></div>
          <div class="col-md-4"><label class="form-label">State / Province</label><input type="text" name="state" class="form-control" value="{{ $emp?->state }}"></div>
          <div class="col-md-4"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="{{ $emp?->city }}"></div>
          <div class="col-md-4"><label class="form-label">Postal Code</label><input type="text" name="postal_code" class="form-control" value="{{ $emp?->postal_code }}"></div>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2">
      <a href="{{ url('/') }}" class="btn btn-light">Cancel</a>
      <button type="submit" class="btn btn-primary px-4">Save Changes</button>
    </div>
    </form>
  </div>
</div>

<script>
document.getElementById('profilePhotoInput')?.addEventListener('change', function () {
  const f = this.files[0]; if (!f) return;
  const img = document.getElementById('photoPreview');
  img.src = URL.createObjectURL(f); img.classList.remove('d-none');
});
</script>
@endsection
