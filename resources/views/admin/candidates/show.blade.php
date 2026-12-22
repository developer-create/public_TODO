@extends('layouts.app')
@section('title', 'Candidate Profile')

@section('content')
<section class="content-header">
    <h1>
        {{ $candidate->first_name }} {{ $candidate->last_name }} <small>Candidate Profile</small>
        <a href="{{ route('admin.candidates.edit', $candidate->id) }}" class="btn btn-sm btn-primary pull-right"><i class="fa fa-edit"></i> Edit Candidate</a>
    </h1>
</section>

<section class="content">
    <div class="row">
        <!-- Left Col: Details -->
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Basic Details</h3>
                </div>
                <div class="box-body">
                    <p><strong>Email:</strong> {{ $candidate->email }}</p>
                    <p><strong>Mobile:</strong> {{ $candidate->mobile }}</p>
                    <p><strong>Applied For:</strong> {{ $candidate->jobOpening->title ?? 'N/A' }}</p>
                    <p><strong>Source:</strong> {{ $candidate->display_source !== '' ? $candidate->display_source : '—' }}</p>
                    <p><strong>Current Stage:</strong> <span class="label" style="background: {{ $candidate->currentStage->color_code ?? '#333' }}">{{ $candidate->currentStage->name ?? 'N/A' }}</span></p>
                    @php $expDisp = trim((string) ($candidate->total_experience ?? '')); @endphp
                    <p><strong>Experience:</strong> {{ $expDisp === '' ? '—' : (is_numeric($expDisp) ? $expDisp . ' Years' : $expDisp) }}</p>
                    <p><strong>Current Salary:</strong> {{ $candidate->current_salary }}</p>
                    <p><strong>Expected Salary:</strong> {{ $candidate->expected_salary }}</p>
                    @php
                        $recMeta = app(\App\Services\RecruitmentScoringService::class)->getRecommendationMeta($candidate->recommendation);
                    @endphp
                    <p><strong>Total Score:</strong>
                        @if(!is_null($candidate->total_score))
                            <span class="badge bg-blue">{{ number_format($candidate->total_score, 1) }}/100</span>
                        @else
                            <span class="text-muted">Not evaluated</span>
                        @endif
                    </p>
                    <p><strong>Recommendation:</strong>
                        @if($candidate->recommendation)
                            <span class="label label-{{ $recMeta['class'] ?? 'default' }}">{{ $candidate->recommendation }}</span>
                        @else
                            <span class="text-muted">Pending evaluation</span>
                        @endif
                    </p>
                    @if($candidate->last_evaluated_at)
                    <p><strong>Last Evaluated:</strong> {{ $candidate->last_evaluated_at->format('d M Y h:i A') }}</p>
                    @endif
                    
                    @if($candidate->resume_path)
                    <hr>
                    @php
                        $resume_url = str_starts_with($candidate->resume_path, 'uploads/') ? asset($candidate->resume_path) : Storage::url($candidate->resume_path);
                        if (request()->getBasePath() && !str_contains($resume_url, request()->getBasePath())) {
                            $resume_url = str_replace(request()->getSchemeAndHttpHost(), request()->getSchemeAndHttpHost() . request()->getBasePath(), $resume_url);
                        }
                    @endphp
                    <a href="{{ $resume_url }}" target="_blank" class="btn btn-primary btn-block"><i class="fa fa-download"></i> View / Download Resume</a>
                    @endif
                </div>
            </div>

            <!-- Change Stage Form -->
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">Update Stage</h3>
                </div>
                <div class="box-body">
                    <form action="{{ route('admin.candidates.move_stage', $candidate->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Move To Stage</label>
                            <select name="stage_id" class="form-control" required>
                                @foreach($stages as $stage)
                                <option value="{{ $stage->id }}" {{ $candidate->current_stage_id == $stage->id ? 'selected' : '' }}>{{ $stage->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Remarks</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning btn-block">Update Stage</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Col: Timeline & Notes -->
        <div class="col-md-8">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#timeline" data-toggle="tab">Stage Timeline</a></li>
                    <li><a href="#notes" data-toggle="tab">HR Notes</a></li>
                    <li><a href="#interviews" data-toggle="tab">Interviews</a></li>
                    <li><a href="#evaluation" data-toggle="tab">Scoring & Evaluation</a></li>
                </ul>
                <div class="tab-content">
                    <!-- Timeline Tab -->
                    <div class="tab-pane active" id="timeline">
                        <ul class="timeline">
                            @foreach($candidate->stageHistories as $history)
                            <li>
                                <i class="fa fa-arrow-right bg-blue"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="fa fa-clock-o"></i> {{ $history->created_at->format('d M Y h:i A') }}</span>
                                    <h3 class="timeline-header">Moved to <strong>{{ $history->toStage->name ?? 'Unknown' }}</strong></h3>
                                    <div class="timeline-body">
                                        @if($history->fromStage)
                                            <p><em>Previous Stage: {{ $history->fromStage->name }}</em> (Duration: {{ round($history->duration_minutes / 1440, 1) }} days)</p>
                                        @endif
                                        @if($history->notes)
                                            <p><strong>Remarks:</strong> {{ $history->notes }}</p>
                                        @endif
                                    </div>
                                </div>
                            </li>
                            @endforeach
                            <li>
                                <i class="fa fa-clock-o bg-gray"></i>
                            </li>
                        </ul>
                    </div>

                    <!-- Notes Tab -->
                    <div class="tab-pane" id="notes">
                        <form action="{{ route('admin.candidates.add_note', $candidate->id) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <textarea name="note" class="form-control" rows="3" placeholder="Add a new note..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Note</button>
                        </form>
                        <hr>
                        @foreach($candidate->notes as $note)
                        <div class="post">
                            <div class="user-block">
                                <span class="username">
                                    <a href="#">{{ $note->adder->first_name ?? 'System' }}</a>
                                </span>
                                <span class="description">Added at - {{ $note->created_at->format('d M Y h:i A') }}</span>
                            </div>
                            <p>{{ $note->note }}</p>
                        </div>
                        @endforeach
                    </div>
                    
                    <!-- Interviews Tab -->
                    <div class="tab-pane" id="interviews">
                        <!-- Add Interview Button -->
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#scheduleInterviewModal">Schedule Interview</button>
                        <hr>
                        <table class="table table-bordered">
                            <tr>
                                <th>Date</th>
                                <th>Round</th>
                                <th>Type</th>
                                <th>Interviewer</th>
                                <th>Status</th>
                            </tr>
                            @foreach($candidate->interviews as $interview)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($interview->interview_date)->format('d M Y') }} at {{ $interview->interview_time }}</td>
                                <td>{{ $interview->interview_round }}</td>
                                <td>{{ $interview->interview_type }}</td>
                                <td>{{ $interview->interviewer_name }}</td>
                                <td>{{ $interview->status }}</td>
                            </tr>
                            @endforeach
                        </table>
                    </div>

                    <!-- Evaluation Tab -->
                    <div class="tab-pane" id="evaluation">
                        <div class="row">
                            <div class="col-md-7">
                                <h4>100-Point Candidate Scoring</h4>
                                <p class="text-muted">Rate each criterion and save to calculate total score and HR recommendation.</p>

                                <form action="{{ route('admin.candidates.evaluate', $candidate->id) }}" method="POST" id="candidateEvaluationForm">
                                    @csrf
                                    <table class="table table-bordered table-condensed">
                                        <thead>
                                            <tr>
                                                <th>Criteria</th>
                                                <th style="width: 45%;">Evaluation Parameters</th>
                                                <th style="width: 80px;">Max</th>
                                                <th style="width: 100px;">Score</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($scoringCriteria as $field => $meta)
                                            <tr>
                                                <td><strong>{{ $meta['label'] }}</strong></td>
                                                <td><small>{{ $meta['description'] }}</small></td>
                                                <td class="text-center">{{ $meta['max'] }}</td>
                                                <td>
                                                    <input type="number"
                                                           name="{{ $field }}"
                                                           class="form-control input-sm score-input"
                                                           min="0"
                                                           max="{{ $meta['max'] }}"
                                                           value="{{ old($field, optional($candidate->latestEvaluation)->{$field} ?? 0) }}"
                                                           data-max="{{ $meta['max'] }}"
                                                           required>
                                                </td>
                                            </tr>
                                            @endforeach
                                            <tr class="bg-gray">
                                                <td colspan="2" class="text-right"><strong>Total</strong></td>
                                                <td class="text-center"><strong>100</strong></td>
                                                <td class="text-center"><strong id="liveTotalScore">0</strong></td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Link to Interview (optional)</label>
                                                <select name="interview_id" class="form-control">
                                                    <option value="">General Evaluation</option>
                                                    @foreach($candidate->interviews as $interview)
                                                    <option value="{{ $interview->id }}">
                                                        {{ \Carbon\Carbon::parse($interview->interview_date)->format('d M Y') }} — {{ $interview->interview_round }} ({{ $interview->status }})
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Live Recommendation</label>
                                                <p style="margin-top: 7px;"><span id="liveRecommendation" class="label label-default">Enter scores</span></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Evaluation Notes</label>
                                        <textarea name="notes" class="form-control" rows="3" placeholder="Overall evaluation remarks...">{{ old('notes') }}</textarea>
                                    </div>

                                    @can('candidate.update')
                                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Save Evaluation</button>
                                    @endcan
                                </form>
                            </div>

                            <div class="col-md-5">
                                <div class="box box-solid box-default">
                                    <div class="box-header with-border">
                                        <h3 class="box-title">Score Rating Guide</h3>
                                    </div>
                                    <div class="box-body no-padding">
                                        <table class="table table-condensed">
                                            <tr><th>Total Score</th><th>Recommendation</th></tr>
                                            @foreach($recommendationBands as $band)
                                            <tr>
                                                <td>{{ $band['min'] }}–{{ $band['max'] }}</td>
                                                <td><span class="label label-{{ $band['class'] }}">{{ $band['label'] }}</span></td>
                                            </tr>
                                            @endforeach
                                        </table>
                                    </div>
                                </div>

                                <div class="box box-solid box-info">
                                    <div class="box-header with-border">
                                        <h3 class="box-title">Suggested Recruitment Stages</h3>
                                    </div>
                                    <div class="box-body">
                                        <ol style="padding-left: 18px; margin-bottom: 0;">
                                            @foreach($suggestedStages as $stageName)
                                            <li>{{ $stageName }}</li>
                                            @endforeach
                                        </ol>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h4>Mandatory Checks <small class="text-muted">(Separate from score)</small></h4>
                        <form action="{{ route('admin.candidates.mandatory_checks', $candidate->id) }}" method="POST">
                            @csrf
                            <div class="row">
                                @foreach($mandatoryChecks as $field => $label)
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ $label }}</label>
                                        <select name="{{ $field }}" class="form-control" required>
                                            @foreach($checkStatuses as $statusKey => $statusLabel)
                                            <option value="{{ $statusKey }}" {{ old($field, $mandatoryCheckRecord->$field ?? 'pending') == $statusKey ? 'selected' : '' }}>
                                                {{ $statusLabel }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="form-group">
                                <label>Verification Notes</label>
                                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $mandatoryCheckRecord->notes ?? '') }}</textarea>
                            </div>
                            @can('candidate.update')
                            <button type="submit" class="btn btn-primary"><i class="fa fa-shield"></i> Save Mandatory Checks</button>
                            @endcan
                        </form>

                        <hr>
                        <h4>Evaluation History</h4>
                        @forelse($candidate->evaluations as $evaluation)
                        @php $evalMeta = app(\App\Services\RecruitmentScoringService::class)->getRecommendationMeta($evaluation->recommendation); @endphp
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">
                                    {{ number_format($evaluation->total_score, 1) }}/100
                                    <span class="label label-{{ $evalMeta['class'] ?? 'default' }}">{{ $evaluation->recommendation }}</span>
                                </h3>
                                <div class="box-tools pull-right text-muted">
                                    {{ $evaluation->created_at->format('d M Y h:i A') }}
                                    @if($evaluation->evaluator)
                                        — by {{ $evaluation->evaluator->first_name ?? 'HR' }}
                                    @endif
                                </div>
                            </div>
                            <div class="box-body">
                                <div class="row">
                                    @foreach($scoringCriteria as $field => $meta)
                                    <div class="col-md-4" style="margin-bottom: 8px;">
                                        <small><strong>{{ $meta['label'] }}:</strong> {{ $evaluation->$field }}/{{ $meta['max'] }}</small>
                                    </div>
                                    @endforeach
                                </div>
                                @if($evaluation->notes)
                                <p><strong>Notes:</strong> {{ $evaluation->notes }}</p>
                                @endif
                                @if($evaluation->interview)
                                <p><em>Linked interview: {{ $evaluation->interview->interview_round }} on {{ \Carbon\Carbon::parse($evaluation->interview->interview_date)->format('d M Y') }}</em></p>
                                @endif
                            </div>
                        </div>
                        @empty
                        <p class="text-muted">No evaluations recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Schedule Interview Modal -->
