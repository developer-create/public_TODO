<?php

namespace Modules\AssetManagement\Entities;

use DB;
use App\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Asset extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * user added asset.
     */
    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    /**
     * get business location for asset
     */
    public function businessLocation()
    {
        return $this->belongsTo(\App\BusinessLocation::class, 'location_id');
    }

    public function media()
    {
        return $this->morphMany(\App\Media::class, 'model');
    }

    public static function forDropdown($business_id, $include_attributes = false, $check_qty = true)
    {
        $allocation = AssetTransaction::where('business_id', $business_id)
                        ->where('transaction_type', 'allocate')
                        ->select(DB::raw('SUM(COALESCE(quantity, 0)) as allocated'), 'asset_id')
                        ->groupBy('asset_id');

        $revocation = AssetTransaction::where('business_id', $business_id)
                        ->where('transaction_type', 'revoke')
                        ->select(DB::raw('SUM(COALESCE(quantity, 0)) as revoked'), 'asset_id')
                        ->groupBy('asset_id');

        $query = Asset::leftJoinSub($allocation, 'allocation', function ($join) {
            $join->on('assets.id', '=', 'allocation.asset_id');
        })
                    ->leftJoinSub($revocation, 'revocation', function ($join) {
                        $join->on('assets.id', '=', 'revocation.asset_id');
                    })
                    ->where('assets.business_id', $business_id)
                    ->where('is_allocatable', 1)
                    ->select(
                        'assets.name', 
                        'assets.asset_code',
                        DB::raw('MIN(assets.id) as id'), 
                        DB::raw('SUM(assets.quantity - COALESCE(allocated, 0) + COALESCE(revoked, 0)) as total_quantity')
                    )
                    ->groupBy('assets.name', 'assets.asset_code');

        if ($check_qty) {
            $query->havingRaw('total_quantity > 0');
        }

        $results = $query->get();

        $assets = [];
        foreach ($results as $asset) {
            $assets[$asset->id] = $asset->name . ' (' . $asset->asset_code . ') (' . (int) $asset->total_quantity . ')';
        }

        //Add quantity as attribute
        $quantity_attr = null;
        if ($include_attributes) {
            $quantity_attr = $results->mapWithKeys(function ($asset) {
                return [$asset->id => ['data-quantity' => $asset->total_quantity, 'disabled' => ($asset->total_quantity < 1) ? true : false]];
            })->all();
        }

        return ['assets' => $assets, 'asset_quantity' => $quantity_attr];
    }

    public function warranties()
    {
        return $this->hasMany(\Modules\AssetManagement\Entities\AssetWarranty::class);
    }

    public function maintenances()
    {
        return $this->hasMany(\Modules\AssetManagement\Entities\AssetMaintenance::class);
    }

    public function getIsInWarrantyAttribute()
    {
        $now = \Carbon::now();
        foreach ($this->warranties as $w) {
            $start_date = \Carbon::parse($w->start_date);
            $end_date = \Carbon::parse($w->end_date);

            if ($now->between($start_date, $end_date)) {
                return $w;
            }
        }

        return null;
    }

    public static function forConsumptionDropdown($business_id)
    {
        // Sub-query: total consumed per asset_code (across all rows with same code)
        $consumed_by_code = AssetTransaction::join('assets as a_con', 'asset_transactions.asset_id', '=', 'a_con.id')
            ->where('asset_transactions.business_id', $business_id)
            ->where('asset_transactions.transaction_type', 'consume')
            ->select(
                'a_con.asset_code',
                DB::raw('SUM(COALESCE(asset_transactions.quantity, 0)) as consumed')
            )
            ->groupBy('a_con.asset_code');

        $query = Asset::leftJoinSub($consumed_by_code, 'consumed', function ($join) {
                $join->on('assets.asset_code', '=', 'consumed.asset_code');
            })
            ->leftJoin('categories as cat', 'assets.category_id', '=', 'cat.id')
            ->where('assets.business_id', $business_id)
            ->select(
                'assets.asset_code',
                'assets.name',
                'cat.name as category_name',
                DB::raw('MIN(assets.id) as id'),
                // Total qty across all rows with same asset_code minus total consumed
                DB::raw('SUM(assets.quantity) - COALESCE(MIN(consumed.consumed), 0) as remaining_qty')
            )
            ->groupBy('assets.asset_code', 'assets.name', 'cat.name');

        if (Schema::hasColumn('assets', 'department')) {
            $query->addSelect(DB::raw('MIN(assets.department) as department'));
        }

        $rows = $query->havingRaw('remaining_qty > 0')
            ->orderBy('assets.name')
            ->get();

        $asset_ids = $rows->pluck('id')->toArray();
        $media_map = [];
        if (! empty($asset_ids)) {
            $media = Media::where('model_type', self::class)
                ->whereIn('model_id', $asset_ids)
                ->orderBy('id')
                ->get()
                ->groupBy('model_id');

            foreach ($media as $asset_id => $records) {
                $first = $records->first();
                if (! empty($first->file_name)) {
                    $media_map[$asset_id] = url('uploads/media/' . $first->file_name);
                }
            }
        }

        $assets = [];
        $attributes = [];
        foreach ($rows as $row) {
            $assets[$row->id] = $row->name . ' (' . $row->asset_code . ')';
            $attributes[$row->id] = [
                'data-asset-code' => $row->asset_code,
                'data-category' => ! empty($row->category_name) ? $row->category_name : '',
                'data-image-url' => ! empty($media_map[$row->id]) ? $media_map[$row->id] : '',
                'data-remaining-qty' => $row->remaining_qty,
                'data-department' => ! empty($row->department) ? $row->department : '',
            ];
        }

        return ['assets' => $assets, 'attributes' => $attributes];
    }

}
