<!-- Birthday Widget -->
<div class="col-md-4">
    <div class="box box-primary dash-user-card">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fas fa-birthday-cake text-danger"></i> @lang('lang_v1.birthdays')
                @if($birthdays->count() > 0)
                    <span class="badge bg-red">{{ $birthdays->count() }}</span>
                @endif
            </h3>
        </div>
        <div class="box-body" style="padding: 0;">
            @if($birthdays->count() > 0)
                @php
                    $__auth_id = (int) auth()->id();
                    $__biz_id = (int) (session('user.business_id') ?: optional(auth()->user())->business_id);
                    $__wished_ids = [];
                    if ($__auth_id > 0 && class_exists(\Modules\Essentials\Entities\EssentialsMessage::class)) {
                        try {
                            $__wished_ids = \Modules\Essentials\Entities\EssentialsMessage::where('business_id', $__biz_id)
                                ->where('user_id', $__auth_id)
                                ->where('message_type', 'user')
                                ->whereIn('recipient_user_id', $birthdays->pluck('id')->all())
                                ->whereDate('created_at', \Carbon\Carbon::today())
                                ->where('message', 'like', '%Birthday%')
                                ->pluck('recipient_user_id')
                                ->map(fn ($id) => (int) $id)
                                ->unique()
                                ->all();
                        } catch (\Throwable $e) {
                            $__wished_ids = [];
                        }
                    }
                @endphp
                <ul class="dash-user-list">
                    @foreach($birthdays as $birthday_user)
                        @php
                            $b_full_name = $birthday_user->user_full_name ?: '-';
                            $b_dept_name = optional($birthday_user->department)->name;
                            $b_initials = strtoupper(substr(trim($birthday_user->first_name ?: $b_full_name), 0, 1) . substr(trim($birthday_user->last_name ?: ''), 0, 1));
                            $b_photo_url = optional($birthday_user->media)->display_url;
                            $is_self = (int) $birthday_user->id === $__auth_id;
                            $already_wished = in_array((int) $birthday_user->id, $__wished_ids, true);
                        @endphp
                        <li class="dash-user-item">
                            <div class="dash-user-left">
                                @if(! empty($b_photo_url))
                                    <img src="{{ $b_photo_url }}" alt="{{ $b_full_name }}" class="dash-user-avatar" style="object-fit: cover;">
                                @else
                                    <span class="dash-user-avatar" style="background: #ffe4e6; color: #be123c;">{{ $b_initials ?: 'B' }}</span>
                                @endif
                                <div class="dash-user-info">
                                    <span class="dash-user-name" title="{{ $b_full_name }}">
                                        {{ $b_full_name }}
                                        @if($is_self)
                                            <span class="label label-info" style="margin-left: 4px;">You</span>
                                        @endif
                                    </span>
                                    <span class="dash-user-meta">{{ $b_dept_name ? ($b_dept_name . ' • 🎉') : '🎉 Birthday Today!' }}</span>
                                </div>
                            </div>
                            <div class="dash-header-actions">
                                @if(! $is_self)
                                    @if($already_wished)
                                        <a href="{{ route('chat.index') }}?type=user&id={{ $birthday_user->id }}"
                                           class="btn btn-xs btn-success"
                                           title="View Birthday Greeting in Team Chat">
                                            🎉 Wished
                                        </a>
                                    @else
                                        <button type="button"
                                                class="btn btn-xs btn-primary js-wish-birthday-btn"
                                                data-user-id="{{ $birthday_user->id }}"
                                                data-user-name="{{ $b_full_name }}"
                                                data-first-name="{{ trim($birthday_user->first_name ?: $b_full_name) }}"
                                                title="Send Birthday Greeting via Team Chat">
                                            🎂 Send Wish
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="dash-empty-state">@lang('lang_v1.no_birthdays_today')</p>
            @endif
        </div>
    </div>
</div>
