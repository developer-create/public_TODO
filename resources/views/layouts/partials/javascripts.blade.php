<script type="text/javascript">
    base_path = "{{url('/')}}";
    //used for push notification
    APP = {};
    APP.PUSHER_APP_KEY = '{{config('broadcasting.connections.pusher.key')}}';
    APP.PUSHER_APP_CLUSTER = '{{config('broadcasting.connections.pusher.options.cluster')}}';
    APP.INVOICE_SCHEME_SEPARATOR = '{{config('constants.invoice_scheme_separator')}}';
    //variable from app service provider
    APP.PUSHER_ENABLED = '{{$__is_pusher_enabled}}';
    @auth
        @php
            $user = Auth::user();
        @endphp
        APP.USER_ID = "{{$user->id}}";
    @else
        APP.USER_ID = '';
    @endauth
</script>

<!--[if lt IE 9]>
<script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js?v=$asset_v"></script>
<script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js?v=$asset_v"></script>
<![endif]-->
<script src="{{ asset('js/vendor.js?v=' . $asset_v) }}"></script>

@if(file_exists(public_path('js/lang/' . session()->get('user.language', config('app.locale')) . '.js')))
    <script src="{{ asset('js/lang/' . session()->get('user.language', config('app.locale') ) . '.js?v=' . $asset_v) }}"></script>
@else
    <script src="{{ asset('js/lang/en.js?v=' . $asset_v) }}"></script>
@endif
@php
    $business_date_format = session('business.date_format', config('constants.default_date_format'));
    $datepicker_date_format = str_replace('d', 'dd', $business_date_format);
    $datepicker_date_format = str_replace('m', 'mm', $datepicker_date_format);
    $datepicker_date_format = str_replace('Y', 'yyyy', $datepicker_date_format);

    $moment_date_format = str_replace('d', 'DD', $business_date_format);
    $moment_date_format = str_replace('m', 'MM', $moment_date_format);
    $moment_date_format = str_replace('Y', 'YYYY', $moment_date_format);

    $business_time_format = session('business.time_format');
    $moment_time_format = 'HH:mm';
    if($business_time_format == 12){
        $moment_time_format = 'hh:mm A';
    }

    $common_settings = !empty(session('business.common_settings')) ? session('business.common_settings') : [];

    $default_datatable_page_entries = !empty($common_settings['default_datatable_page_entries']) ? $common_settings['default_datatable_page_entries'] : 25;
@endphp

<script>
    Dropzone.autoDiscover = false;
    moment.tz.setDefault('{{ Session::get("business.time_zone") }}');
    $(document).ready(function(){
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        @if(config('app.debug') == false)
            $.fn.dataTable.ext.errMode = 'throw';
        @endif
    });
    
    var financial_year = {
        start: moment('{{ Session::get("financial_year.start") }}'),
        end: moment('{{ Session::get("financial_year.end") }}'),
    }
    @if(file_exists(public_path('AdminLTE/plugins/select2/lang/' . session()->get('user.language', config('app.locale')) . '.js')))
    //Default setting for select2
    $.fn.select2.defaults.set("language", "{{session()->get('user.language', config('app.locale'))}}");
    @endif

    var datepicker_date_format = "{{$datepicker_date_format}}";
    var moment_date_format = "{{$moment_date_format}}";
    var moment_time_format = "{{$moment_time_format}}";

    var app_locale = "{{session()->get('user.language', config('app.locale'))}}";

    var non_utf8_languages = [
        @foreach(config('constants.non_utf8_languages') as $const)
        "{{$const}}",
        @endforeach
    ];

    var __default_datatable_page_entries = "{{$default_datatable_page_entries}}";

    var __new_notification_count_interval = "{{config('constants.new_notification_count_interval', 60)}}000";
</script>

@if(file_exists(public_path('js/lang/' . session()->get('user.language', config('app.locale')) . '.js')))
    <script src="{{ asset('js/lang/' . session()->get('user.language', config('app.locale') ) . '.js?v=' . $asset_v) }}"></script>
@else
    <script src="{{ asset('js/lang/en.js?v=' . $asset_v) }}"></script>
@endif

<script src="{{ asset('js/functions.js?v=' . $asset_v) }}"></script>
<script src="{{ asset('js/common.js?v=' . $asset_v) }}"></script>
<script src="{{ asset('js/app.js?v=' . $asset_v) }}"></script>
<script src="{{ asset('js/help-tour.js?v=' . $asset_v) }}"></script>
<script src="{{ asset('js/documents_and_note.js?v=' . $asset_v) }}"></script>

