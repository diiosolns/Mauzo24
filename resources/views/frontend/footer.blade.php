                <!-- include Footer -->
                <div class="nk-footer">
                    <div class="container-fluid">
                        <div class="nk-footer-wrap">
                            <div class="nk-footer-copyright"> &copy; {{ date('Y') }} <a href="/" target="_blank" class="text-reset">{{ __('Mauzo24') }}</a>{{ __('. All rights reserved') }} 
                            </div>
                            <div class="nk-footer-links">
                                <ul class="nav nav-sm">
                                    <li class="nav-item">
                                        <a href="{{ url('/pricing') }}" class="nav-link">{{ __('Pricing') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('/aboutus') }}" class="nav-link">{{ __('About') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ url('/support') }}" class="nav-link">{{ __('Support') }}</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div><!-- .nk-footer -->
            </div> <!-- .nk-wrap -->
        </div> <!-- .nk-main -->
    </div> <!-- .nk-app-root -->
</body>



<!-- JavaScript -->
<script src="backend/assets/js/bundle.js"></script>
@include('partials.theme-script')
<script src="backend/assets/js/scripts.js"></script>




<div class="offcanvas offcanvas-end offcanvas-size-lg" id="notificationOffcanvas">
    <div class="offcanvas-header border-bottom border-light">
        <h5 class="offcanvas-title" id="offcanvasTopLabel">{{ __('Recent Notification') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="offcanvas-body" data-simplebar>
        <ul class="nk-schedule">
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('2:12 PM') }}</span>
                        <div class="h6">{{ __('Added 3 New Images') }}</div>
                        <ul class="d-flex flex-wrap gap g-2 py-2">
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/a.jpg" alt="" class="img-thumbnail">
                                </div>
                            </li>
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/b.jpg" alt="" class="img-thumbnail">
                                </div>
                            </li>
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/c.jpg" alt="" class="img-thumbnail">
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
                                            <img src="backend/images/icon/file-type-pdf.svg" alt="">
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
                                            <img src="backend/images/icon/file-type-doc.svg" alt="">
                                        </div>
                                        <div class="media-text ms-1">
                                            <a href="#" class="title">{{ __('Cpanel Upload Guidelines') }}</a>
                                            <span class="text smaller">{{ __('18kb') }}</span>
                                        </div>
                                    </div><!-- .media-group -->
                                </div>
                                <div class="p-3">
                                    <div class="media-group">
                                        <div class="media rounded-0">
                                            <img src="backend/images/icon/file-type-code.svg" alt="">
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
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('3:23 PM') }}</span>
                        <div class="h6">{{ __('Assigned you to new database design project') }}</div>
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
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('2:45 PM') }}</span>
                        <div class="h6">{{ __('Project status updated successfully') }}</div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</div>

</html>