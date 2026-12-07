@extends('layouts.app')
@section('title', 'Product & Artisan Link')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Product &amp; Artisan Link</h1>
        <div class="ecrm-header-actions">
            <button type="button" class="ecrm-btn-primary" data-toggle="modal" data-target="#linkArtisanModal">
                <i class="fas fa-link"></i> Link Artisan
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.product-artisan') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search product, SKU or artisan group">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="linked" {{ $status === 'linked' ? 'selected' : '' }}>Linked</option>
            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending Link</option>
            <option value="low_stock" {{ $status === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-cubes"></i></div>
            <div>
                <div class="ecrm-kpi-label">Catalogue Products</div>
                <div class="ecrm-kpi-value">{{ $kpi['catalogue_products'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-link"></i></div>
            <div>
                <div class="ecrm-kpi-label">Artisan Links Pending</div>
                <div class="ecrm-kpi-value">{{ $kpi['links_pending'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-box-open"></i></div>
            <div>
                <div class="ecrm-kpi-label">Low-stock SKUs</div>
                <div class="ecrm-kpi-value">{{ $kpi['low_stock'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Orders at Risk</div>
                <div class="ecrm-kpi-value">{{ $kpi['orders_at_risk'] }}</div>
            </div>
        </div>
    </div>

    {{-- Website Product Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Website Product Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Website SKU</th>
                        <th>Artisan Group</th>
                        <th>Available</th>
                        <th>Reserved</th>
                        <th>Lead Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products->take(20) as $p)
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <img src="{{ $p->image_url }}" alt="{{ $p->name }}" style="width:36px; height:36px; border-radius:6px; object-fit:cover; border:1px solid rgba(148,163,184,0.3);">
                                    <strong>{{ $p->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $p->sku }}</td>
                            <td>
                                @if(!empty($p->artisan_group))
                                    <span class="ecrm-pill pill-green">{{ $p->artisan_group }}</span>
                                @else
                                    <span class="ecrm-pill pill-red">Pending link</span>
                                @endif
                            </td>
                            <td>{{ rtrim(rtrim(number_format($p->available_qty, 2, '.', ''), '0'), '.') }} {{ $p->unit_short }}</td>
                            <td>{{ $p->reserved_qty }} {{ $p->unit_short }}</td>
                            <td>{{ !empty($p->lead_time_days) ? $p->lead_time_days . ' days' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Artisan Allocation</h3>
            </div>
            <div class="ecrm-list-row">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ecrm-kpi-icon ic-green"><i class="fas fa-users"></i></div>
                    <div>
                        <strong style="font-size:16px;">{{ $featured->artisan_group ?? 'Unassigned Group' }}</strong><br>
                        <span class="ecrm-pill pill-amber" style="margin-top:4px;">{{ $featured->readiness_status ?? 'Readiness confirmation pending' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Availability Before Quoting</h3>
            </div>
            @php
                $reqQty = $featured ? max((int)$featured->reserved_qty, 0) : 0;
                $availQty = $featured ? (int)$featured->available_qty : 0;
                $shortfall = max(0, $reqQty - $availQty);
                $uLbl = $featured ? $featured->unit_short : 'pcs';
            @endphp
            <div style="display:flex; align-items:center; justify-content:space-around; text-align:center; padding:10px 0;">
                <div>
                    <div class="ecrm-kpi-label">Requested</div>
                    <div class="ecrm-kpi-value" style="font-size:22px;">{{ $reqQty }} {{ $uLbl }}</div>
                </div>
                <div>
                    <div class="ecrm-kpi-label">Available</div>
                    <div class="ecrm-kpi-value" style="font-size:22px;">{{ $availQty }} {{ $uLbl }}</div>
                </div>
                <div>
                    <div class="ecrm-kpi-label">Shortfall</div>
                    <div class="ecrm-kpi-value" style="font-size:22px; color:#dc2626 !important;">{{ $shortfall }} {{ $uLbl }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Link Artisan Modal --}}
<div class="modal fade" id="linkArtisanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('ecommerce.product-artisan.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Link Product to Artisan Group</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Product *</label>
                    <select name="product_id" class="form-control select2" style="width:100%;" required>
                        @foreach($productsRaw as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->name }} ({{ $pr->sku }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Artisan Group *</label>
                            <input type="text" name="artisan_group" class="form-control" required placeholder="e.g. Group A">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Reserved Qty</label>
                            <input type="number" name="reserved_qty" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Lead Time (days)</label>
                            <input type="number" name="lead_time_days" class="form-control" value="7" min="1">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Readiness Status</label>
                    <select name="readiness_status" class="form-control">
                        <option value="Ready">Ready</option>
                        <option value="Readiness confirmation pending">Readiness confirmation pending</option>
                        <option value="In Production">In Production</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="ecrm-btn-primary">Save Link</button>
            </div>
        </form>
    </div>
</div>
@endsection
