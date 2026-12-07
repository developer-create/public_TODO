<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') - {{ config('app.name', 'POS') }}</title> 

    @include('layouts.partials.css')
    <style>
        html, body {
            height: 100%;
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #050508 !important;
            color: #f8fafc;
        }
        .container-fluid {
            padding: 0;
            margin: 0;
        }
        .eq-height-row {
            display: flex;
            flex-wrap: wrap;
            min-height: 100vh;
            margin: 0;
        }
        .eq-height-row::before,
        .eq-height-row::after {
            display: none !important;
        }
        .right-col {
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #050508 0%, #09090e 52%, #0b0e17 100%) !important;
            border-left: 1px solid rgba(245, 54, 92, 0.22);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding: 24px 32px;
        }
        .right-col::before {
            content: "";
            position: absolute;
            top: -12%;
            left: -10%;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245, 54, 92, 0.22) 0%, rgba(246, 78, 112, 0.08) 40%, rgba(0, 0, 0, 0) 70%);
            filter: blur(28px);
            pointer-events: none;
            z-index: 0;
        }
        .right-col::after {
            content: "";
            position: absolute;
            bottom: -14%;
            right: -10%;
            width: 460px;
            height: 460px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(36, 91, 128, 0.30) 0%, rgba(2, 2, 84, 0.14) 45%, rgba(0, 0, 0, 0) 72%);
            filter: blur(32px);
            pointer-events: none;
            z-index: 0;
        }
        .right-col > .row {
            position: relative;
            z-index: 1;
            width: 100%;
            margin: 0;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        #change_lang {
            background: rgba(15, 16, 22, 0.9);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 10px !important;
            height: 36px;
            padding: 4px 12px;
            font-size: 13px;
            font-weight: 500;
            width: auto;
            min-width: 120px;
            margin: 0 !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.55);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        #change_lang option {
            background-color: #0b0c12;
            color: #ffffff;
        }
        #change_lang:focus {
            border-color: #f64e70 !important;
            outline: none;
            box-shadow: 0 0 0 3px rgba(245, 54, 92, 0.22) !important;
        }
        .right-brand-header {
            text-align: center;
            margin-top: auto;
            margin-bottom: 20px;
            padding-top: 12px;
        }
        .right-brand-header .brand-lockup,
        .right-brand-header .brand-lockup span {
            color: #ffffff;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-shadow: 0 4px 18px rgba(0, 0, 0, 0.65);
            cursor: default;
            user-select: none;
        }
        .right-brand-header .brand-logo-img {
            height: 44px;
            width: auto;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 5px;
            border-radius: 12px;
            border: 1px solid rgba(246, 78, 112, 0.35);
            box-shadow: 0 8px 22px rgba(245, 54, 92, 0.22), 0 6px 18px rgba(0, 0, 0, 0.6);
        }
        .right-col-content,
        .right-col-content-register {
            position: relative;
            overflow: hidden;
            width: 100%;
            margin: 0 auto auto auto !important;
            padding: 38px 34px 38px 34px !important;
            background: linear-gradient(155deg, rgba(16, 17, 24, 0.94) 0%, rgba(9, 10, 14, 0.97) 100%);
            backdrop-filter: blur(24px) saturate(140%);
            -webkit-backdrop-filter: blur(24px) saturate(140%);
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-top: none;
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.8), 0 0 40px rgba(36, 91, 128, 0.12), inset 0 1px 1px rgba(255, 255, 255, 0.06);
            float: none !important;
        }
        .right-col-content {
            max-width: 410px;
        }
        .right-col-content-register {
            max-width: 720px;
        }
        .right-col-content::before,
        .right-col-content-register::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #f5365c 0%, #f64e70 45%, #245b80 100%);
        }
        .right-col .text-white,
        .right-col > .row > .col-md-9 a {
            color: #ffffff !important;
        }
        .right-col > .row > .col-md-9 a {
            text-decoration: underline;
        }
        .right-col-content .form-header,
        .right-col-content-register .form-header {
            color: #ffffff !important;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin: 0 0 26px 0;
            padding-bottom: 12px;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.6);
            position: relative;
        }
        .right-col-content .form-header::after,
        .right-col-content-register .form-header::after {
            content: "";
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 44px;
            height: 3px;
            border-radius: 999px;
            background: linear-gradient(90deg, #f5365c 0%, #245b80 100%);
        }
        .right-col .form-control {
            background: #111218 !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            border-radius: 12px !important;
            height: 46px;
            padding: 10px 38px 10px 16px;
            font-size: 14.5px;
            font-weight: 500;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }
        .right-col .form-control::placeholder {
            color: #94a3b8 !important;
            font-weight: 400;
            opacity: 1;
        }
        .right-col .form-control:focus {
            background: #161822 !important;
            border-color: #f64e70 !important;
            box-shadow: 0 0 0 3px rgba(245, 54, 92, 0.22), 0 6px 18px rgba(0, 0, 0, 0.5) !important;
            outline: none;
        }
        .right-col .form-group:focus-within .form-control-feedback {
            color: #f64e70 !important;
        }
        .right-col input.form-control:-webkit-autofill,
        .right-col input.form-control:-webkit-autofill:hover,
        .right-col input.form-control:-webkit-autofill:focus {
            -webkit-text-fill-color: #ffffff !important;
            font-weight: 500;
            -webkit-box-shadow: 0 0 0px 1000px #111218 inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        .right-col .has-feedback .form-control-feedback {
            height: 46px;
            line-height: 46px;
            color: #94a3b8 !important;
            right: 8px;
            transition: color 0.2s ease;
        }
        .right-col label,
        .right-col .checkbox label {
            color: #e2e8f0 !important;
            font-size: 13.5px;
            font-weight: 500;
            text-shadow: none;
        }
        .right-col .btn-login,
        .right-col .btn-primary {
            width: 100%;
            height: 46px;
            background: linear-gradient(135deg, #f5365c 0%, #f64e70 42%, #245b80 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.14) !important;
            border-radius: 12px !important;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 0 24px !important;
            box-shadow: 0 10px 26px rgba(245, 54, 92, 0.28), 0 4px 14px rgba(0, 0, 0, 0.55);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }
        .right-col .btn-login:hover,
        .right-col .btn-login:focus,
        .right-col .btn-primary:hover,
        .right-col .btn-primary:focus {
            background: linear-gradient(135deg, #f64e70 0%, #e0244a 40%, #1b4663 100%) !important;
            box-shadow: 0 14px 32px rgba(245, 54, 92, 0.38), 0 6px 18px rgba(36, 91, 128, 0.35);
            transform: translateY(-1px);
            color: #ffffff !important;
        }
        .right-col a {
            color: rgba(226, 232, 240, 0.85);
            transition: color 0.18s ease;
        }
        .right-col a:hover {
            color: #f64e70;
        }
        .right-col a.pull-right {
            float: none !important;
            display: block;
            text-align: center;
            margin-top: 18px;
            color: rgba(226, 232, 240, 0.82);
            font-size: 13px;
            font-weight: 500;
        }
        .right-col a.pull-right:hover {
            color: #f64e70;
            text-decoration: underline;
        }
        .right-col .help-block {
            color: #fca5a5;
            font-size: 12.5px;
            margin-top: 6px;
        }
        #auth-left-col {
            position: relative;
            overflow: hidden;
            background-color: #050508;
            padding: 0;
        }
        .auth-bg-base,
        .auth-shatter-layer {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }
        .auth-bg-base {
            background-size: cover;
            background-position: center;
            z-index: 1;
        }
        .auth-shatter-layer {
            z-index: 2;
            perspective: 1100px;
        }
        .auth-shatter-piece {
            position: absolute;
            background-repeat: no-repeat;
            opacity: 1;
            will-change: transform;
            transition: transform 0.9s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .auth-shatter-piece.assembled {
            transform: translate3d(0, 0, 0) !important;
        }
    </style>

    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>

<body>
    @inject('request', 'Illuminate\Http\Request')
    @if (session('status') && session('status.success'))
        <input type="hidden" id="status_span" data-status="{{ session('status.success') }}" data-msg="{{ session('status.msg') }}">
    @endif
    <div class="container-fluid">
        <div class="row eq-height-row">
            <div id="auth-left-col" class="col-md-6 col-sm-6 hidden-xs left-col eq-height-col">
            </div>
            <script>
                (function () {
                    var leftCol = document.getElementById('auth-left-col');
                    if (!leftCol) return;

                    var images = [
                        "{{ asset('img/login-crm-team-4k.jpg') }}?v=1",
                        "{{ asset('img/login-crm-analytics-4k.jpg') }}?v=1",
                        "{{ asset('img/login-corporate-4k.jpg') }}?v=5",
                        "{{ asset('img/login-corporate-talking-4k.jpg') }}?v=2"
                    ];
                    var overlay = "linear-gradient(135deg, rgba(2, 2, 34, 0.56) 0%, rgba(5, 5, 10, 0.66) 55%, rgba(28, 6, 16, 0.72) 100%)";

                    // Preload all slides and keep Image objects so naturalWidth/Height match CSS cover math
                    var preloaded = {};
                    images.forEach(function (src) {
                        var img = new Image();
                        img.src = src;
                        preloaded[src] = img;
                    });

                    var baseLayer = document.createElement('div');
                    baseLayer.className = 'auth-bg-base';
                    leftCol.appendChild(baseLayer);

                    var tintLayer = document.createElement('div');
                    tintLayer.style.cssText = 'position:absolute;inset:0;z-index:3;pointer-events:none;background:' + overlay + ';';
                    leftCol.appendChild(tintLayer);

                    function setBaseImage(src) {
                        baseLayer.style.backgroundImage = "url('" + src + "')";
                    }

                    var idx = 0;
                    setBaseImage(images[idx]);

                    function shatterTransition(nextSrc) {
                        var rect = leftCol.getBoundingClientRect();
                        var w = rect.width;
                        var h = rect.height;
                        if (!w || !h) {
                            setBaseImage(nextSrc);
                            return;
                        }

                        var imgObj = preloaded[nextSrc];
                        var natW = (imgObj && imgObj.naturalWidth) ? imgObj.naturalWidth : w;
                        var natH = (imgObj && imgObj.naturalHeight) ? imgObj.naturalHeight : h;
                        var coverScale = Math.max(w / natW, h / natH);
                        var renderW = natW * coverScale;
                        var renderH = natH * coverScale;
                        var offsetX = (w - renderW) / 2;
                        var offsetY = (h - renderH) / 2;

                        var cols = 6;
                        var pieceW = Math.ceil(w / cols);

                        var layer = document.createElement('div');
                        layer.className = 'auth-shatter-layer';

                        var maxDelay = 0;
                        for (var c = 0; c < cols; c++) {
                            var piece = document.createElement('div');
                            piece.className = 'auth-shatter-piece';

                            var left = c * pieceW;
                            // +1px overlap prevents hairline seams between vertical strips
                            piece.style.left = left + 'px';
                            piece.style.top = '0px';
                            piece.style.width = (pieceW + 1) + 'px';
                            piece.style.height = h + 'px';
                            piece.style.backgroundImage = "url('" + nextSrc + "')";
                            piece.style.backgroundSize = renderW.toFixed(2) + 'px ' + renderH.toFixed(2) + 'px';
                            piece.style.backgroundPosition = (offsetX - left).toFixed(2) + 'px ' + offsetY.toFixed(2) + 'px';

                            // Pure horizontal slide from right to left (no scale or opacity pop)
                            var startX = w - left + 40;
                            piece.style.transform = 'translate3d(' + startX.toFixed(0) + 'px, 0, 0)';

                            var delay = c * 75;
                            if (delay > maxDelay) maxDelay = delay;
                            piece.style.transitionDelay = delay + 'ms';

                            layer.appendChild(piece);
                        }

                        leftCol.appendChild(layer);

                        // Trigger reflow then assemble shards from right to left
                        void layer.offsetWidth;
                        requestAnimationFrame(function () {
                            var children = layer.children;
                            for (var i = 0; i < children.length; i++) {
                                children[i].classList.add('assembled');
                            }
                        });

                        setTimeout(function () {
                            setBaseImage(nextSrc);
                            if (layer.parentNode) {
                                layer.parentNode.removeChild(layer);
                            }
                        }, maxDelay + 1020);
                    }

                    setInterval(function () {
                        idx = (idx + 1) % images.length;
                        shatterTransition(images[idx]);
                    }, 5000);
                })();
            </script>
            <div class="col-md-6 col-sm-6 col-xs-12 right-col eq-height-col">
                <div class="row">
                <div class="col-md-3 col-xs-4" style="text-align: left;">
                    <select class="form-control input-sm" id="change_lang" style="margin: 10px;">
                    @foreach(config('constants.langs') as $key => $val)
                        <option value="{{$key}}" 
                            @if( (empty(request()->lang) && config('app.locale') == $key) 
                            || request()->lang == $key) 
                                selected 
                            @endif
                        >
                            {{$val['full_name']}}
                        </option>
                    @endforeach
                    </select>
                </div>
                <div class="col-md-9 col-xs-8" style="text-align: right;padding-top: 10px;">
                    @if(!($request->segment(1) == 'business' && $request->segment(2) == 'register'))
                        <!-- Register Url -->
                        @if(config('constants.allow_registration'))
                            <!--<a href="{{ route('business.getRegister') }}@if(!empty(request()->lang)){{'?lang=' . request()->lang}} @endif" class="btn bg-maroon btn-flat" ><b>{{ __('business.not_yet_registered')}}</b> {{ __('business.register_now') }}</a>-->
                            <!-- pricing url -->
                            @if(Route::has('pricing') && config('app.env') != 'demo' && $request->segment(1) != 'pricing')
                                &nbsp; <a href="{{ action([\Modules\Superadmin\Http\Controllers\PricingController::class, 'index']) }}">@lang('superadmin::lang.pricing')</a>
                            @endif
                        @endif
                    @endif
                    @if($request->segment(1) != 'login')
                        &nbsp; &nbsp;<span class="text-white">{{ __('business.already_registered')}} </span><a href="{{ action([\App\Http\Controllers\Auth\LoginController::class, 'login']) }}@if(!empty(request()->lang)){{'?lang=' . request()->lang}} @endif">{{ __('business.sign_in') }}</a>
                    @endif
                </div>

                <div class="col-md-12 col-xs-12 right-brand-header">
                    <div class="brand-lockup">
                        <img src="{{ asset('img/akalp-logo.png') }}" alt="Akalp Logo" class="brand-logo-img">
                        <span>Akalp</span>
                    </div>
                </div>
                
                @yield('content')
                </div>
                
                    
            </div>
            
        </div>
        
    </div>

    
    @include('layouts.partials.javascripts')
    
    <!-- Scripts -->
    <script src="{{ asset('js/login.js?v=' . $asset_v) }}"></script>
    
    @yield('javascript')

    <script type="text/javascript">
        $(document).ready(function(){
            $('.select2_register').select2();

            $('input').iCheck({
                checkboxClass: 'icheckbox_square-blue',
                radioClass: 'iradio_square-blue',
                increaseArea: '20%' // optional
            });
        });
    </script>
</body>

</html>