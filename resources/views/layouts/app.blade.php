@inject('request', 'Illuminate\Http\Request')

@if($request->segment(1) == 'pos' && ($request->segment(2) == 'create' || $request->segment(3) == 'edit'
 || $request->segment(2) == 'payment'))
    @php
        $pos_layout = true;
    @endphp
@else
    @php
        $pos_layout = false;
    @endphp
@endif

@php
    $whitelist = ['127.0.0.1', '::1'];
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ? 'rtl' : 'ltr'}}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <!-- Tell the browser to be responsive to screen width -->
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title') - {{ Session::get('business.name') }}</title>
        
        @include('layouts.partials.css')
        <script type="text/javascript">
            (function() {
                try {
                    var savedTheme = localStorage.getItem('akalp_theme');
                    if (!savedTheme) {
                        var m = document.cookie.match(/(?:^|;\s*)akalp_theme=(dark|light)/);
                        if (m) savedTheme = m[1];
                    }
                    if (savedTheme !== 'light') {
                        document.documentElement.classList.add('akalp-dark');
                    }
                } catch (e) {
                    document.documentElement.classList.add('akalp-dark');
                }
            })();
        </script>

        @yield('css')
    </head>

    <body class="@if($pos_layout) hold-transition lockscreen @else hold-transition skin-@if(!empty(session('business.theme_color'))){{session('business.theme_color')}}@else{{'blue-light'}}@endif sidebar-mini @endif">
        <div class="wrapper thetop">
            <script type="text/javascript">
                if(localStorage.getItem("upos_sidebar_collapse") == 'true'){
                    var body = document.getElementsByTagName("body")[0];
                    body.className += " sidebar-collapse";
                }
            </script>
            @if(!$pos_layout)
                @include('layouts.partials.header')
                @include('layouts.partials.sidebar')
            @else
                @include('layouts.partials.header-pos')
            @endif

            @if(in_array($_SERVER['REMOTE_ADDR'], $whitelist))
                <input type="hidden" id="__is_localhost" value="true">
            @endif

            <!-- Content Wrapper. Contains page content -->
            <div class="@if(!$pos_layout) content-wrapper @endif">
                <!-- empty div for vuejs -->
                <div id="app">
                    @yield('vue')
                </div>
                <!-- Add currency related field-->
                <input type="hidden" id="__code" value="{{session('currency')['code']}}">
                <input type="hidden" id="__symbol" value="{{session('currency')['symbol']}}">
                <input type="hidden" id="__thousand" value="{{session('currency')['thousand_separator']}}">
                <input type="hidden" id="__decimal" value="{{session('currency')['decimal_separator']}}">
                <input type="hidden" id="__symbol_placement" value="{{session('business.currency_symbol_placement')}}">
                <input type="hidden" id="__precision" value="{{session('business.currency_precision', 2)}}">
                <input type="hidden" id="__quantity_precision" value="{{session('business.quantity_precision', 2)}}">
                <!-- End of currency related field-->
                @can('view_export_buttons')
                    <input type="hidden" id="view_export_buttons">
                @endcan
                @if(isMobile())
                    <input type="hidden" id="__is_mobile">
                @endif
                @if (session('status'))
                    <input type="hidden" id="status_span" data-status="{{ session('status.success') }}" data-msg="{{ session('status.msg') }}">
                @endif
                @php
                    $__ecom_nav_segments = [
                        'ecommerce', 'contacts', 'customer-group',
                        'products', 'product-costings', 'update-product-price', 'labels', 'variation-templates',
                        'import-products', 'import-opening-stock', 'selling-price-group', 'units', 'brands', 'warranties',
                        'manufacturing',
                        'purchases', 'purchase-requisition', 'purchase-order', 'purchase-return',
                        'sells', 'pos', 'sales-order', 'sell-return', 'shipments', 'discount', 'subscriptions', 'import-sales',
                        'stock-transfers', 'stock-adjustments',
                        'expenses', 'expense-categories',
                        'account',
                        'reports', 'analytics-dashboard',
                    ];
                    $__show_ecom_nav = !$pos_layout && auth()->check() && (
                        in_array($request->segment(1), $__ecom_nav_segments, true)
                        || ($request->segment(1) == 'taxonomies' && $request->get('type') == 'product')
                    );
                @endphp
                @if($__show_ecom_nav)
                    @include('layouts.partials.nav_ecommerce')
                @endif
                @yield('content')

                <div class='scrolltop no-print'>
                    <div class='scroll icon'><i class="fas fa-angle-up"></i></div>
                </div>

                @if(config('constants.iraqi_selling_price_adjustment'))
                    <input type="hidden" id="iraqi_selling_price_adjustment">
                @endif

                <!-- This will be printed -->
                <section class="invoice print_section" id="receipt_section">
                </section>
                
            </div>
            @include('home.todays_profit_modal')
            <!-- /.content-wrapper -->

            @if(!$pos_layout)
                @include('layouts.partials.footer')
            @else
                @include('layouts.partials.footer_pos')
            @endif

            <audio id="success-audio">
              <source src="{{ asset('/audio/success.ogg?v=' . $asset_v) }}" type="audio/ogg">
              <source src="{{ asset('/audio/success.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
            <audio id="error-audio">
              <source src="{{ asset('/audio/error.ogg?v=' . $asset_v) }}" type="audio/ogg">
              <source src="{{ asset('/audio/error.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
            <audio id="warning-audio">
              <source src="{{ asset('/audio/warning.ogg?v=' . $asset_v) }}" type="audio/ogg">
              <source src="{{ asset('/audio/warning.mp3?v=' . $asset_v) }}" type="audio/mpeg">
            </audio>
        </div>

        @if(!empty($__additional_html))
            {!! $__additional_html !!}
        @endif

        @include('layouts.partials.javascripts')
        <script type="text/javascript">
            (function() {
                function syncThemeButton() {
                    var isDark = document.documentElement.classList.contains('akalp-dark');
                    var btn = document.getElementById('akalp_theme_toggle');
                    var icon = document.getElementById('akalp_theme_icon');
                    if (icon) {
                        icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
                    }
                    if (btn) {
                        btn.setAttribute('title', isDark ? 'Switch to Light Theme' : 'Switch to Dark Theme');
                    }
                }
                document.addEventListener('DOMContentLoaded', function() {
                    syncThemeButton();
                    var btn = document.getElementById('akalp_theme_toggle');
                    if (btn) {
                        btn.addEventListener('click', function() {
                            var isDark = document.documentElement.classList.toggle('akalp-dark');
                            var mode = isDark ? 'dark' : 'light';
                            try { localStorage.setItem('akalp_theme', mode); } catch (e) {}
                            document.cookie = 'akalp_theme=' + mode + ';path=/;max-age=31536000;SameSite=Lax';
                            syncThemeButton();
                        });
                    }
                });
            })();
        </script>

        @include('layouts.partials.birthday_popup')
        @include('layouts.partials.lead_pending_tasks_popup')
        @include('layouts.partials.checklist_reminder_popup')
        @include('layouts.partials.global_add_task_launcher')

        <div class="modal fade view_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel"></div>

        @if(!empty($__additional_views) && is_array($__additional_views))
            @foreach($__additional_views as $additional_view)
                @includeIf($additional_view)
            @endforeach
        @endif
    </body>

</html>