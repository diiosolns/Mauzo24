


                <!-- include Footer -->
                <div class="nk-footer">
                    <div class="container-fluid">
                        <div class="nk-footer-wrap">
                            <div class="nk-footer-copyright"> &copy; {{ date('Y') }} <a href="/" target="_blank" class="text-reset">{{ __('Mauzo24') }}</a>{{ __('. All rights reserved') }} 
                            </div>
                            <div class="nk-footer-links">
                                <ul class="nav nav-sm">
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('About') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('Support') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('Blog') }}</a>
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



<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<!-- JavaScript -->
<script src="{{ asset('backend/assets/js/bundle.js') }}"></script>
@include('partials.theme-script')
@include('partials.page-helpers')
<script src="{{ asset('backend/assets/js/scripts.js') }}"></script>




@include('notifications.partials.offcanvas')
<!-- <script src="{{ asset('backend/assets/js/charts/analytics-chart.js') }}"></script>
<script src="{{ asset('backend/assets/js/charts/project-manage-chart.js') }}"></script> -->
<script src="{{ asset('backend/assets/js/data-tables/data-tables.js') }}"></script>

</html>