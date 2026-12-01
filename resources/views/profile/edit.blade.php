@extends('admin.layout.app')

@section('title', 'Home Page')

@section('content')

@php
  $logoVersion = file_exists(public_path('logo.png')) ? filemtime(public_path('logo.png')) : time();
@endphp

  <main id="main" class="main" data-live-preserve>
    <div class="container mt-4">

      <div class="pagetitle">
        <h1>Profile</h1>
        <nav>
          <ol class="breadcrumb">
            <li class="breadcrumb-item">
            @if(Auth::check())
          @if(Auth::user()->role === 'admin')

          <a href="{{route('dashboard')}}" class="logo d-flex align-items-center">
            <img src="{{ asset('logo.png') }}?v={{ $logoVersion }}" alt="" style="max-height: 32px; width: auto; object-fit: contain;">
            <span class="d-none d-lg-block">Micro Poem Admin</span>
          </a>
          @elseif(Auth::user()->role === 'manager')

          <a href="{{route('dashboard')}}" class="logo d-flex align-items-center">
            <img src="{{ asset('logo.png') }}?v={{ $logoVersion }}" alt="" style="max-height: 32px; width: auto; object-fit: contain;">
            <span class="d-none d-lg-block">Micro Poem Manager</span>
          </a>

          @endif
          @endif
            </li>
            <li class="breadcrumb-item">Users</li>
            <li class="breadcrumb-item active">Profile</li>
          </ol>
        </nav>
      </div><!-- End Page Title -->

      <section class="section profile">
        <div class="row">
        

          <div class="col-xl-8">

            <div class="card">
              <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <span class="fw-semibold">Profile</span>
                <div class="d-flex align-items-center gap-2">
                  @if(Auth::check() && in_array(Auth::user()->normalizedRole(), ['admin', 'superadmin'], true) && Route::has('employees.edit'))
                    <a href="{{ route('employees.edit', ['employee' => Auth::user()->id, 'return_url' => url()->current()]) }}" class="btn btn-sm btn-outline-primary">
                      Full HR Profile
                    </a>
                  @endif
                  <a href="{{ route('dashboard') }}" class="btn-close" aria-label="Close profile"></a>
                </div>
              </div>
              <div class="card-body pt-3">
                <!-- Bordered Tabs -->
                <ul id="profile-tabs" class="nav nav-tabs nav-tabs-bordered" role="tablist">

              

                <li class="nav-item">
                    <button id="profile-edit-tab" type="button" class="nav-link active" role="tab" aria-controls="profile-overview" aria-selected="true" data-bs-toggle="tab" data-bs-target="#profile-overview">Edit Profile</button>
                  </li>

                  <li class="nav-item">
                    <button id="profile-settings-tab" type="button" class="nav-link" role="tab" aria-controls="profile-settings" aria-selected="false" data-bs-toggle="tab" data-bs-target="#profile-settings">Settings</button>
                  </li>

                

                </ul>
                <div class="tab-content pt-2">

              
                <div class="tab-pane fade show active profile-overview" id="profile-overview" role="tabpanel" aria-labelledby="profile-edit-tab">

                    <!-- Profile Edit Form -->
                    <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                      <div class="max-w-xl">
                              @include('profile.partials.update-profile-information-form')
                          </div>
                      </div>
                    <!-- End Profile Edit Form -->

                  </div>

                  <div class="tab-pane fade pt-3" id="profile-settings" role="tabpanel" aria-labelledby="profile-settings-tab">

                    <!-- Settings Form -->

                    <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                      <div class="max-w-xl">
                          @include('profile.partials.update-password-form')
                      </div>
                  </div>

                      <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                          <div class="max-w-xl">
                              @include('profile.partials.delete-user-form')
                          </div>
                      </div>

                  <!-- End settings Form -->

                  </div>

                  

                </div><!-- End Bordered Tabs -->

              </div>
            </div>

          </div>
        </div>
      </section>
    </div>

  </main><!-- End #main -->

  @endsection
