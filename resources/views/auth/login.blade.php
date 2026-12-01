<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <base href="../../">
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Multi-purpose admin dashboard template that especially build for programmers.">
    <title>{{ __('Mauzo24 - Login') }}</title>
    <link rel="shortcut icon" href="backend/images/favicon.png">
    <link rel="stylesheet" href="backend/assets/css/style.css?v1.1.1">
    @include('partials.theme-head')
</head>

<body class="nk-body" data-sidebar-collapse="lg" data-navbar-collapse="lg">
    <!-- Root  -->
    <div class="nk-app-root">
        <!-- main  -->
        <div class="nk-main">
            <div class="nk-wrap align-items-center justify-content-center has-mask">
                <div class="mask mask-3"></div><!-- .mask-->
                <div class="container p-2 p-sm-4">
                    <div class="row flex-lg-row-reverse">
                        <div class="col-lg-5">
                            <div class="card card-gutter-lg rounded-4 card-auth">
                                <div class="card-body">
                                    <!-- <div class="brand-logo mb-4">
                                        <a href="{{ url('/') }}" class="logo-link">
                                            <div class="logo-wrap">
                                                <img class="logo-img logo-light" src="backend/images/logo.png" srcset="backend/images/logo2x.png 2x" alt="">
                                                <img class="logo-img logo-dark" src="backend/images/logo-dark.png" srcset="backend/images/logo-dark2x.png 2x" alt="">
                                                <img class="logo-img logo-icon" src="backend/images/logo-icon.png" srcset="backend/images/logo-icon2x.png 2x" alt="">
                                            </div>
                                        </a>
                                    </div> -->
                                    <div class="nk-block-head">
                                        <div class="nk-block-head-content">
                                            <h3 class="nk-block-title mb-1">{{ __('Login to Account') }}</h3>
                                            <p class="small">{{ __('Please sign-in to your account and start the adventure.') }}</p>
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('login') }}">
                                        @csrf
                                        <div class="row gy-3">
                                            <!-- Phone number field -->
                                            <div class="col-12">
                                                <label for="phone" class="form-label">{{ __('Phone number') }}</label>
                                                <input type="text" class="form-control" id="phone" name="phone" :value="old('phone')" required autofocus autocomplete="phone" placeholder="{{ __('Enter phone number') }}">
                                            </div>

                                            <!-- Password field -->
                                            <div class="col-12">
                                                <label for="password" class="form-label">{{ __('Password') }}</label>
                                                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" placeholder="{{ __('Enter password') }}">
                                            </div>

                                            <!-- Error Message -->
                                            @if ($errors->any())
                                                <div class="col-12">
                                                    <div class="alert alert-danger">
                                                        {{ $errors->first() }}
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- Remember me checkbox and forgot password link -->
                                            <div class="col-12">
                                                <div class="d-flex flex-wrap justify-content-between">
                                                    <div class="form-check form-check-sm">
                                                        <input class="form-check-input" type="checkbox" value="" id="remember_me" name="remember">
                                                        <label class="form-check-label" for="rememberMe"> {{ __('Remember me') }} </label>
                                                    </div>
                                                    @if (Route::has('password.request'))
                                                        <a class="small" href="{{ route('password.request') }}">
                                                            {{ __('Forgot your password?') }}
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Submit Button -->
                                            <div class="col-12">
                                                <div class="d-grid">
                                                    <button class="btn btn-primary" type="submit">{{ __('Login to account') }}</button>
                                                </div>
                                            </div>
                                        </div><!-- .row -->
                                    </form>


                                    <!-- <div class="my-3 text-center">
                                        <h6 class="overline-title overline-title-sep"><span>{{ __('OR') }}</span></h6>
                                    </div> -->
                                    <!-- <div class="row g-2">
                                        <div class="col-sm-6">
                                            <a href="#" class="btn btn-outline-light w-100">
                                                <img src="backend/images/icon/d.png" alt="" class="icon">
                                                <span class="fw-medium">{{ __('With Google') }}</span>
                                            </a>
                                        </div>
                                        <div class="col-sm-6">
                                            <a href="#" class="btn btn-outline-light w-100">
                                                <img src="backend/images/icon/b.png" alt="" class="icon">
                                                <span class="fw-medium">{{ __('With Facebook') }}</span>
                                            </a>
                                        </div>
                                    </div> --><!-- .row -->
                                    <div class="text-center mt-4">
                                        <p class="small">{{ __('Don\'t have an account?') }} <a href="{{ route('register') }}">{{ __('Register') }}</a></p>
                                    </div>
                                </div><!-- .card-body -->
                            </div><!-- .card -->
                        </div><!-- .col -->
                        <div class="col-lg-7 align-self-center">
                            <div class="card-body is-theme ps-lg-4 pt-5 pt-lg-0">
                                <div class="row">
                                    <div class="col-sm-8">
                                        <div class="h1 title mb-3">{{ __('Welcome back to') }} <br>{{ __('Mauzo24.') }}</div>
                                        <p>{{ __('Transform your business with our all-in-one POS system. Whether you\'re managing sales, inventory, or customer data, we’ve got you covered for a seamless and efficient retail experience.') }}</p>
                                    </div>
                                </div><!-- .row -->
                                <div class="mt-5 pt-4">
                                    <div class="media-group media-group-overlap">
                                        <div class="media media-sm media-circle media-border border-white">
                                            <img src="backend/images/avatar/aa.jpg" alt="">
                                        </div>
                                        <div class="media media-sm media-circle media-border border-white">
                                            <img src="backend/images/avatar/bb.jpg" alt="">
                                        </div>
                                        <div class="media media-sm media-circle media-border border-white">
                                            <img src="backend/images/avatar/cc.jpg" alt="">
                                        </div>
                                        <div class="media media-sm media-circle media-border border-white">
                                            <img src="backend/images/avatar/dd.jpg" alt="">
                                        </div>
                                    </div>
                                    <p class="small mt-2">{{ __('More than 2k people joined us, it\'s your turn') }}</p>
                                </div>
                            </div><!-- .card-body -->
                        </div><!-- .col -->
                    </div><!-- .row -->
                </div><!-- .container -->
            </div>
        </div> <!-- .nk-main -->
    </div> <!-- .nk-app-root -->
@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-light btn-sm m24-theme-floating', 'm24ToggleLabel' => true])
@include('partials.language-switcher', ['m24LangFloating' => true])
@include('partials.theme-script')
@include('partials.ui-kit')
</body>
<!-- JavaScript -->
<script src="backend/assets/js/bundle.js"></script>
<script src="backend/assets/js/scripts.js"></script>

</html>