@extends('layouts.app')
@section('title', 'Hiring Pipeline')

@section('content')
<section class="content-header">
    <h1>Hiring Pipeline</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-body">
                    <div class="pipeline-board" style="display: flex; overflow-x: auto; gap: 15px; padding-bottom: 10px;">
                        @foreach($stages as $stage)
                        <div class="pipeline-column" style="min-width: 300px; background: #f4f6f9; border-radius: 5px; padding: 10px; border-top: 4px solid {{ $stage->color_code ?? '#3c8dbc' }};">
                            <h4 style="margin-top: 0;">{{ $stage->name }} <span class="badge bg-blue pull-right">{{ $stage->candidates->count() }}</span></h4>
                            <div class="pipeline-candidates" style="min-height: 200px;">
                                @foreach($stage->candidates as $candidate)
                                <div class="candidate-card" style="background: #fff; padding: 10px; margin-bottom: 10px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                    <strong>{{ $candidate->first_name }} {{ $candidate->last_name }}</strong><br>
                                    <small><i class="fa fa-briefcase"></i> {{ $candidate->jobOpening->title ?? 'N/A' }}</small><br>
                                    <small><i class="fa fa-calendar"></i> Applied: {{ \Carbon\Carbon::parse($candidate->applied_date)->format('M d, Y') }}</small><br>
                                    @if(!is_null($candidate->total_score))
                                        @php $recMeta = app(\App\Services\RecruitmentScoringService::class)->getRecommendationMeta($candidate->recommendation); @endphp
                                        <small>
                                            <i class="fa fa-star"></i> Score: <strong>{{ number_format($candidate->total_score, 1) }}/100</strong>
                                            @if($candidate->recommendation)
                                                <span class="label label-{{ $recMeta['class'] ?? 'default' }}" style="font-size: 10px;">{{ $candidate->recommendation }}</span>
                                            @endif
                                        </small><br>
                                    @endif
                                    <div style="margin-top: 5px;">
                                        <a href="{{ route('admin.candidates.show', $candidate->id) }}" class="btn btn-xs btn-default">View</a>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
