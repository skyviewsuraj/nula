@extends('frontend.layouts.app')
@section('main-content')
<style>
.btn-outline{
    background: transparent;
    border: 2px solid #e11d48;
    color: #e11d48;
}
.btn-outline:hover{
    background: #e11d48;
    color: #fff;
}

</style>
    <!--======= LOGIN PART START ========-->
    <section class="auth">
        <div class="container">
            <div class="row">
                <div class="col-12 col-md-8 col-lg-7">
                    <div class="auth-content">
                        <nav class="auth-navs">
                            <a class="nav-link active" href="{{ route('login') }}"> {{ __('login') }} </a>
                            <a class="nav-link" href="{{ route('register') }}"> {{ __('register') }}</a>
                        </nav>
                        <div class="auth-tabs">
                            <div class="auth-header">
                                  <h3 class="text-danger">Deactivate Account</h3>
                                    <p class="text-muted">
                                        Are you sure you want to deactivate your account?  
                                        This action will log you out and disable your access.
                                    </p>
                            </div>
                            <form method="POST" class="login" action="{{ route('account.deactivate.submit') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="reason" class="form-label">Reason (optional)</label>
                                    <textarea
                                        id="reason"
                                        name="deactivation_reason"
                                        class="form-control"
                                        rows="3"
                                        placeholder="Tell us why you're leaving (optional)"></textarea>
                                </div>
                            
                            
                                {{-- Confirmation Checkbox --}}
                                <div class="form-group form-check-group mt-3">
                                    <input type="checkbox" id="confirm" name="confirm" required>
                                    <label for="confirm">
                                        I understand that my account will be deactivated
                                    </label>
                                </div>
                            
                                {{-- Buttons --}}
                                <div class="d-flex justify-content-between gap-3 mt-4">
                                    <a href="{{ url()->previous() }}" class="btn btn-outline-danger w-50 text-center">
                                        Cancel
                                    </a>
                                
                                    <button type="submit" class="form-btn w-50">
                                        Deactivate Account
                                    </button>
                                </div>

                            </form>

                        </div>

                        @if (env('DEMO_MODE'))
                        <div class="card demo-login mx-auto text-center mt-2 border-0">

                            <div class="card-body border-0">
                                <h5 class="mb-2">{{ __('For Quick Demo Login Click Below...') }}</h5>
                                <div class="buttons">
                                    <button id="demoadmin" class="btn btn-sm btn-primary">{{ __('Admin') }}</button>
                                    <button id="democustomer" class="btn  btn-sm  btn-info ">{{ __('Customer') }}</button>
                                    <button id="demorestaurantowner"
                                        class="btn btn-success  btn-sm">{{ __('Restaurant Owner') }}</button>
                                    <button id="demodeliveryboy" class="btn btn-warning  btn-sm ">{{ __('Delivery Boy') }}</button>
                                </div>
                            </div>
                        </div>
                       @endif

                    </div>
                </div>
            </div>
        </div>
        <img class="auth-banner" src="{{ asset('frontend/images/auth.jpg') }}" alt="auth">
    </section>
    <!--======== LOGIN PART END ========-->
@endsection

@push('js')
    <script src="{{ asset('frontend/js/demo-login.js') }}"></script>
@endpush
