@extends('client.layout')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">My Profile</h3>
        <p class="text-muted mb-0">Manage your contact details, organization information, and account password.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('client.profile.update') }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileName">Full Name <span class="text-danger">*</span></label>
                    <input id="profileName" type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileEmail">Email Address <span class="text-danger">*</span></label>
                    <input id="profileEmail" type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileMobile">Phone Number</label>
                    <input id="profileMobile" type="text" name="mobile" class="form-control" value="{{ old('mobile', $client->mobile ?? $user->mobile) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileCompany">Organization / Company</label>
                    <input id="profileCompany" type="text" name="company_name" class="form-control" value="{{ old('company_name', $client->company_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileWebsite">Website</label>
                    <input id="profileWebsite" type="url" name="website" class="form-control" value="{{ old('website', $client->website) }}" placeholder="https://...">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profileAddress">Company Address</label>
                    <input id="profileAddress" type="text" name="company_address" class="form-control" value="{{ old('company_address', $client->company_address) }}">
                </div>

                <div class="col-12"><hr class="my-2"></div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profilePassword">New Password <span class="text-muted fw-normal">(leave blank to keep current)</span></label>
                    <input id="profilePassword" type="password" name="password" class="form-control" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="profilePasswordConfirm">Confirm New Password</label>
                    <input id="profilePasswordConfirm" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary rounded-pill px-5 fw-semibold">Save Profile Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