<!-- TODO -->
@if(file_exists(public_path('AdminLTE/plugins/select2/lang/' . session()->get('user.language', config('app.locale')) . '.js')))
    <script src="{{ asset('AdminLTE/plugins/select2/lang/' . session()->get('user.language', config('app.locale') ) . '.js?v=' . $asset_v) }}"></script>
@endif
@php
    $validation_lang_file = 'messages_' . session()->get('user.language', config('app.locale') ) . '.js';
@endphp
@if(file_exists(public_path() . '/js/jquery-validation-1.16.0/src/localization/' . $validation_lang_file))
    <script src="{{ asset('js/jquery-validation-1.16.0/src/localization/' . $validation_lang_file . '?v=' . $asset_v) }}"></script>
@endif

@if(!empty($__system_settings['additional_js']))
    {!! $__system_settings['additional_js'] !!}
@endif
@yield('javascript')

@stack('js')

@if(Module::has('Essentials'))
  @includeIf('essentials::layouts.partials.footer_part')
@endif

<script type="text/javascript">
    $(document).ready( function(){
        var locale = "{{session()->get('user.language', config('app.locale'))}}";
        var isRTL = @if(in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl'))) true; @else false; @endif

        $('#calendar').fullCalendar('option', {
            locale: locale,
            isRTL: isRTL
        });
    });
</script>


@if(auth()->check())
<script type="text/javascript">
(function() {
    var rootBase = (typeof base_path !== 'undefined' && base_path)
        ? String(base_path).replace(/\/+$/, '')
        : "{{ rtrim(url('/'), '/') }}";
    var pollUrl = rootBase + "/get-total-unread";
    var loadListUrl = rootBase + "/load-more-notifications?page=1";
    var baseDocTitle = document.title.replace(/^\(\d+\)\s*/, '');
    var audioCtx = null;
    var lastNotifId = localStorage.getItem('akalp_last_notif_id') || '';
    var lastUnreadCount = parseInt($('span.notifications_count').first().text(), 10) || 0;
    var isFirstCheck = true;

    function unlockAudio() {
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            if (!audioCtx) audioCtx = new AC();
            if (audioCtx.state === 'suspended') audioCtx.resume();
        } catch (e) {}
    }
    ['click', 'keydown', 'touchstart'].forEach(function(evt) {
        document.addEventListener(evt, unlockAudio, { once: true, passive: true });
    });

    function playNotificationChime() {
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            if (!audioCtx) audioCtx = new AC();
            if (audioCtx.state === 'suspended') audioCtx.resume();

            var now = audioCtx.currentTime;
            var notes = [880, 1174.66];
            notes.forEach(function(freq, i) {
                var osc = audioCtx.createOscillator();
                var gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + i * 0.12);
                gain.gain.setValueAtTime(0.001, now + i * 0.12);
                gain.gain.exponentialRampToValueAtTime(0.24, now + i * 0.12 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.12 + 0.35);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(now + i * 0.12);
                osc.stop(now + i * 0.12 + 0.38);
            });
        } catch (e) {}
    }

    function updateBadgeNumber(count) {
        var num = parseInt(count, 10) || 0;
        var $badge = $('span.notifications_count');
        if ($badge.length) {
            $badge.text(num);
            if (num > 0) {
                $badge.removeClass('label-default label-warning').addClass('label-danger akalp-notif-has-unread');
            } else {
                $badge.removeClass('label-danger label-warning akalp-notif-has-unread').addClass('label-default');
            }
        }
        var $sideBadge = $('span.akalp-alerts-sidebar-badge');
        if ($sideBadge.length) {
            $sideBadge.text(num);
            if (num > 0) {
                $sideBadge.removeClass('label-default').addClass('label-warning');
            } else {
                $sideBadge.removeClass('label-warning').addClass('label-default');
            }
        }
        var $pageBadge = $('#akalp_alerts_page_badge');
        if ($pageBadge.length) {
            $pageBadge.text(num);
        }
        document.title = num > 0 ? ('(' + num + ') ' + baseDocTitle) : baseDocTitle;
    }

    function refreshBellDropdownList() {
        if (!$('ul#notifications_list').length) return;
        fetch(loadListUrl + '&_t=' + Date.now(), {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.ok ? r.text() : null; })
        .then(function(result) {
            if (result !== null) {
                $('ul#notifications_list li.notification-li').remove();
                $('ul#notifications_list').prepend(result);
                $('li.load_more_li').removeClass('hide');
            }
        })
        .catch(function() {});
    }

    $(document).on('click', 'a.load_notifications', function() {
        setTimeout(function() {
            updateBadgeNumber(0);
            lastUnreadCount = 0;
        }, 600);
    });

    function pollNotifications() {
        if (!$('span.notifications_count').length && !$('span.akalp-alerts-sidebar-badge').length) return;
        fetch(pollUrl + '?_t=' + Date.now(), {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function(r) { return r.ok ? r.json() : null; })
        .then(function(data) {
            if (!data || typeof data.total_unread === 'undefined') return;
            var newCount = parseInt(data.total_unread, 10) || 0;
            var latest = data.latest || null;
            var latestId = latest && latest.id ? String(latest.id) : '';

            updateBadgeNumber(newCount);

            var hasBrandNew = (newCount > lastUnreadCount) || (!isFirstCheck && latestId !== '' && latestId !== lastNotifId);

            if (hasBrandNew) {
                $('#show_unread_notifications').data('loaded', false).attr('data-loaded', 'false');
                if ($('.notifications-menu').hasClass('open')) {
                    refreshBellDropdownList();
                }
                playNotificationChime();
                if (typeof toastr !== 'undefined' && latest && latest.msg) {
                    var toastHtml = latest.msg;
                    if (latest.link && latest.link !== '#') {
                        toastHtml = '<a href="' + latest.link + '" style="color:#fff;text-decoration:underline;">' + latest.msg + '</a>';
                    }
                    toastr.info(toastHtml, 'New Notification (' + newCount + ')', {
                        timeOut: 6000,
                        closeButton: true,
                        progressBar: true
                    });
                }
                $(document).trigger('akalp:new-notification', [data]);
            }

            if (latestId !== '') {
                lastNotifId = latestId;
                localStorage.setItem('akalp_last_notif_id', latestId);
            }
            lastUnreadCount = newCount;
            isFirstCheck = false;
        })
        .catch(function() {});
    }

    setTimeout(pollNotifications, 800);
    setInterval(pollNotifications, 3000);
})();

