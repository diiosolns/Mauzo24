@include('frontend.header')  

<!-- content -->
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block">
                    <div class="card1 nk-pricing-wrap1">
                        <div class="nk-pricing-header">
                            <div class="nk-pricing-header-content text-center">
                                <div class="h1 nk-pricing-title mb-3">{{ __('Manage your business by picking best plans') }}</div>
                                <p class="nk-pricing-desc">{{ __('Our affordable pricing scales with your business. We don’t lock our features behind expensive plans. You get all the features on every plan.') }}</p>
                                <ul class="d-flex flex-wrap justify-content-center gap g-3 pt-4">
                                    <li>
                                        <button class="btn btn-soft btn-outline-primary" id="monthlyBtn">
                                            <span class="fw-medium">{{ __('Monthly') }}</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button class="btn btn-soft btn-outline-light" id="annualBtn">
                                            <span class="fw-medium">{{ __('Annual') }}</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="nk-pricing-body">
                            <div class="row g-gs">
                                <div class="col-lg-4 col-xxl-4">
                                    <div class="card card-gutter-md nk-pricing-card h-100">
                                        <div class="card-body">
                                            <div class="nk-pricing-card-title mb-4">
                                                <h2 class="title">{{ __('Basic') }}</h2>
                                                <p class="text text-light">{{ __('For individuals and small business getting started.') }}</p>
                                            </div>
                                            <div class="amount mb-4">
                                                <span class="display-4 text-primary fw-medium price" data-monthly="25000" data-annual="250000">{{ __('TZS 25,000') }}</span>
                                                <span class="text-light small">/ <span class="duration">{{ __('Month') }}</span></span>
                                            </div>
                                            <h4 class="mb-3">{{ __('Includes') }}</h4>
                                            <ul class="nk-list-option-list mb-4">
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Single user licence with one business') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Access to your individual inventory') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Access to standard features') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span> {{ __('Export reports as Excel and PDF') }}</span>
                                                </li>
                                            </ul>
                                            <a href="#" class="btn btn-primary">{{ __('Choose this plan') }}</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-xxl-4">
                                    <div class="card card-gutter-md nk-pricing-card h-100">
                                        <div class="card-body">
                                            <div class="nk-pricing-card-title mb-4">
                                                <h2 class="title">{{ __('Premium') }}</h2>
                                                <p class="text text-light">{{ __('For power users and growing business.') }}</p>
                                            </div>
                                            <div class="amount mb-4">
                                                <span class="display-4 text-primary fw-medium price" data-monthly="50000" data-annual="500000">{{ __('TZS 50,000') }}</span>
                                                <span class="text-light small">/ <span class="duration">{{ __('Month') }}</span></span>
                                            </div>
                                            <h4 class="mb-3">{{ __('Eveything in Basic, plus') }}</h4>
                                            <ul class="nk-list-option-list mb-4">
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Up to 3 members inside your business.') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Unlimited transactions') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Import static') }} &amp; {{ __('unlimited features.') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Access to pro features') }}</span>
                                                </li>
                                            </ul>
                                            <a href="#" class="btn btn-primary">{{ __('Choose this plan') }}</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-xxl-4">
                                    <div class="card card-gutter-md nk-pricing-card h-100">
                                        <div class="card-body">
                                            <div class="nk-pricing-card-title mb-4">
                                                <h2 class="title">{{ __('Enterprise') }}</h2>
                                                <p class="text text-light">{{ __('For medium & large businesses.') }}</p>
                                            </div>
                                            <div class="amount mb-4">
                                                <span class="display-4 text-primary fw-medium price" data-monthly="100000" data-annual="1000000">{{ __('TZS 100,000') }}</span>
                                                <span class="text-light small">/ <span class="duration">{{ __('Month') }}</span></span>
                                            </div>
                                            <h4 class="mb-3">{{ __('Everything we can do') }}</h4>
                                            <ul class="nk-list-option-list mb-4">
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Unlimited members for your business.') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Define individual roles and permissions.') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Custom designed features') }}</span>
                                                </li>
                                                <li>
                                                    <em class="icon ni ni-check-circle-fill"></em>
                                                    <span>{{ __('Priority support') }}</span>
                                                </li>
                                            </ul>
                                            <a href="#" class="btn btn-primary">{{ __('Choose this plan') }}</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function formatNumber(num) {
        return parseInt(num).toLocaleString('en-US'); // Format number with commas
    }

    document.getElementById('annualBtn').addEventListener('click', function(event) {
        event.preventDefault(); // Prevent page refresh

        // Update prices to annual
        document.querySelectorAll('.price').forEach(price => {
            let annualPrice = price.getAttribute('data-annual');
            price.textContent = 'TZS ' + formatNumber(annualPrice);
        });

        // Update duration text
        document.querySelectorAll('.duration').forEach(duration => {
            duration.textContent = 'Year';
        });

        // Toggle active button state
        this.classList.add('btn-primary'); // Active style
        this.classList.remove('btn-outline-light');

        document.getElementById('monthlyBtn').classList.remove('btn-primary');
        document.getElementById('monthlyBtn').classList.add('btn-outline-light');
    });

    document.getElementById('monthlyBtn').addEventListener('click', function(event) {
        event.preventDefault(); // Prevent page refresh

        // Update prices to monthly
        document.querySelectorAll('.price').forEach(price => {
            let monthlyPrice = price.getAttribute('data-monthly');
            price.textContent = 'TZS ' + formatNumber(monthlyPrice);
        });

        // Update duration text
        document.querySelectorAll('.duration').forEach(duration => {
            duration.textContent = 'Month';
        });

        // Toggle active button state
        this.classList.add('btn-primary'); // Active style
        this.classList.remove('btn-outline-light');

        document.getElementById('annualBtn').classList.remove('btn-primary');
        document.getElementById('annualBtn').classList.add('btn-outline-light');
    });
</script>


@include('frontend.footer')
