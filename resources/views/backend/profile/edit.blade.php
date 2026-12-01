@include('backend.layout.header')                 

<!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head">
                                        <div class="nk-block-head-between flex-wrap gap g-2 align-items-center">
                                            <div class="nk-block-head-content">
                                                <div class="d-flex flex-column flex-md-row align-items-md-center">
                                                    <div class="media media-huge media-circle">
                                                        <img src="{{ asset('backend/images/avatar/a.jpg') }}" class="img-thumbnail" alt="">
                                                    </div>
                                                    <div class="mt-3 mt-md-0 ms-md-3">
                                                        <h3 class="title mb-1">{{ $user->username; }}</h3>
                                                        <span class="small">{{ ucfirst($user->role); }}</span>
                                                        <ul class="nk-list-option pt-1">
                                                            @if($user->profile->isEmpty())
                                                                <li><em class="icon ni ni-call"></em><span class="small">{{ $user->phone; }}</span></li>
                                                            @else
                                                            <li><em class="icon ni ni-map-pin"></em><span class="small">{{ $user->profile->address; }}</span></li>
                                                            <li><em class="icon ni ni-building"></em><span class="small">{{ $user->profile->latitude; }}, {{ $user->profile->longitude; }}</span></li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div><!-- .nk-block-head-content -->
                                            <div class="nk-block-head-content">
                                                <ul class="d-flex gap g-2">
                                                    <li class="d-none d-md-block">
                                                        <a href="{{ route('profile.view', $user->id) }}" class="btn btn-soft btn-primary"><em class="icon ni ni-user"></em><span>{{ __('View Profile') }}</span></a>
                                                    </li>
                                                    <li class="d-md-none">
                                                        <a href="{{ route('profile.view', $user->id) }}" class="btn btn-soft btn-primary btn-icon"><em class="icon ni ni-user"></em></a>
                                                    </li>
                                                </ul>
                                            </div><!-- .nk-block-head-content -->
                                        </div><!-- .nk-block-head-between -->
                                    </div><!-- .nk-block-head -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="card card-gutter-md">
                                        <div class="card-body">
                                            <div class="bio-block">
                                                <h4 class="bio-block-title mb-4">{{ __('Edit Profile') }}</h4>
                                                <form action="#">
                                                    <div class="row g-3">
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label for="firstname" class="form-label">{{ __('First Name') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="firstname" placeholder="{{ __('First name') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label for="lastname" class="form-label">{{ __('Last Name') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="lastname" placeholder="{{ __('Last name') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-12">
                                                            <div class="form-group">
                                                                <label for="username" class="form-label">{{ __('Username') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="username" placeholder="{{ __('Username') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label for="email" class="form-label">{{ __('Email address') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="email" placeholder="{{ __('Email address') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-6">
                                                            <div class="form-group">
                                                                <label for="company" class="form-label">{{ __('Company') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="company" placeholder="{{ __('Company name') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-12">
                                                            <div class="form-group">
                                                                <label for="address" class="form-label">{{ __('Address') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="address" placeholder="{{ __('e.g. California, United States') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="city" class="form-label">{{ __('City') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="city" placeholder="{{ __('City') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="country" class="form-label">{{ __('Country') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <select class="js-select" id="country" data-search="true" data-sort="false">
                                                                        <option value="">{{ __('Select a country') }}</option>
                                                                        <option value="1">{{ __('Germany') }}</option>
                                                                        <option value="2">{{ __('Canada') }}</option>
                                                                        <option value="3">{{ __('Usa') }}</option>
                                                                        <option value="4">{{ __('Aus') }}</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="postalcode" class="form-label">{{ __('Postal Code') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <input type="text" class="form-control" id="postalcode" placeholder="{{ __('Zip code') }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-12">
                                                            <div class="form-group">
                                                                <label for="aboutme" class="form-label">{{ __('About Me') }}</label>
                                                                <div class="form-control-wrap">
                                                                    <textarea class="form-control" id="aboutme" rows="3">{{ __('On the other hand, we denounce with righteous indignation') }}</textarea>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-12">
                                                            <button class="btn btn-primary" type="submit">{{ __('Update Profile') }}</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div><!-- .bio-block -->
                                        </div><!-- .card-body -->
                                    </div><!-- .card -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->            

@include('backend.layout.footer')  