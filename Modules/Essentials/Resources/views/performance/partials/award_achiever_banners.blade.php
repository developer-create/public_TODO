@if(!empty($is_monthly_award_achiever) || !empty($is_yearly_award_achiever))
<style>
    .perf-award-banner {
        border-radius: 10px;
        padding: 16px 18px;
        margin-bottom: 16px;
        color: #fff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.12);
    }
    .perf-award-banner::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -20px;
        width: 140px;
        height: 140px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.12);
    }
    .perf-award-banner.monthly {
        background: linear-gradient(135deg, #f6d365 0%, #fda085 45%, #f7971e 100%);
    }
    .perf-award-banner.yearly {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 55%, #5b2c87 100%);
        margin-top: 0;
    }
    .perf-award-banner .award-icon {
        float: left;
        font-size: 34px;
        margin-right: 14px;
        line-height: 1;
        text-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    }
    .perf-award-banner .award-title {
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 4px;
        letter-spacing: 0.3px;
    }
    .perf-award-banner .award-subtitle {
        margin: 0;
        font-size: 13px;
        opacity: 0.95;
    }
    .perf-award-banner .award-badge {
        display: inline-block;
        margin-top: 8px;
        padding: 4px 10px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.22);
        font-size: 12px;
        font-weight: 600;
    }
</style>

@if(!empty($is_monthly_award_achiever))
    <div class="perf-award-banner monthly">
        <i class="fa fa-trophy award-icon"></i>
        <p class="award-title">@lang('essentials::lang.award_achiever_of_month')</p>
        <p class="award-subtitle">@lang('essentials::lang.monthly_reward_achiever_message', ['period' => $award_month_label ?? ''])</p>
        <span class="award-badge"><i class="fa fa-star"></i> @lang('essentials::lang.monthly_reward_achiever')</span>
    </div>
@endif

@if(!empty($is_yearly_award_achiever))
    <div class="perf-award-banner yearly">
        <i class="fa fa-certificate award-icon"></i>
        <p class="award-title">@lang('essentials::lang.award_achiever_of_year')</p>
        <p class="award-subtitle">@lang('essentials::lang.yearly_reward_achiever_message', ['year' => $award_year_label ?? ''])</p>
        <span class="award-badge"><i class="fa fa-diamond"></i> @lang('essentials::lang.yearly_reward_achiever')</span>
    </div>
@endif
@endif
