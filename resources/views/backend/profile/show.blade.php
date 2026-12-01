@include('backend.layout.header')                 

<!-- content @s -->
                <div class="nk-content">
                    <div class="container">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">
                                <div class="nk-block-head">
                                    <div class="nk-block-head">
                                        <div class="nk-block-head-between flex-wrap gap g-2 align-items-start">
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
                                                <div class="d-flex gap g-3">
                                                    <div class="gap-col">
                                                        <div class="box-dotted py-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="h4 mb-0">44.3K</div>
                                                                <span class="change up ms-1 small">
                                                                    <em class="icon ni ni-arrow-down"></em>
                                                                </span>
                                                            </div>
                                                            <div class="smaller">{{ __('Followers') }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="gap-col">
                                                        <div class="box-dotted py-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="h4 mb-0">4.5k</div>
                                                                <span class="change up ms-1 small">
                                                                    <em class="icon ni ni-arrow-up"></em>
                                                                </span>
                                                            </div>
                                                            <div class="smaller">{{ __('Following') }}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div><!-- .nk-block-head-content -->
                                        </div><!-- .nk-block-head-between -->
                                    </div><!-- .nk-block-head -->
                                    <div class="nk-block-head-between gap g-2">
                                        <div class="gap-col">
                                            <ul class="nav nav-pills nav-pills-border gap g-3">
                                                <li class="nav-item">
                                                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-1" type="button"> {{ __('Overview') }} </button>
                                                </li>
                                                <li class="nav-item">
                                                    <button class="nav-link" type="button"> {{ __('Project') }} </button>
                                                </li>
                                                <li class="nav-item">
                                                    <button class="nav-link" type="button"> {{ __('Documents') }} </button>
                                                </li>
                                                <li class="nav-item">
                                                    <button class="nav-link" type="button"> {{ __('Disabled') }} </button>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="gap-col">
                                            <ul class="d-flex gap g-2">
                                                <li class="d-none d-md-block">
                                                    <a href="{{ route('profile.edit', $user->id) }}" class="btn btn-soft btn-primary"><em class="icon ni ni-edit"></em><span>{{ __('Edit Profile') }}</span></a>
                                                </li>
                                                <li class="d-md-none">
                                                    <a href="{{ route('profile.edit', $user->id) }}" class="btn btn-soft btn-primary btn-icon"><em class="icon ni ni-edit"></em></a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div><!-- .nk-block-head-between -->
                                </div><!-- .nk-block-head -->
                                <div class="nk-block">
                                    <div class="tab-content" id="myTabContent">
                                        <div class="tab-pane show active" id="tab-1" tabindex="0">
                                            <div class="card card-gutter-md">
                                                <div class="card-row card-row-lg col-sep col-sep-lg">
                                                    <div class="card-aside">
                                                        <div class="card-body">
                                                            @if($user->profile->isEmpty())
                                                            @else
                                                            <div class="bio-block">
                                                                <h4 class="bio-block-title">{{ __('Details') }}</h4>
                                                                <ul class="list-group list-group-borderless small">
                                                                    <li class="list-group-item">
                                                                        <span class="title fw-medium w-40 d-inline-block">{{ __('Account ID:') }}</span>
                                                                        <span class="text">{{ __('ID-') }}{{ $user->profile->user_id; }}</span>
                                                                    </li>
                                                                    <li class="list-group-item">
                                                                        <span class="title fw-medium w-40 d-inline-block">{{ __('Full Name:') }}</span>
                                                                        <span class="text">{{ $user->profile->full_name; }}</span>
                                                                    </li>
                                                                    <li class="list-group-item">
                                                                        <span class="title fw-medium w-40 d-inline-block">{{ __('Email:') }}</span>
                                                                        <span class="text">{{ $user->profile->email; }}</span>
                                                                    </li>
                                                                    <li class="list-group-item">
                                                                        <span class="title fw-medium w-40 d-inline-block">{{ __('Address:') }}</span>
                                                                        <span class="text">{{ $user->profile->address; }}</span>
                                                                    </li>
                                                                    <li class="list-group-item">
                                                                        <span class="title fw-medium w-40 d-inline-block">{{ __('Joining Date') }}</span>
                                                                        <span class="text">{{ $user->profile->created_at; }}</span>
                                                                    </li>
                                                                </ul>
                                                            </div><!-- .bio-block -->
                                                            @endif
                                                            <div class="bio-block">
                                                                <h4 class="bio-block-title mb-2">{{ __('Skills') }}</h4>
                                                                <ul class="d-flex flex-wrap gap gx-1">
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('Photoshop') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('illustrator') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('HTML') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('CSS') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('Javascript') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('React') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('Vue') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('Angular') }}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="badge text-bg-secondary-soft">{{ __('Python') }}</a>
                                                                    </li>
                                                                </ul>
                                                            </div><!-- .bio-block -->
                                                            <div class="bio-block">
                                                                <h4 class="bio-block-title mb-3">{{ __('Social') }}</h4>
                                                                <ul class="d-flex flex-wrap gap g-2">
                                                                    <li>
                                                                        <a href="#" class="media media-sm media-middle text-bg-dark">
                                                                            <em class="icon ni ni-github-circle"></em>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="media media-sm media-middle text-bg-danger">
                                                                            <em class="icon ni ni-dribbble"></em>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="media media-sm media-middle text-bg-info">
                                                                            <em class="icon ni ni-twitter"></em>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" class="media media-sm media-middle text-bg-pink">
                                                                            <em class="icon ni ni-linkedin"></em>
                                                                        </a>
                                                                    </li>
                                                                </ul>
                                                            </div><!-- .bio-block -->
                                                        </div><!-- .card-body -->
                                                    </div>
                                                    @if($user->profile->isEmpty())
                                                    @else
                                                    <div class="card-content col-sep">
                                                        <div class="card-body">
                                                            <div class="bio-block">
                                                                <h4 class="bio-block-title">{{ __('About Me') }}</h4>
                                                                <p>{{ $user->profile->bio; }}</p>
                                                                <p>{{ __('Sed vulputate, ligula eget mollis auctor, lectus elit feugiat urna, eget euismod turpis lectus sed ex. Orci varius natoque penatibus et magnis dis parturient montes, nascetur ridiculus mus. Nunc ut velit finibus, scelerisque sapien vitae, pharetra est. Nunc accumsan ligula vehicula scelerisque vulputate. Lorem ipsum dolor sit, amet consectetur adipisicing elit. Deleniti, dolore?') }}</p>
                                                                <div class="row g-gs">
                                                                    <div class="col-lg-6">
                                                                        <div class="small">{{ __('Designation:') }}</div>
                                                                        <h5 class="small">{{ __('Node.js Developer') }}</h5>
                                                                    </div><!-- .col -->
                                                                    <div class="col-lg-6">
                                                                        <div class="small">{{ __('Website:') }}</div>
                                                                        <h5 class="small">{{ __('www.softnio.com') }}</h5>
                                                                    </div><!-- .col -->
                                                                </div><!-- .row -->
                                                            </div><!-- .bio-block -->
                                                        </div><!-- .card-body -->
                                                        <div class="card-body">
                                                            <div class="bio-block">
                                                                <h4 class="bio-block-title">{{ __('Recent Activity') }}</h4>
                                                                <ul class="nk-schedule mt-4">
                                                                    <li class="nk-schedule-item">
                                                                        <div class="nk-schedule-item-inner">
                                                                            <div class="nk-schedule-symbol active"></div>
                                                                            <div class="nk-schedule-content">
                                                                                <span class="smaller">{{ __('2:12 PM') }}</span>
                                                                                <div class="h6">{{ __('Added 3 New Images') }}</div>
                                                                                <ul class="d-flex flex-wrap gap g-2 py-2">
                                                                                    <li>
                                                                                        <div class="media media-xxl">
                                                                                            <img src="{{ asset('backend/images/avatar/a.jpg') }}" alt="" class="img-thumbnail">
                                                                                        </div>
                                                                                    </li>
                                                                                    <li>
                                                                                        <div class="media media-xxl">
                                                                                            <img src="{{ asset('backend/images/avatar/b.jpg') }}" alt="" class="img-thumbnail">
                                                                                        </div>
                                                                                    </li>
                                                                                    <li>
                                                                                        <div class="media media-xxl">
                                                                                            <img src="{{ asset('backend/images/avatar/c.jpg') }}" alt="" class="img-thumbnail">
                                                                                        </div>
                                                                                    </li>
                                                                                </ul>
                                                                            </div>
                                                                        </div>
                                                                    </li>
                                                                    <li class="nk-schedule-item">
                                                                        <div class="nk-schedule-item-inner">
                                                                            <div class="nk-schedule-symbol active"></div>
                                                                            <div class="nk-schedule-content">
                                                                                <span class="smaller">{{ __('4:23 PM') }}</span>
                                                                                <div class="h6">{{ __('Invitation for creative designs pattern') }}</div>
                                                                            </div>
                                                                        </div>
                                                                    </li>
                                                                    <li class="nk-schedule-item">
                                                                        <div class="nk-schedule-item-inner">
                                                                            <div class="nk-schedule-symbol active"></div>
                                                                            <div class="nk-schedule-content nk-schedule-content-no-border">
                                                                                <span class="smaller">{{ __('10:30 PM') }}</span>
                                                                                <div class="h6">{{ __('Task report - uploaded weekly reports') }}</div>
                                                                                <div class="list-group-dotted mt-3">
                                                                                    <div class="list-group-wrap">
                                                                                        <div class="p-3">
                                                                                            <div class="media-group">
                                                                                                <div class="media rounded-0">
                                                                                                    <img src="./images/icon/file-type-pdf.svg" alt="">
                                                                                                </div>
                                                                                                <div class="media-text ms-1">
                                                                                                    <a href="#" class="title">{{ __('Modern Designs Pattern') }}</a>
                                                                                                    <span class="text smaller">{{ __('1.6.mb') }}</span>
                                                                                                </div>
                                                                                            </div><!-- .media-group -->
                                                                                        </div>
                                                                                        <div class="p-3">
                                                                                            <div class="media-group">
                                                                                                <div class="media rounded-0">
                                                                                                    <img src="./images/icon/file-type-doc.svg" alt="">
                                                                                                </div>
                                                                                                <div class="media-text ms-1">
                                                                                                    <a href="#" class="title">{{ __('cPanel Upload Guidelines') }}</a>
                                                                                                    <span class="text smaller">{{ __('18kb') }}</span>
                                                                                                </div>
                                                                                            </div><!-- .media-group -->
                                                                                        </div>
                                                                                        <div class="p-3">
                                                                                            <div class="media-group">
                                                                                                <div class="media rounded-0">
                                                                                                    <img src="./images/icon/file-type-code.svg" alt="">
                                                                                                </div>
                                                                                                <div class="media-text ms-1">
                                                                                                    <a href="#" class="title">{{ __('Weekly Finance Reports') }}</a>
                                                                                                    <span class="text smaller">{{ __('10mb') }}</span>
                                                                                                </div>
                                                                                            </div><!-- .media-group -->
                                                                                        </div>
                                                                                    </div>
                                                                                </div><!-- .list-group-dotted -->
                                                                            </div>
                                                                        </div>
                                                                    </li>
                                                                    <li class="nk-schedule-item">
                                                                        <div class="nk-schedule-item-inner">
                                                                            <div class="nk-schedule-symbol active"></div>
                                                                            <div class="nk-schedule-content nk-schedule-content-no-border flex-grow-1">
                                                                                <span class="smaller">{{ __('5:05 PM') }}</span>
                                                                                <div class="h6">{{ __('You have received a new order') }}</div>
                                                                                <div class="alert alert-info mt-2" role="alert">
                                                                                    <div class="d-flex">
                                                                                        <em class="icon icon-lg ni ni-file-code opacity-75"></em>
                                                                                        <div class="ms-2 d-flex flex-wrap flex-grow-1 justify-content-between">
                                                                                            <div>
                                                                                                <h6 class="alert-heading mb-0">{{ __('Business Template - UI/UX design') }}</h6>
                                                                                                <span class="smaller">{{ __('Shared information with your team to understand and contribute to your project.') }}</span>
                                                                                            </div>
                                                                                            <div class="d-block mt-1">
                                                                                                <a href="#" class="btn btn-md btn-info"><em class="icon ni ni-download"></em><span>{{ __('Download') }}</span></a>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div><!-- .alert -->
                                                                            </div>
                                                                        </div>
                                                                    </li>
                                                                </ul>
                                                            </div><!-- .bio-block -->
                                                        </div><!-- .card-body -->
                                                    </div><!-- .card-content -->
                                                    @endif
                                                </div><!-- .card-row -->
                                            </div><!-- .card -->
                                        </div><!-- .tab-pane -->
                                    </div><!-- .tab-content -->
                                </div><!-- .nk-block -->
                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->             

@include('backend.layout.footer')  