<div class="modal fade" id="scheduleInterviewModal" tabindex="-1" role="dialog" aria-labelledby="scheduleInterviewModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="scheduleInterviewModalLabel">Schedule New Interview</h4>
      </div>
      <form action="{{ route('admin.interviews.store') }}" method="POST">
          @csrf
          <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
          <input type="hidden" name="job_opening_id" value="{{ $candidate->job_opening_id }}">
          
          <div class="modal-body">
              <div class="form-group">
                  <label>Candidate</label>
                  <input type="text" class="form-control" value="{{ $candidate->first_name }} {{ $candidate->last_name }}" readonly>
              </div>
              <div class="form-group">
                  <label>Job Opening</label>
                  <input type="text" class="form-control" value="{{ $candidate->jobOpening->title ?? '' }}" readonly>
              </div>
              <div class="row">
                  <div class="col-md-6 form-group">
                      <label>Interview Date</label>
                      <input type="date" name="interview_date" class="form-control" required>
                  </div>
                  <div class="col-md-6 form-group">
                      <label>Interview Time</label>
                      <input type="time" name="interview_time" class="form-control" required>
                  </div>
              </div>
              <div class="row">
                  <div class="col-md-6 form-group">
                      <label>Interview Type</label>
                      <select name="interview_type" class="form-control" required>
                          <option value="In-person">In-person</option>
                          <option value="Video Call">Video Call</option>
                          <option value="Phone">Phone</option>
                      </select>
                  </div>
                  <div class="col-md-6 form-group">
                      <label>Round</label>
                      <select name="interview_round" class="form-control" required>
                          <option value="1st Round">1st Round</option>
                          <option value="2nd Round">2nd Round</option>
                          <option value="Technical">Technical</option>
                          <option value="HR Round">HR Round</option>
                          <option value="Final Round">Final Round</option>
                      </select>
                  </div>
              </div>
              <div class="form-group">
                  <label>Interviewer Name</label>
                  <input type="text" name="interviewer_name" class="form-control">
              </div>
              <div class="form-group">
                  <label>Meeting Link / Location</label>
                  <input type="text" name="location" class="form-control">
              </div>
              <div class="form-group">
                  <label>Status</label>
                  <select name="status" class="form-control" required>
                      <option value="Scheduled">Scheduled</option>
                      <option value="Completed">Completed</option>
                      <option value="Cancelled">Cancelled</option>
                  </select>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Schedule Interview</button>
          </div>
      </form>
    </div>
  </div>
</div>

@endsection

@section('javascript')
<script>
(function () {
    var recommendationBands = @json($recommendationBands);

    function updateLiveScore() {
        var total = 0;
        document.querySelectorAll('.score-input').forEach(function (input) {
            var value = parseInt(input.value, 10) || 0;
            var max = parseInt(input.getAttribute('data-max'), 10) || 0;
            if (value > max) {
                value = max;
                input.value = max;
            }
            if (value < 0) {
                value = 0;
                input.value = 0;
            }
            total += value;
        });

        document.getElementById('liveTotalScore').textContent = total;

        var recommendation = 'Reject';
        var badgeClass = 'danger';
        recommendationBands.forEach(function (band) {
            if (total >= band.min && total <= band.max) {
                recommendation = band.label;
                badgeClass = band.class;
            }
        });

        var badge = document.getElementById('liveRecommendation');
        badge.textContent = recommendation;
        badge.className = 'label label-' + badgeClass;
    }

    document.querySelectorAll('.score-input').forEach(function (input) {
        input.addEventListener('input', updateLiveScore);
    });

    updateLiveScore();
})();
</script>
@endsection
