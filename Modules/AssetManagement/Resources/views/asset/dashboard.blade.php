@extends('layouts.app')
@section('title', __('assetmanagement::lang.assets'))
@section('content')
	@includeIf('assetmanagement::layouts.nav')
	<section class="content no-print">
		@php
			$total_assets_card = $is_admin ? (float)($total_available_assets ?? 0) : 0;
			$assets_category_card = $is_admin ? (!empty($assets_by_category) ? count($assets_by_category) : 0) : (!empty($asset_allocation_by_category) ? count($asset_allocation_by_category) : 0);
			$assets_allocated_card = $is_admin ? (float)($total_assets_allocated_for_all_users ?? 0) : (float)($total_assets_allocated ?? 0);
		@endphp
		<div class="row">
			<div class="col-md-4">
				<div class="asset-dashboard-card">
					<div class="asset-dashboard-card-title">Available Assets</div>
					<div class="asset-dashboard-card-value">{{ @num_format($total_assets_card) }}</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="asset-dashboard-card">
					<div class="asset-dashboard-card-title">Total Category</div>
					<div class="asset-dashboard-card-value">{{ @num_format($assets_category_card) }}</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="asset-dashboard-card">
					<div class="asset-dashboard-card-title">@lang('assetmanagement::lang.total_assets_allocated')</div>
					<div class="asset-dashboard-card-value">{{ @num_format($assets_allocated_card) }}</div>
				</div>
			</div>
		</div>
	</section>
@endsection
@section('css')
<style type="text/css">
	.asset-dashboard-card {
		background: #fff;
		border: 1px solid #000;
		border-radius: 8px;
		padding: 18px;
		min-height: 120px;
		display: flex;
		flex-direction: column;
		justify-content: center;
		margin-bottom: 15px;
	}
	.asset-dashboard-card-title {
		font-size: 15px;
		font-weight: 600;
		color: #222;
		margin-bottom: 10px;
	}
	.asset-dashboard-card-value {
		font-size: 30px;
		font-weight: 700;
		color: #000;
		line-height: 1.1;
	}
</style>
@endsection