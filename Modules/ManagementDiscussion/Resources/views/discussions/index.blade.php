@extends('layouts.app')
@section('title', 'Management Discussions')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>Management Discussions</h1>
            <p>What was discussed with management on projects and tasks</p>
        </div>
        <div class="md-filters">
            <a class="md-btn primary" href="{{ route('management_discussion.discussions.create') }}"><i class="fa fa-plus"></i> New Discussion</a>
        </div>
    </div>
    <div class="md-card">
        <table class="md-table">
            <thead>
                <tr>
                    <th>ID</th><th>Date</th><th>Project</th><th>Subject</th><th>Topic</th><th>Participants</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('management_discussion.discussions.show', $row->id) }}">{{ $row->ref_no }}</a></td>
                        <td>{{ optional($row->discussion_date)->format('d-m-Y') }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->subject }}</td>
                        <td>{{ $row->topic ?: '—' }}</td>
                        <td>{{ $row->participants->count() }}</td>
                        <td><span class="md-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                        <td>
                            <a class="md-btn" href="{{ route('management_discussion.discussions.show', $row->id) }}"><i class="fa fa-eye"></i> View</a>
                            <a class="md-btn" href="{{ route('management_discussion.discussions.edit', $row->id) }}">Edit</a>
                            @if($row->participants->contains('id', auth()->id()))
                                <button type="button" class="md-btn primary md-comment-btn" data-toggle="modal" data-target="#mdCommentModal" data-action="{{ route('management_discussion.discussions.notes', $row->id) }}" data-subject="{{ $row->subject }}">
                                    <i class="fa fa-comment"></i> Comment
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="md-empty">No discussions yet. Create one linked to a project.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:12px;">{{ $rows->links() }}</div>
    </div>
</div>

<div class="modal fade" id="mdCommentModal" tabindex="-1" role="dialog" aria-labelledby="mdCommentModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" id="mdCommentForm" action="">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="mdCommentModalLabel">Add Comment</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted" id="mdCommentSubject"></p>
                    <div class="form-group">
                        <label for="md_comment_note">Comment *</label>
                        <textarea name="note" id="md_comment_note" class="form-control" rows="4" required placeholder="Write your comment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Comment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('javascript')
<script>
$(document).on('click', '.md-comment-btn', function() {
    $('#mdCommentForm').attr('action', $(this).data('action'));
    $('#mdCommentSubject').text('Subject: ' + ($(this).data('subject') || ''));
    $('#md_comment_note').val('');
});
</script>
@endsection
