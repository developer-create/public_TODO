@extends('layouts.app')
@section('title', 'Interviews')

@section('content')
<section class="content-header">
    <h1>Interviews
        <button class="btn btn-primary pull-right" data-toggle="modal" data-target="#scheduleInterviewModal"><i class="fa fa-plus"></i> Schedule Interview</button>
    </h1>
</section>

<section class="content">
    <div class="box">
        <div class="box-body table-responsive">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Candidate</th>
                        <th>Job Opening</th>
                        <th>Round</th>
                        <th>Type</th>
                        <th>Interviewer</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($interviews as $interview)
                    <tr>
                        <td>
                            <strong>{{ \Carbon\Carbon::parse($interview->interview_date)->format('d M Y') }}</strong><br>
                            {{ \Carbon\Carbon::parse($interview->interview_time)->format('h:i A') }}
                        </td>
                        <td>
                            <a href="{{ route('admin.candidates.show', $interview->candidate_id) }}">{{ $interview->candidate->first_name ?? '' }} {{ $interview->candidate->last_name ?? '' }}</a>
                        </td>
                        <td>{{ $interview->jobOpening->title ?? 'N/A' }}</td>
                        <td>{{ $interview->interview_round }}</td>
                        <td>{{ $interview->interview_type }}</td>
                        <td>{{ $interview->interviewer_name }}</td>
                        <td>
                            @if($interview->status == 'Scheduled')
                                <span class="label label-warning">Scheduled</span>
                            @elseif($interview->status == 'Completed')
                                <span class="label label-success">Completed</span>
                            @elseif($interview->status == 'Cancelled')
                                <span class="label label-danger">Cancelled</span>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.interviews.destroy', $interview->id) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this interview schedule?')"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center">No interviews scheduled.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $interviews->links() }}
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
          <div class="modal-body">
              <div class="form-group">
                  <label>Candidate</label>
                  <select name="candidate_id" class="form-control" required>
                      <option value="">Select Candidate</option>
                      @foreach($candidates as $cand)
                          <option value="{{ $cand->id }}">{{ $cand->first_name }} {{ $cand->last_name }} ({{ $cand->email }})</option>
                      @endforeach
                  </select>
              </div>
              <div class="form-group">
                  <label>Job Opening</label>
                  <select name="job_opening_id" class="form-control" required>
                      <option value="">Select Job Opening</option>
                      @foreach($jobOpenings as $job)
                          <option value="{{ $job->id }}">{{ $job->title }}</option>
                      @endforeach
                  </select>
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