// Global DateTimePicker / DatePicker viewport positioning fix (prevents clipping inside modals & tables)
(function() {
    function positionFloatingPicker(inputEl, $widget) {
        if (!inputEl || !$widget || !$widget.length) return;
        var rect = inputEl.getBoundingClientRect();
        if (!rect || (rect.width === 0 && rect.height === 0)) return;

        var vw = window.innerWidth || document.documentElement.clientWidth;
        var vh = window.innerHeight || document.documentElement.clientHeight;
        var w = $widget.outerWidth() || 280;
        var h = $widget.outerHeight() || 290;

        var top = rect.bottom + 6;
        if (top + h > vh - 10) {
            top = rect.top - h - 6;
        }
        if (top < 12) {
            top = 12;
        }

        var left = rect.left;
        if (left + w > vw - 12) {
            left = Math.max(12, vw - w - 12);
        }
        if (left < 12) {
            left = 12;
        }

        $widget.css({
            position: 'fixed',
            top: top + 'px',
            left: left + 'px',
            right: 'auto',
            bottom: 'auto',
            zIndex: 99999
        });
    }

    var lastPickerInput = null;

    $(document).on('dp.show', function(e) {
        var inputEl = e.target;
        lastPickerInput = inputEl;
        setTimeout(function() {
            var $widget = $(inputEl).closest('.input-group, td, .form-group, body').find('.bootstrap-datetimepicker-widget:visible').first();
            if (!$widget.length) {
                $widget = $('.bootstrap-datetimepicker-widget:visible').last();
            }
            positionFloatingPicker(inputEl, $widget);
        }, 0);
    });

    // Prevent clicking inside the datetimepicker (e.g. clock icon or time arrows) from blurring/closing the input
    $(document).on('mousedown', '.bootstrap-datetimepicker-widget', function(e) {
        if (!$(e.target).is('input, textarea, select')) {
            e.preventDefault();
        }
    });

    // Re-position after toggling between Date and Time views so Time Picker never clips off-screen
    $(document).on('click', '.bootstrap-datetimepicker-widget [data-action="togglePicker"]', function() {
        var $widget = $(this).closest('.bootstrap-datetimepicker-widget');
        setTimeout(function() {
            if (lastPickerInput && $widget.length) {
                positionFloatingPicker(lastPickerInput, $widget);
            }
        }, 50);
    });

    // Clicking calendar/clock addon icon opens its sibling datetimepicker/datepicker input
    $(document).on('click', '.input-group-addon', function() {
        var $input = $(this).siblings('input').first();
        if ($input.length && ($input.data('DateTimePicker') || $input.data('datepicker'))) {
            $input.focus();
            if ($input.data('DateTimePicker')) {
                $input.data('DateTimePicker').show();
            }
        }
    });
})();
</script>
@endif
