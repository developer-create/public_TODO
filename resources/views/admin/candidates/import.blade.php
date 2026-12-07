@extends('layouts.app')
@section('title', 'Bulk Upload Candidates')

@section('content')
<section class="content-header">
    <h1>Bulk Upload Candidates
        <small>Drop multiple CVs or add multiple candidates at once</small>
        <a href="{{ route('admin.candidates.index') }}" class="btn btn-default pull-right"><i class="fa fa-arrow-left"></i> Back to Candidates</a>
    </h1>
</section>

<section class="content">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
    @endif

    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active">
                <a href="#tab_bulk_cv" data-toggle="tab"><i class="fa fa-cloud-upload-alt"></i> Bulk Upload CVs &amp; Quick Add</a>
            </li>
            <li>
                <a href="#tab_excel_import" data-toggle="tab"><i class="fa fa-file-excel"></i> Excel / CSV Import</a>
            </li>
        </ul>

        <div class="tab-content">
            {{-- TAB 1: User-friendly Bulk CV Upload + Editable Review Table --}}
            <div class="tab-pane active" id="tab_bulk_cv">
                <form id="bulk_candidates_form" action="{{ route('admin.candidates.bulk_store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row" style="margin-bottom: 10px;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="bulk_sheet_target">Target Google Drive Sheet (One Sheet Per Upload) <span class="text-danger">*</span></label>
                                <select name="sheet_target" id="bulk_sheet_target" class="form-control" required>
                                    <option value="">-- Select Target Sheet --</option>
                                    @foreach(($sheetTabs ?? []) as $t)
                                        @php $optVal = $t['config_id'] . '|' . $t['name']; @endphp
                                        <option value="{{ $optVal }}" {{ ($selectedSheetTarget ?? '') === $optVal ? 'selected' : '' }}>
                                            {{ $t['tracker_label'] }} — {{ $t['display_name'] ?? $t['name'] }} ({{ $t['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="bulk_sheet_department">Department (optional)</label>
                                <input type="text" name="sheet_department" id="bulk_sheet_department" class="form-control" placeholder="e.g. IT, Political, Management, Social Media">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="bulk_job_opening_id">Job Opening <span class="text-danger">*</span></label>
                                <select name="job_opening_id" id="bulk_job_opening_id" class="form-control" required>
                                    <option value="">Select Job Opening</option>
                                    @foreach(($jobOpenings ?? []) as $job)
                                        <option value="{{ $job->id }}">{{ $job->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="bulk_stage_id">Initial Stage</label>
                                <select name="current_stage_id" id="bulk_stage_id" class="form-control">
                                    <option value="">Default (Applied)</option>
                                    @foreach(($stages ?? []) as $stage)
                                        <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="bulk_location">Default Location (optional)</label>
                                <select name="current_location" id="bulk_location" class="form-control">
                                    <option value="">Select Location</option>
                                    @foreach(($business_locations ?? []) as $loc_id => $loc_name)
                                        <option value="{{ $loc_name }}">{{ $loc_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Drag & Drop Zone --}}
                    <div id="bulk_cv_dropzone" style="border: 2px dashed #245b80; border-radius: 14px; padding: 28px 20px; text-align: center; background: #f8fafc; cursor: pointer; transition: all 0.2s ease; margin-bottom: 16px;">
                        <input type="file" id="bulk_cv_input" accept=".pdf,.doc,.docx" multiple style="display:none;">
                        <div style="font-size: 34px; color: #245b80; margin-bottom: 8px;"><i class="fa fa-cloud-upload-alt"></i></div>
                        <div style="font-size: 16px; font-weight: 700; color: #0f172a;">Drop Multiple Resumes / CVs Here or Click to Browse</div>
                        <div style="font-size: 13px; color: #64748b; margin-top: 4px;">
                            Supports PDF, DOC, DOCX (max 5MB each) — Name, Email, Mobile, Experience &amp; Skills are auto-extracted into the table below
                        </div>
                        <div id="bulk_parse_progress" style="display:none; margin-top: 10px; font-weight: 600; color: #245b80;"></div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom: 10px;">
                        <h4 style="margin:0; font-weight:700;">
                            Candidates Ready to Upload (<span id="bulk_row_count">0</span>)
                        </h4>
                        <div style="display:flex; gap:8px;">
                            <button type="button" class="btn btn-default btn-sm" id="btn_add_blank_candidate_row">
                                <i class="fa fa-plus"></i> Add Row Manually
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" id="btn_clear_bulk_rows" style="display:none;">
                                <i class="fa fa-trash"></i> Clear All
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed" id="bulk_candidates_table">
                            <thead>
                                <tr>
                                    <th style="width:12%;">CV File</th>
                                    <th style="width:15%;">Job Opening *</th>
                                    <th style="width:11%;">First Name *</th>
                                    <th style="width:10%;">Last Name</th>
                                    <th style="width:15%;">Email</th>
                                    <th style="width:11%;">Mobile</th>
                                    <th style="width:9%;">Experience</th>
                                    <th style="width:13%;">Skills</th>
                                    <th style="width:4%;"></th>
                                </tr>
                            </thead>
                            <tbody id="bulk_candidates_tbody">
                                <tr id="bulk_empty_row">
                                    <td colspan="9" class="text-center text-muted" style="padding: 22px;">
                                        Drop CVs above or click <strong>Add Row Manually</strong> to begin.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-right" style="margin-top: 16px;">
                        <button type="submit" class="btn btn-success btn-lg" id="btn_save_bulk_candidates" disabled>
                            <i class="fa fa-check-circle"></i> Save All Candidates
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 2: Optional Excel / CSV Import --}}
            <div class="tab-pane" id="tab_excel_import">
                @if(empty($zip_loaded))
                    <div class="alert alert-danger">Please enable PHP Zip extension for Excel import.</div>
                @endif
                {!! Form::open(['url' => route('admin.candidates.import.store'), 'method' => 'post', 'enctype' => 'multipart/form-data']) !!}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="excel_sheet_target">Target Google Drive Sheet (One Sheet Per Upload) <span class="text-danger">*</span></label>
                                <select name="sheet_target" id="excel_sheet_target" class="form-control" required>
                                    <option value="">-- Select Target Sheet --</option>
                                    @foreach(($sheetTabs ?? []) as $t)
                                        @php $optVal = $t['config_id'] . '|' . $t['name']; @endphp
                                        <option value="{{ $optVal }}" {{ ($selectedSheetTarget ?? '') === $optVal ? 'selected' : '' }}>
                                            {{ $t['tracker_label'] }} — {{ $t['display_name'] ?? $t['name'] }} ({{ $t['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {!! Form::label('candidates_file', 'Select Excel / CSV file (.xlsx, .xls, .csv):') !!}
                                {!! Form::file('candidates_file', ['accept' => '.xlsx,.xls,.csv', 'required' => true, 'class' => 'form-control']) !!}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label>&nbsp;</label><br>
                            <button type="submit" class="btn btn-primary" @if(empty($zip_loaded)) disabled @endif><i class="fa fa-upload"></i> Import Excel</button>
                            <a href="{{ route('admin.candidates.import.template') }}" class="btn btn-success"><i class="fa fa-download"></i> Download Template</a>
                        </div>
                    </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function () {
    var rowIndex = 0;
    var rowFiles = {}; // idx -> File

    function ensurePdfJs() {
        return new Promise(function (resolve, reject) {
            if (window.pdfjsLib) return resolve(window.pdfjsLib);
            var s = document.createElement('script');
            s.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            s.onload = function () {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(window.pdfjsLib);
                } else reject();
            };
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function extractPdfText(file) {
        return ensurePdfJs().then(function (pdfjsLib) {
            return new Promise(function (resolve, reject) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    pdfjsLib.getDocument({ data: new Uint8Array(e.target.result) }).promise.then(function (pdf) {
                        var promises = [];
                        for (var p = 1; p <= Math.min(pdf.numPages, 8); p++) {
                            (function (pageNum) {
                                promises.push(pdf.getPage(pageNum).then(function (page) {
                                    return page.getTextContent().then(function (content) {
                                        var lines = [], cur = [], lastY = null;
                                        (content.items || []).forEach(function (item) {
                                            var str = (item.str || '').trim();
                                            if (!str) return;
                                            var y = item.transform ? Math.round(item.transform[5]) : null;
                                            if (lastY !== null && y !== null && Math.abs(y - lastY) > 4) {
                                                if (cur.length) lines.push(cur.join(' '));
                                                cur = [str];
                                            } else {
                                                cur.push(str);
                                            }
                                            lastY = y;
                                        });
                                        if (cur.length) lines.push(cur.join(' '));
                                        return lines.join('\n');
                                    });
                                }));
                            })(p);
                        }
                        Promise.all(promises).then(function (arr) { resolve(arr.join('\n')); }).catch(reject);
                    }).catch(reject);
                };
                reader.onerror = reject;
                reader.readAsArrayBuffer(file);
            });
        });
    }

    function updateBulkCounts() {
        var count = $('#bulk_candidates_tbody tr.bulk-cand-row').length;
        $('#bulk_row_count').text(count);
        $('#bulk_empty_row').toggle(count === 0);
        $('#btn_clear_bulk_rows').toggle(count > 0);
        $('#btn_save_bulk_candidates').prop('disabled', count === 0);
    }

    function esc(val) {
        return $('<div>').text(val || '').html();
    }

    function buildJobOpeningOptionsHtml(selectedId) {
        var html = '<option value="">Select Job Opening</option>';
        $('#bulk_job_opening_id option').each(function () {
            var v = $(this).val();
            if (!v) return;
            var sel = (selectedId && String(v) === String(selectedId)) ? ' selected' : '';
            html += '<option value="' + esc(v) + '"' + sel + '>' + esc($(this).text()) + '</option>';
        });
        return html;
    }

    function appendCandidateRow(data, fileObj) {
        var idx = rowIndex++;
        if (fileObj) {
            rowFiles[idx] = fileObj;
        }
        var defaultJobId = $('#bulk_job_opening_id').val() || '';
        var fileLabel = fileObj ? '<span class="label bg-light-blue" title="' + esc(fileObj.name) + '"><i class="fa fa-file-pdf-o"></i> ' + esc(fileObj.name.slice(0, 18)) + '</span>' : '<span class="text-muted">Manual</span>';

        var tr = '<tr class="bulk-cand-row" data-idx="' + idx + '">' +
            '<td>' + fileLabel +
                '<input type="hidden" name="candidates[' + idx + '][current_company]" value="' + esc(data.current_company) + '">' +
                '<input type="hidden" name="candidates[' + idx + '][linkedin_url]" value="' + esc(data.linkedin_url) + '">' +
                '<input type="hidden" name="candidates[' + idx + '][portfolio_url]" value="' + esc(data.portfolio_url) + '">' +
                '<input type="hidden" name="candidates[' + idx + '][cover_letter]" value="' + esc(data.cover_letter) + '">' +
            '</td>' +
            '<td><select name="candidates[' + idx + '][job_opening_id]" class="form-control input-sm bulk-row-job-select" data-manual="0" required>' + buildJobOpeningOptionsHtml(defaultJobId) + '</select></td>' +
            '<td><input type="text" name="candidates[' + idx + '][first_name]" class="form-control input-sm" value="' + esc(data.first_name) + '" placeholder="First Name" required></td>' +
            '<td><input type="text" name="candidates[' + idx + '][last_name]" class="form-control input-sm" value="' + esc(data.last_name) + '" placeholder="Last Name"></td>' +
            '<td><input type="email" name="candidates[' + idx + '][email]" class="form-control input-sm" value="' + esc(data.email) + '" placeholder="email@example.com"></td>' +
            '<td><input type="text" name="candidates[' + idx + '][mobile]" class="form-control input-sm" value="' + esc(data.mobile) + '" placeholder="Mobile"></td>' +
            '<td><input type="text" name="candidates[' + idx + '][total_experience]" class="form-control input-sm" value="' + esc(data.total_experience) + '" placeholder="e.g. 2 Yrs"></td>' +
            '<td><input type="text" name="candidates[' + idx + '][skills]" class="form-control input-sm" value="' + esc(data.skills) + '" placeholder="Skills"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-xs btn-danger btn-remove-bulk-row"><i class="fa fa-times"></i></button></td>' +
            '</tr>';

        $('#bulk_candidates_tbody').append(tr);
        updateBulkCounts();
    }

    $('#bulk_job_opening_id').on('change', function () {
        var val = $(this).val();
        $('#bulk_candidates_tbody .bulk-row-job-select').each(function () {
            if ($(this).attr('data-manual') !== '1' || !$(this).val()) {
                $(this).val(val);
            }
        });
    });

    $(document).on('change', '.bulk-row-job-select', function () {
        $(this).attr('data-manual', '1');
    });

    function parseAndAddFile(file) {
        var isPdf = /\.pdf$/i.test(file.name) || file.type === 'application/pdf';
        var textPromise = isPdf
            ? extractPdfText(file).catch(function () { return ''; })
            : Promise.resolve('');

        return textPromise.then(function (txt) {
            var fd = new FormData();
            fd.append('resume', file);
            if (txt) fd.append('extracted_text', txt);
            fd.append('_token', '{{ csrf_token() }}');

            return $.ajax({
                url: "{{ route('admin.candidates.parse_resume') }}",
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false
            }).then(function (res) {
                appendCandidateRow((res && res.data) ? res.data : {}, file);
            }, function () {
                appendCandidateRow({}, file);
            });
        });
    }

    function handleFiles(fileList) {
        var files = Array.from(fileList || []).filter(function (f) {
            return /\.(pdf|doc|docx)$/i.test(f.name);
        });
        if (!files.length) return;

        var $prog = $('#bulk_parse_progress');
        $prog.show().html('<i class="fa fa-spinner fa-spin"></i> Extracting details from ' + files.length + ' CV(s)...');

        var chain = Promise.resolve();
        files.forEach(function (f, i) {
            chain = chain.then(function () {
                $prog.html('<i class="fa fa-spinner fa-spin"></i> Extracting CV ' + (i + 1) + ' of ' + files.length + ': ' + esc(f.name));
                return parseAndAddFile(f);
            });
        });

        chain.then(function () {
            $prog.html('<i class="fa fa-check-circle text-success"></i> Extracted ' + files.length + ' CV(s). Review below and click Save All Candidates.');
            setTimeout(function () { $prog.fadeOut(); }, 4000);
        });
    }

    function requireJobOpeningSelected() {
        var jobVal = $('#bulk_job_opening_id').val();
        if (!jobVal) {
            if (typeof toastr !== 'undefined') {
                toastr.warning('Please select a Job Opening first before uploading CVs.');
            } else {
                alert('Please select a Job Opening first before uploading CVs.');
            }
            $('#bulk_job_opening_id').focus();
            return false;
        }
        return true;
    }

    var $dz = $('#bulk_cv_dropzone');
    $dz.on('click', function (e) {
        if (e.target.id !== 'bulk_cv_input') {
            if (!requireJobOpeningSelected()) return;
            $('#bulk_cv_input').click();
        }
    });
    $dz.on('dragover dragenter', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({ background: '#eff6ff', borderColor: '#f5365c' });
    });
    $dz.on('dragleave drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({ background: '#f8fafc', borderColor: '#245b80' });
    });
    $dz.on('drop', function (e) {
        if (!requireJobOpeningSelected()) return;
        var dt = e.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length) {
            handleFiles(dt.files);
        }
    });
    $('#bulk_cv_input').on('change', function () {
        if (!requireJobOpeningSelected()) {
            $(this).val('');
            return;
        }
        if (this.files && this.files.length) {
            handleFiles(this.files);
            $(this).val('');
        }
    });

    $('#btn_add_blank_candidate_row').on('click', function () {
        if (!requireJobOpeningSelected()) return;
        appendCandidateRow({}, null);
    });

    $(document).on('click', '.btn-remove-bulk-row', function () {
        var $tr = $(this).closest('tr');
        var idx = $tr.data('idx');
        delete rowFiles[idx];
        $tr.remove();
        updateBulkCounts();
    });

    $('#btn_clear_bulk_rows').on('click', function () {
        $('#bulk_candidates_tbody tr.bulk-cand-row').remove();
        rowFiles = {};
        updateBulkCounts();
    });

    // Submit via FormData so each row's CV file is attached cleanly
    $('#bulk_candidates_form').on('submit', function (e) {
        e.preventDefault();
        var missingJob = false;
        $('#bulk_candidates_tbody .bulk-row-job-select').each(function () {
            if (!$(this).val()) {
                missingJob = true;
            }
        });
        if (missingJob) {
            toastr.error('Please select a Job Opening for every candidate row.');
            return;
        }
        var $btn = $('#btn_save_bulk_candidates');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving Candidates...');

        var fd = new FormData(this);
        Object.keys(rowFiles).forEach(function (idx) {
            if (rowFiles[idx]) {
                fd.append('resumes[' + idx + ']', rowFiles[idx]);
            }
        });

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function () {
                window.location.href = "{{ route('admin.candidates.index') }}";
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to upload candidates.';
                toastr.error(msg);
                $btn.prop('disabled', false).html('<i class="fa fa-check-circle"></i> Save All Candidates');
            }
        });
    });
});
</script>
@endsection
