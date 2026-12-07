@php
    $essentials_unread_messages = 0;
    if (auth()->user()->can('essentials.view_message') || auth()->user()->can('essentials.create_message')) {
        $essentials_unread_messages = \Modules\Essentials\Utils\EssentialsMessageUtil::getUnreadCount();
    }
@endphp
<style>
    .essentials-msg-tab-badge {
        display: inline-block;
        min-width: 18px;
        height: 18px;
        line-height: 18px;
        padding: 0 5px;
        margin-left: 6px;
        border-radius: 50%;
        background-color: #dd4b39;
        color: #fff !important;
        font-size: 11px;
        font-weight: bold;
        text-align: center;
        vertical-align: middle;
    }
    .essentials-msg-tab-badge:empty,
    .essentials-msg-tab-badge.hidden {
        display: none;
    }
</style>
<section class="no-print">
    <nav class="navbar navbar-default bg-white m-4">
        <div class="container-fluid">
            <!-- Brand and toggle get grouped for better mobile display -->
            <div class="navbar-header">
                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#bs-example-navbar-collapse-1" aria-expanded="false">
                    <span class="sr-only">Toggle navigation</span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>
                <a class="navbar-brand" href="{{action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'index'])}}"><i class="fas fa-check-circle"></i> {{__('essentials::lang.essentials')}}</a>
            </div>

            <!-- Collect the nav links, forms, and other content for toggling -->
            <div class="collapse navbar-collapse" id="bs-example-navbar-collapse-1">
                <ul class="nav navbar-nav">
                    <li @if(request()->segment(2) == 'todo') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'index'])}}">@lang('essentials::lang.todo')</a></li>

                    <li @if(request()->segment(2) == 'document' && request()->get('type') != 'memos') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\DocumentController::class, 'index'])}}">@lang('essentials::lang.document')</a></li>

                    <li @if(request()->segment(2) == 'document' && request()->get('type') == 'memos') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\DocumentController::class, 'index']) .'?type=memos'}}">@lang('essentials::lang.memos')</a></li>

                    <li @if(request()->segment(2) == 'reminder') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\ReminderController::class, 'index'])}}">@lang('essentials::lang.reminders')</a></li>
                    @if (auth()->user()->can('essentials.view_message') || auth()->user()->can('essentials.create_message'))
                        <li @if(request()->segment(1) == 'chat') class="active" @endif>
                            <a href="{{ route('chat.index') }}">
                                @lang('essentials::lang.messages')
                                <span id="essentials_messages_tab_badge" class="essentials-msg-tab-badge @if($essentials_unread_messages < 1) hidden @endif">{{ $essentials_unread_messages > 99 ? '99+' : $essentials_unread_messages }}</span>
                            </a>
                        </li>
                    @endif
                    <li @if(request()->segment(2) == 'knowledge-base') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\KnowledgeBaseController::class, 'index'])}}">@lang('essentials::lang.knowledge_base')</a></li>
                    @if (auth()->user()->can('edit_essentials_settings'))
                        <li @if(request()->segment(2) == 'hrm' && request()->segment(2) == 'settings') class="active" @endif><a href="{{action([\Modules\Essentials\Http\Controllers\EssentialsSettingsController::class, 'edit'])}}">@lang('business.settings')</a></li>
                    @endif
                </ul>

            </div><!-- /.navbar-collapse -->
        </div><!-- /.container-fluid -->
    </nav>
</section>
@if(auth()->user()->can('essentials.view_message') || auth()->user()->can('essentials.create_message'))
<script type="text/javascript">
    $(document).ready(function () {
        function updateEssentialsMessagesTabBadge(count) {
            var $badge = $('#essentials_messages_tab_badge');
            if (!$badge.length) {
                return;
            }
            count = parseInt(count, 10) || 0;
            if (count > 0) {
                $badge.text(count > 99 ? '99+' : count).removeClass('hidden');
            } else {
                $badge.text('').addClass('hidden');
            }
        }

        function refreshEssentialsMessagesTabBadge() {
            $.ajax({
                url: "{{ action([\Modules\Essentials\Http\Controllers\EssentialsMessageController::class, 'getUnreadCount']) }}",
                dataType: 'json',
                global: false,
                success: function (data) {
                    updateEssentialsMessagesTabBadge(data.count);
                }
            });
        }

        var msg_refresh = "{{ config('essentials::config.chat_refresh_interval', 20) }}";
        msg_refresh = parseInt(msg_refresh, 10) * 1000;
        if (msg_refresh > 0) {
            setInterval(refreshEssentialsMessagesTabBadge, msg_refresh);
        }
    });
</script>
@endif
