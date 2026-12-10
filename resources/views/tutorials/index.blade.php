@extends('layouts.app')
@section('title', __('Tutorials'))

@section('content')
<section class="content-header">
    <h1><i class="fas fa-play-circle text-primary"></i> @lang('Tutorials')
        <small>@lang('Training & Walkthrough Videos')</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <h3 class="box-title">@lang('All Tutorial Videos')</h3>
            @if(!empty($canCreate))
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addTutorialModal">
                    <i class="fa fa-plus"></i> @lang('Upload Tutorial Video')
                </button>
            @endif
        </div>
        <div class="box-body">
            @if($tutorials->isEmpty())
                <div class="text-center text-muted" style="padding: 40px 15px;">
                    <i class="fas fa-video fa-3x" style="opacity:0.4; margin-bottom:10px;"></i>
                    <p style="font-size:15px;">No tutorial videos uploaded yet.</p>
                </div>
            @else
                <div class="row">
                    @foreach($tutorials as $tut)
                        <div class="col-md-4 col-sm-6" style="margin-bottom:20px;">
                            <div class="box box-solid" style="border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; height:100%; display:flex; flex-direction:column;">
                                <div style="background:#0f172a; height:210px; display:flex; align-items:center; justify-content:center;">
                                    @if(!empty($tut->video_path))
                                        <video controls preload="metadata" style="width:100%; height:100%; object-fit:contain;">
                                            <source src="{{ asset($tut->video_path) }}">
                                            Your browser does not support video playback.
                                        </video>
                                    @elseif(!empty($tut->video_url))
                                        <a href="{{ $tut->video_url }}" target="_blank" class="btn btn-info">
                                            <i class="fas fa-external-link-alt"></i> Watch External Video
                                        </a>
                                    @endif
                                </div>
                                <div class="box-body" style="flex:1; display:flex; flex-direction:column; justify-content:space-between;">
                                    <div>
                                        <h4 style="margin-top:0; font-weight:700; font-size:16px;">{{ $tut->title }}</h4>
                                        @if(!empty($tut->description))
                                            <p class="text-muted" style="font-size:13px; margin-bottom:10px;">{{ $tut->description }}</p>
                                        @endif
                                    </div>
                                    <div style="border-top:1px solid #f1f5f9; padding-top:8px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <small class="text-muted">
                                            {{ optional($tut->creator)->first_name ? trim(optional($tut->creator)->first_name . ' ' . optional($tut->creator)->last_name) : 'Admin' }}
                                            &middot; {{ $tut->created_at ? $tut->created_at->format('d-m-Y') : '' }}
                                        </small>
                                        <div style="white-space:nowrap;">
                                            @if(!empty($canUpdate))
                                                <button type="button" class="btn btn-xs btn-primary edit-tutorial-btn"
                                                    data-id="{{ $tut->id }}"
                                                    data-title="{{ $tut->title }}"
                                                    data-description="{{ $tut->description }}"
                                                    data-video-url="{{ $tut->video_url }}">
                                                    <i class="fa fa-edit"></i> Edit
                                                </button>
                                            @endif
                                            @if(!empty($canDelete))
                                                <button type="button" class="btn btn-xs btn-danger delete-tutorial-btn" data-id="{{ $tut->id }}">
                                                    <i class="fa fa-trash"></i> Delete
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@if(!empty($canCreate))
<div class="modal fade" id="addTutorialModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('tutorials.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fas fa-video"></i> Upload Tutorial Video</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required placeholder="Enter tutorial title">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Short description (optional)"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Upload Video File (MP4, WebM, MOV, MKV — Max 100MB)</label>
                        <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/quicktime,video/x-matroska">
                    </div>
                    <div class="form-group">
                        <label>Or Video URL (optional)</label>
                        <input type="url" name="video_url" class="form-control" placeholder="https://...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Tutorial</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(!empty($canUpdate))
<div class="modal fade" id="editTutorialModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="editTutorialForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-edit"></i> Edit Tutorial</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="edit_tut_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_tut_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Replace Video File (optional, Max 100MB)</label>
                        <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/quicktime,video/x-matroska">
                    </div>
                    <div class="form-group">
                        <label>Or Video URL (optional)</label>
                        <input type="url" name="video_url" id="edit_tut_video_url" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Tutorial</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
    $(document).on('click', '.edit-tutorial-btn', function() {
        var id = $(this).data('id');
        $('#edit_tut_title').val($(this).data('title') || '');
        $('#edit_tut_description').val($(this).data('description') || '');
        $('#edit_tut_video_url').val($(this).data('video-url') || '');
        $('#editTutorialForm').attr('action', '{{ url("/tutorials") }}/' + id + '/update');
        $('#editTutorialModal').modal('show');
    });

    $(document).on('click', '.delete-tutorial-btn', function() {
        var id = $(this).data('id');
        if (!confirm('Are you sure you want to delete this tutorial?')) return;
        $.ajax({
            url: '{{ url("/tutorials") }}/' + id,
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                if (res && res.success) {
                    toastr.success(res.msg || 'Deleted');
                    location.reload();
                } else {
                    toastr.error(res.msg || 'Failed to delete');
                }
            },
            error: function() {
                toastr.error('Failed to delete tutorial');
            }
        });
    });
});
</script>
@endsection
