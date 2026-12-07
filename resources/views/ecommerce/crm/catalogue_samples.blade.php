@extends('layouts.app')
@section('title', 'Catalogue & Samples')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Catalogue &amp; Samples</h1>
        <div class="ecrm-header-actions">
            <button type="button" class="ecrm-btn-warm" data-toggle="modal" data-target="#newSampleModal">
                <i class="fas fa-plus"></i> New Sample
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.catalogue-samples') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by reference, buyer, product or catalogue">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            @foreach(['Catalogue Shared', 'In Transit', 'Feedback Due', 'Converted'] as $st)
                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="channel" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Channel: All</option>
            @foreach(['App', 'WhatsApp', 'Exhibitions', 'Referrals'] as $ch)
                <option value="{{ $ch }}" {{ $channel === $ch ? 'selected' : '' }}>{{ $ch }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-book-open"></i></div>
            <div>
                <div class="ecrm-kpi-label">Catalogues Shared</div>
                <div class="ecrm-kpi-value">{{ $kpi['catalogues_shared'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-truck"></i></div>
            <div>
                <div class="ecrm-kpi-label">Samples in Transit</div>
                <div class="ecrm-kpi-value">{{ $kpi['in_transit'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-comment-dots"></i></div>
            <div>
                <div class="ecrm-kpi-label">Feedback Due</div>
                <div class="ecrm-kpi-value">{{ $kpi['feedback_due'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-olive">
            <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Samples Converted</div>
                <div class="ecrm-kpi-value">{{ $kpi['converted'] }}</div>
            </div>
        </div>
    </div>

    {{-- Tracker Table --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Catalogue &amp; Sample Tracker</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Buyer</th>
                        <th>Product / Catalogue</th>
                        <th>Shared or Sent</th>
                        <th>Tracking</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($samples as $s)
                        @php
                            $sCls = $s->status === 'Feedback Due' ? 'pill-amber' : ($s->status === 'Converted' ? 'pill-blue' : 'pill-green');
                        @endphp
                        <tr>
                            <td><strong>{{ $s->reference_code }}</strong></td>
                            <td>{{ $s->buyer_name }}</td>
                            <td>{{ $s->item_name }}</td>
                            <td>{{ !empty($s->sent_date) ? \Carbon\Carbon::parse($s->sent_date)->format('d M') : '-' }}</td>
                            <td>{{ $s->tracking_no ?: '—' }}</td>
                            <td><span class="ecrm-pill {{ $sCls }}">{{ $s->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No samples or catalogues recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Sample Feedback Due</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Buyer</th>
                        <th>Sent On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feedbackDueList as $fb)
                        <tr>
                            <td><strong>{{ $fb->reference_code }}</strong></td>
                            <td>{{ $fb->buyer_name }}</td>
                            <td>{{ !empty($fb->sent_date) ? \Carbon\Carbon::parse($fb->sent_date)->format('d M') : '-' }}</td>
                            <td>
                                <form method="POST" action="{{ route('ecommerce.catalogue-samples.feedback', $fb->id) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="status" value="Converted">
                                    <button type="submit" class="ecrm-btn-outline">Record Feedback</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No pending sample feedback.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Catalogues Shared by Channel</h3>
            </div>
            <div style="position:relative; height:220px;">
                <canvas id="samplesByChannelChart"></canvas>
            </div>
        </div>
    </div>
</section>

{{-- New Sample Modal --}}
<div class="modal fade" id="newSampleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('ecommerce.catalogue-samples.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">New Catalogue / Sample Entry</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Buyer Name *</label>
                    <input type="text" name="buyer_name" class="form-control" required placeholder="e.g. Gift Studio">
                </div>
                <div class="form-group">
                    <label>Product / Catalogue *</label>
                    <input type="text" name="item_name" class="form-control" required placeholder="e.g. Bamboo Basket / Pooja Essentials">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Channel</label>
                            <select name="channel" class="form-control">
                                <option value="App">App</option>
                                <option value="WhatsApp" selected>WhatsApp</option>
                                <option value="Exhibitions">Exhibitions</option>
                                <option value="Referrals">Referrals</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="Catalogue Shared">Catalogue Shared</option>
                                <option value="In Transit">In Transit</option>
                                <option value="Feedback Due">Feedback Due</option>
                                <option value="Converted">Converted</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Sent Date</label>
                            <input type="date" name="sent_date" class="form-control" value="{{ \Carbon\Carbon::today()->toDateString() }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tracking / AWB No.</label>
                            <input type="text" name="tracking_no" class="form-control" placeholder="e.g. AWB 80421">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="ecrm-btn-warm">Save Entry</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function() {
    var ctx = document.getElementById('samplesByChannelChart');
    if (ctx && typeof Chart !== 'undefined') {
        var isDark = document.documentElement.classList.contains('akalp-dark');
        var tickColor = isDark ? '#cbd5e1' : '#334155';
        var gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: {!! json_encode(array_keys($byChannel)) !!},
                datasets: [{
                    data: {!! json_encode(array_values($byChannel)) !!},
                    backgroundColor: ['#1a472a', '#b8532a', '#d99b26', '#7b9a43'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: tickColor }, grid: { display: false } },
                    y: { ticks: { color: tickColor, precision: 0 }, grid: { color: gridColor }, beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endsection
