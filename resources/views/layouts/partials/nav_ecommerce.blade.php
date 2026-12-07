@php
    $ecom_enabled_modules = !empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
    $ecom_common_settings = !empty(session('business.common_settings')) ? session('business.common_settings') : [];
    $ecom_pos_settings = !empty(session('business.pos_settings')) ? json_decode(session('business.pos_settings'), true) : [];
    $ecom_is_admin = auth()->user()->hasRole('Admin#' . session('business.id'));
    $seg1 = request()->segment(1);
    $seg2 = request()->segment(2);

    $ecom_mfg_enabled = false;
    if (class_exists(\Modules\Manufacturing\Http\Controllers\RecipeController::class)) {
        try {
            $ecom_mod_util = new \App\Utils\ModuleUtil();
            $ecom_mfg_enabled = (bool) $ecom_mod_util->hasThePermissionInSubscription(session('user.business_id'), 'manufacturing_module', 'superadmin_package');
        } catch (\Throwable $e) {
            $ecom_mfg_enabled = false;
        }
    }
@endphp

<section class="no-print ecom-subnav-wrap">
    <style>
        .ecom-subnav-wrap {
            position: relative;
            z-index: 1050;
        }
        .ecom-subnav-wrap .navbar-default {
            position: relative;
            z-index: 1050;
            border-radius: 10px;
            margin-bottom: 12px !important;
            overflow: visible !important;
        }
        .ecom-subnav-wrap .navbar-collapse {
            overflow: visible !important;
        }
        .ecom-subnav-wrap .navbar-nav > li > a {
            padding-left: 11px;
            padding-right: 11px;
            font-size: 13px;
            font-weight: 500;
            border-radius: 6px;
        }
        .ecom-subnav-wrap .dropdown-menu {
            max-height: 70vh;
            overflow-y: auto;
            border-radius: 8px;
            padding: 6px 0;
            min-width: 215px;
            z-index: 1060 !important;
        }
        .ecom-subnav-wrap .dropdown-menu > li > a {
            padding: 8px 14px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ecom-subnav-wrap .dropdown-menu > li > a i {
            width: 15px;
            text-align: center;
            opacity: 0.85;
        }
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .open > a,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .open > a:hover,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .open > a:focus,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > li > a:hover,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > li > a:focus {
            background: rgba(245, 54, 92, 0.24) !important;
            color: #ffffff !important;
        }
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .active > a,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .active > a:hover,
        html.akalp-dark .ecom-subnav-wrap .navbar-default .navbar-nav > .active > a:focus {
            background: rgba(245, 54, 92, 0.3) !important;
            color: #ffffff !important;
        }
        html.akalp-dark .ecom-subnav-wrap .dropdown-menu {
            background: #171324 !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            box-shadow: 0 14px 34px rgba(0, 0, 0, 0.65) !important;
        }
        html.akalp-dark .ecom-subnav-wrap .dropdown-menu > li > a {
            color: #e2e8f0 !important;
        }
        html.akalp-dark .ecom-subnav-wrap .dropdown-menu > li > a:hover,
        html.akalp-dark .ecom-subnav-wrap .dropdown-menu > li.active > a {
            background: rgba(245, 54, 92, 0.24) !important;
            color: #ffffff !important;
        }
        html.akalp-dark .ecom-subnav-wrap .dropdown-menu .divider {
            background-color: rgba(255, 255, 255, 0.12) !important;
        }
    </style>
    <nav class="navbar navbar-default bg-white m-4">
        <div class="container-fluid">
            <div class="navbar-header">
                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#ecommerce-navbar-collapse" aria-expanded="false">
                    <span class="sr-only">Toggle navigation</span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>
                <a class="navbar-brand" href="{{ route('ecommerce.dashboard') }}">
                    <i class="fa fas fa-shopping-cart"></i> Ecommerce
                </a>
            </div>

            <div class="collapse navbar-collapse" id="ecommerce-navbar-collapse">
                <ul class="nav navbar-nav">
                    {{-- Ecommerce Dashboard --}}
                    @if($ecom_is_admin || auth()->user()->can('ecommerce.dashboard'))
                    <li class="{{ $seg1 == 'ecommerce' && $seg2 == 'dashboard' ? 'active' : '' }}">
                        <a href="{{ route('ecommerce.dashboard') }}">
                            <i class="fa fas fa-chart-line text-primary"></i> <strong>Dashboard</strong>
                        </a>
                    </li>
                    @endif

                    {{-- Sales CRM Dashboards --}}
                    @if($ecom_is_admin || auth()->user()->hasAnyPermission(['ecommerce.leads', 'ecommerce.buyers', 'ecommerce.followups', 'ecommerce.product_artisan', 'ecommerce.catalogue_samples', 'ecommerce.quotations', 'ecommerce.sales_orders', 'ecommerce.dispatch', 'ecommerce.payments', 'ecommerce.returns']))
                    <li class="dropdown {{ $seg1 == 'ecommerce' && $seg2 != 'dashboard' ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            Sales CRM <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.leads'))
                                <li class="{{ $seg2 == 'leads' ? 'active' : '' }}"><a href="{{ route('ecommerce.leads') }}"><i class="fas fa-envelope-open-text"></i> Lead &amp; Enquiry Inbox</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.buyers'))
                                <li class="{{ $seg2 == 'buyers' ? 'active' : '' }}"><a href="{{ route('ecommerce.buyers') }}"><i class="fas fa-users"></i> Customer &amp; Buyer Master</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.followups'))
                                <li class="{{ $seg2 == 'followups' ? 'active' : '' }}"><a href="{{ route('ecommerce.followups') }}"><i class="fas fa-check-square"></i> Follow-up &amp; Tasks</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.product_artisan'))
                                <li class="{{ $seg2 == 'product-artisan' ? 'active' : '' }}"><a href="{{ route('ecommerce.product-artisan') }}"><i class="fas fa-tag"></i> Product &amp; Artisan Link</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.catalogue_samples'))
                                <li class="{{ $seg2 == 'catalogue-samples' ? 'active' : '' }}"><a href="{{ route('ecommerce.catalogue-samples') }}"><i class="fas fa-book-open"></i> Catalogue &amp; Samples</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.quotations'))
                                <li class="{{ $seg2 == 'quotations' ? 'active' : '' }}"><a href="{{ route('ecommerce.quotations') }}"><i class="fas fa-file-invoice"></i> Quotation &amp; Approval</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.sales_orders'))
                                <li class="{{ $seg2 == 'sales-orders' ? 'active' : '' }}"><a href="{{ route('ecommerce.sales-orders') }}"><i class="fas fa-box"></i> Sales Order Tracking</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.dispatch'))
                                <li class="{{ $seg2 == 'dispatch' ? 'active' : '' }}"><a href="{{ route('ecommerce.dispatch') }}"><i class="fas fa-truck"></i> Dispatch &amp; Delivery</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.payments'))
                                <li class="{{ $seg2 == 'payments' ? 'active' : '' }}"><a href="{{ route('ecommerce.payments') }}"><i class="fas fa-coins"></i> Payments &amp; Collections</a></li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->can('ecommerce.returns'))
                                <li class="{{ $seg2 == 'returns' ? 'active' : '' }}"><a href="{{ route('ecommerce.returns') }}"><i class="fas fa-sync-alt"></i> Returns &amp; Repeat Sales</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Contacts --}}
                    @if(auth()->user()->can('supplier.view') || auth()->user()->can('customer.view') || auth()->user()->can('supplier.view_own') || auth()->user()->can('customer.view_own'))
                    <li class="dropdown {{ in_array($seg1, ['contacts', 'customer-group']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('contact.contacts') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if(auth()->user()->can('supplier.view') || auth()->user()->can('supplier.view_own'))
                                <li class="{{ request()->input('type') == 'supplier' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'supplier']) }}"><i class="fas fa-star"></i> @lang('report.supplier')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('customer.view') || auth()->user()->can('customer.view_own'))
                                <li class="{{ request()->input('type') == 'customer' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'customer']) }}"><i class="fas fa-star"></i> @lang('report.customer')</a>
                                </li>
                                <li class="{{ $seg1 == 'customer-group' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\CustomerGroupController::class, 'index']) }}"><i class="fas fa-users"></i> @lang('lang_v1.customer_groups')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('supplier.create') || auth()->user()->can('customer.create'))
                                <li class="{{ $seg1 == 'contacts' && $seg2 == 'import' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ContactController::class, 'getImportContacts']) }}"><i class="fas fa-download"></i> @lang('lang_v1.import_contacts')</a>
                                </li>
                            @endif
                            @if(!empty(env('GOOGLE_MAP_API_KEY')))
                                <li class="{{ $seg1 == 'contacts' && $seg2 == 'map' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ContactController::class, 'contactMap']) }}"><i class="fas fa-map-marker-alt"></i> @lang('lang_v1.map')</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Products --}}
                    @if(auth()->user()->can('product.view') || auth()->user()->can('product.create') || auth()->user()->can('brand.view') || auth()->user()->can('unit.view') || auth()->user()->can('category.view') || auth()->user()->can('brand.create') || auth()->user()->can('unit.create') || auth()->user()->can('category.create'))
                    <li class="dropdown {{ in_array($seg1, ['products', 'product-costings', 'update-product-price', 'labels', 'variation-templates', 'import-products', 'import-opening-stock', 'selling-price-group', 'units', 'brands', 'warranties']) || ($seg1 == 'taxonomies' && request()->get('type') == 'product') ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('sale.products') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if(auth()->user()->can('product.view'))
                                <li class="{{ $seg1 == 'products' && empty($seg2) ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ProductController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('lang_v1.list_products')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('product.create'))
                                <li class="{{ $seg1 == 'product-costings' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ProductCostingController::class, 'index']) }}"><i class="fas fa-calculator"></i> Product Costing</a>
                                </li>
                                <li class="{{ $seg1 == 'products' && $seg2 == 'create' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ProductController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('product.add_product')</a>
                                </li>
                                <li class="{{ $seg1 == 'update-product-price' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellingPriceGroupController::class, 'updateProductPrice']) }}"><i class="fas fa-tag"></i> @lang('lang_v1.update_product_price')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('product.view'))
                                <li class="{{ $seg1 == 'labels' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\LabelsController::class, 'show']) }}"><i class="fas fa-barcode"></i> @lang('barcode.print_labels')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('product.create'))
                                <li class="{{ $seg1 == 'variation-templates' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\VariationTemplateController::class, 'index']) }}"><i class="fas fa-layer-group"></i> @lang('product.variations')</a>
                                </li>
                                <li class="{{ $seg1 == 'import-products' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ImportProductsController::class, 'index']) }}"><i class="fas fa-download"></i> @lang('product.import_products')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('product.opening_stock'))
                                <li class="{{ $seg1 == 'import-opening-stock' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ImportOpeningStockController::class, 'index']) }}"><i class="fas fa-download"></i> @lang('lang_v1.import_opening_stock')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('product.create'))
                                <li class="{{ $seg1 == 'selling-price-group' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellingPriceGroupController::class, 'index']) }}"><i class="fas fa-tags"></i> @lang('lang_v1.selling_price_group')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('unit.view') || auth()->user()->can('unit.create'))
                                <li class="{{ $seg1 == 'units' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\UnitController::class, 'index']) }}"><i class="fas fa-balance-scale"></i> @lang('unit.units')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('category.view') || auth()->user()->can('category.create'))
                                <li class="{{ $seg1 == 'taxonomies' && request()->get('type') == 'product' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\TaxonomyController::class, 'index']) . '?type=product' }}"><i class="fas fa-tags"></i> @lang('category.categories')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('brand.view') || auth()->user()->can('brand.create'))
                                <li class="{{ $seg1 == 'brands' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\BrandController::class, 'index']) }}"><i class="fas fa-gem"></i> @lang('brand.brands')</a>
                                </li>
                            @endif
                            <li class="{{ $seg1 == 'warranties' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\WarrantyController::class, 'index']) }}"><i class="fas fa-shield-alt"></i> @lang('lang_v1.warranties')</a>
                            </li>
                        </ul>
                    </li>
                    @endif

                    {{-- Manufacturing --}}
                    @if($ecom_mfg_enabled && (auth()->user()->can('manufacturing.access_recipe') || auth()->user()->can('manufacturing.access_production')))
                    <li class="{{ $seg1 == 'manufacturing' ? 'active' : '' }}">
                        <a href="{{ action([\Modules\Manufacturing\Http\Controllers\RecipeController::class, 'index']) }}">
                            @lang('manufacturing::lang.manufacturing')
                        </a>
                    </li>
                    @endif

                    {{-- Purchases --}}
                    @if(in_array('purchases', $ecom_enabled_modules) && (auth()->user()->can('purchase.view') || auth()->user()->can('purchase.create') || auth()->user()->can('purchase.update')))
                    <li class="dropdown {{ in_array($seg1, ['purchases', 'purchase-requisition', 'purchase-order', 'purchase-return']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('purchase.purchases') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if(!empty($ecom_common_settings['enable_purchase_requisition']) && (auth()->user()->can('purchase_requisition.view_all') || auth()->user()->can('purchase_requisition.view_own')))
                                <li class="{{ $seg1 == 'purchase-requisition' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\PurchaseRequisitionController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('lang_v1.purchase_requisition')</a>
                                </li>
                            @endif
                            @if(!empty($ecom_common_settings['enable_purchase_order']) && (auth()->user()->can('purchase_order.view_all') || auth()->user()->can('purchase_order.view_own')))
                                <li class="{{ $seg1 == 'purchase-order' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\PurchaseOrderController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('lang_v1.purchase_order')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('purchase.view') || auth()->user()->can('view_own_purchase'))
                                <li class="{{ $seg1 == 'purchases' && empty($seg2) ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\PurchaseController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('purchase.list_purchase')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('purchase.create'))
                                <li class="{{ $seg1 == 'purchases' && $seg2 == 'create' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\PurchaseController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('purchase.add_purchase')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('purchase.update'))
                                <li class="{{ $seg1 == 'purchase-return' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\PurchaseReturnController::class, 'index']) }}"><i class="fas fa-undo"></i> @lang('lang_v1.list_purchase_return')</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Sell --}}
                    @if($ecom_is_admin || auth()->user()->hasAnyPermission(['sell.view', 'sell.create', 'direct_sell.access', 'view_own_sell_only', 'view_commission_agent_sell', 'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping', 'access_sell_return', 'direct_sell.view', 'direct_sell.update', 'access_own_sell_return']))
                    <li class="dropdown {{ in_array($seg1, ['sells', 'pos', 'sales-order', 'sell-return', 'shipments', 'discount', 'subscriptions', 'import-sales']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('sale.sale') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if(!empty($ecom_pos_settings['enable_sales_order']) && ($ecom_is_admin || auth()->user()->hasAnyPermission(['so.view_own', 'so.view_all', 'so.create'])))
                                <li class="{{ $seg1 == 'sales-order' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SalesOrderController::class, 'index']) }}"><i class="fas fa-plus-circle"></i> @lang('lang_v1.sales_order')</a>
                                </li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->hasAnyPermission(['sell.view', 'sell.create', 'direct_sell.access', 'direct_sell.view', 'view_own_sell_only', 'view_commission_agent_sell', 'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping']))
                                <li class="{{ $seg1 == 'sells' && empty($seg2) ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('lang_v1.all_sales')</a>
                                </li>
                            @endif
                            @if(in_array('add_sale', $ecom_enabled_modules) && auth()->user()->can('direct_sell.access'))
                                <li class="{{ $seg1 == 'sells' && $seg2 == 'create' && empty(request()->get('status')) ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('sale.add_sale')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('sell.create') && in_array('pos_sale', $ecom_enabled_modules))
                                @if(auth()->user()->can('sell.view'))
                                    <li class="{{ $seg1 == 'pos' && empty($seg2) ? 'active' : '' }}">
                                        <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('sale.list_pos')</a>
                                    </li>
                                @endif
                                <li class="{{ $seg1 == 'pos' && $seg2 == 'create' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'create']) }}"><i class="fas fa-cash-register"></i> @lang('sale.pos_sale')</a>
                                </li>
                            @endif
                            @if(in_array('add_sale', $ecom_enabled_modules) && auth()->user()->can('direct_sell.access'))
                                <li><a href="{{ action([\App\Http\Controllers\SellController::class, 'create'], ['status' => 'draft']) }}"><i class="fas fa-plus-circle"></i> @lang('lang_v1.add_draft')</a></li>
                            @endif
                            @if(in_array('add_sale', $ecom_enabled_modules) && ($ecom_is_admin || auth()->user()->hasAnyPermission(['draft.view_all', 'draft.view_own'])))
                                <li class="{{ $seg1 == 'sells' && $seg2 == 'drafts' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'getDrafts']) }}"><i class="fas fa-pen-square"></i> @lang('lang_v1.list_drafts')</a>
                                </li>
                            @endif
                            @if(in_array('add_sale', $ecom_enabled_modules) && auth()->user()->can('direct_sell.access'))
                                <li><a href="{{ action([\App\Http\Controllers\SellController::class, 'create'], ['status' => 'quotation']) }}"><i class="fas fa-plus-circle"></i> @lang('lang_v1.add_quotation')</a></li>
                            @endif
                            @if(in_array('add_sale', $ecom_enabled_modules) && ($ecom_is_admin || auth()->user()->hasAnyPermission(['quotation.view_all', 'quotation.view_own'])))
                                <li class="{{ $seg1 == 'sells' && $seg2 == 'quotations' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'getQuotations']) }}"><i class="fas fa-pen-square"></i> @lang('lang_v1.list_quotations')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('access_sell_return') || auth()->user()->can('access_own_sell_return'))
                                <li class="{{ $seg1 == 'sell-return' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellReturnController::class, 'index']) }}"><i class="fas fa-undo"></i> @lang('lang_v1.list_sell_return')</a>
                                </li>
                            @endif
                            @if($ecom_is_admin || auth()->user()->hasAnyPermission(['access_shipping', 'access_own_shipping', 'access_commission_agent_shipping']))
                                <li class="{{ $seg1 == 'shipments' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'shipments']) }}"><i class="fas fa-truck"></i> @lang('lang_v1.shipments')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('discount.access'))
                                <li class="{{ $seg1 == 'discount' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\DiscountController::class, 'index']) }}"><i class="fas fa-percent"></i> @lang('lang_v1.discounts')</a>
                                </li>
                            @endif
                            @if(in_array('subscription', $ecom_enabled_modules) && auth()->user()->can('direct_sell.access'))
                                <li class="{{ $seg1 == 'subscriptions' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'listSubscriptions']) }}"><i class="fas fa-recycle"></i> @lang('lang_v1.subscriptions')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('sell.create'))
                                <li class="{{ $seg1 == 'import-sales' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ImportSalesController::class, 'index']) }}"><i class="fas fa-file-import"></i> @lang('lang_v1.import_sales')</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Stock (Transfers & Adjustments) --}}
                    @if((in_array('stock_transfers', $ecom_enabled_modules) || in_array('stock_adjustment', $ecom_enabled_modules)) && (auth()->user()->can('purchase.view') || auth()->user()->can('purchase.create')))
                    <li class="dropdown {{ in_array($seg1, ['stock-transfers', 'stock-adjustments']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            Stock <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            @if(in_array('stock_transfers', $ecom_enabled_modules))
                                @if(auth()->user()->can('purchase.view'))
                                    <li class="{{ $seg1 == 'stock-transfers' && empty($seg2) ? 'active' : '' }}">
                                        <a href="{{ action([\App\Http\Controllers\StockTransferController::class, 'index']) }}"><i class="fas fa-truck"></i> @lang('lang_v1.list_stock_transfers')</a>
                                    </li>
                                @endif
                                @if(auth()->user()->can('purchase.create'))
                                    <li class="{{ $seg1 == 'stock-transfers' && $seg2 == 'create' ? 'active' : '' }}">
                                        <a href="{{ action([\App\Http\Controllers\StockTransferController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('lang_v1.add_stock_transfer')</a>
                                    </li>
                                @endif
                            @endif
                            @if(in_array('stock_adjustment', $ecom_enabled_modules))
                                <li role="separator" class="divider"></li>
                                @if(auth()->user()->can('purchase.view'))
                                    <li class="{{ $seg1 == 'stock-adjustments' && empty($seg2) ? 'active' : '' }}">
                                        <a href="{{ action([\App\Http\Controllers\StockAdjustmentController::class, 'index']) }}"><i class="fas fa-database"></i> @lang('stock_adjustment.list')</a>
                                    </li>
                                @endif
                                @if(auth()->user()->can('purchase.create'))
                                    <li class="{{ $seg1 == 'stock-adjustments' && $seg2 == 'create' ? 'active' : '' }}">
                                        <a href="{{ action([\App\Http\Controllers\StockAdjustmentController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('stock_adjustment.add')</a>
                                    </li>
                                @endif
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Expenses --}}
                    @if(in_array('expenses', $ecom_enabled_modules) && (auth()->user()->can('all_expense.access') || auth()->user()->can('view_own_expense')))
                    <li class="dropdown {{ in_array($seg1, ['expenses', 'expense-categories']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('expense.expenses') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="{{ $seg1 == 'expenses' && $seg2 == 'dashboard' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'dashboard']) }}"><i class="fas fa-tachometer-alt"></i> Expense Dashboard</a>
                            </li>
                            <li class="{{ $seg1 == 'expenses' && empty($seg2) ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('lang_v1.list_expenses')</a>
                            </li>
                            @if(auth()->user()->can('expense.add'))
                                <li class="{{ $seg1 == 'expenses' && $seg2 == 'create' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'create']) }}"><i class="fas fa-plus-circle"></i> @lang('expense.add_expense')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('expense.add') || auth()->user()->can('expense.edit'))
                                <li class="{{ $seg1 == 'expense-categories' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ExpenseCategoryController::class, 'index']) }}"><i class="fas fa-tags"></i> @lang('expense.expense_categories')</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Payment Accounts --}}
                    @if(auth()->user()->can('account.access') && in_array('account', $ecom_enabled_modules))
                    <li class="dropdown {{ $seg1 == 'account' ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('lang_v1.payment_accounts') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="{{ $seg1 == 'account' && $seg2 == 'account' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\AccountController::class, 'index']) }}"><i class="fas fa-list"></i> @lang('account.list_accounts')</a>
                            </li>
                            <li class="{{ $seg1 == 'account' && $seg2 == 'balance-sheet' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\AccountReportsController::class, 'balanceSheet']) }}"><i class="fas fa-book"></i> @lang('account.balance_sheet')</a>
                            </li>
                            <li class="{{ $seg1 == 'account' && $seg2 == 'trial-balance' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\AccountReportsController::class, 'trialBalance']) }}"><i class="fas fa-balance-scale"></i> @lang('account.trial_balance')</a>
                            </li>
                            <li class="{{ $seg1 == 'account' && $seg2 == 'cash-flow' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\AccountController::class, 'cashFlow']) }}"><i class="fas fa-exchange-alt"></i> @lang('lang_v1.cash_flow')</a>
                            </li>
                            <li class="{{ $seg1 == 'account' && $seg2 == 'payment-account-report' ? 'active' : '' }}">
                                <a href="{{ action([\App\Http\Controllers\AccountReportsController::class, 'paymentAccountReport']) }}"><i class="fas fa-file-alt"></i> @lang('account.payment_account_report')</a>
                            </li>
                        </ul>
                    </li>
                    @endif

                    {{-- Reports --}}
                    @if(auth()->user()->can('analytics_dashboard.view') || auth()->user()->can('purchase_n_sell_report.view') || auth()->user()->can('contacts_report.view') || auth()->user()->can('stock_report.view') || auth()->user()->can('tax_report.view') || auth()->user()->can('stock_reportproduct.view') || auth()->user()->can('trending_product_report.view') || auth()->user()->can('dead_product_report.view') || auth()->user()->can('sales_representative.view') || auth()->user()->can('register_report.view') || auth()->user()->can('expense_report.view'))
                    <li class="dropdown {{ in_array($seg1, ['reports', 'analytics-dashboard']) ? 'active' : '' }}">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            @lang('report.reports') <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-right">
                            @if(auth()->user()->can('analytics_dashboard.view') || $ecom_is_admin)
                                <li class="{{ $seg1 == 'analytics-dashboard' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\AnalyticsDashboardController::class, 'index']) }}"><i class="fas fa-chart-line text-green"></i> Analytics Dashboard</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('profit_loss_report.view'))
                                <li class="{{ $seg2 == 'profit-loss' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getProfitLoss']) }}"><i class="fas fa-file-invoice-dollar"></i> @lang('report.profit_loss')</a>
                                </li>
                            @endif
                            @if((in_array('purchases', $ecom_enabled_modules) || in_array('add_sale', $ecom_enabled_modules) || in_array('pos_sale', $ecom_enabled_modules)) && auth()->user()->can('purchase_n_sell_report.view'))
                                <li class="{{ $seg2 == 'purchase-sell' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getPurchaseSell']) }}"><i class="fas fa-exchange-alt"></i> @lang('report.purchase_sell_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('tax_report.view'))
                                <li class="{{ $seg2 == 'tax-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getTaxReport']) }}"><i class="fas fa-percent"></i> @lang('report.tax_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('contacts_report.view'))
                                <li class="{{ $seg2 == 'customer-supplier' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getCustomerSuppliers']) }}"><i class="fas fa-address-book"></i> @lang('report.contacts')</a>
                                </li>
                                <li class="{{ $seg2 == 'customer-group' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getCustomerGroup']) }}"><i class="fas fa-users"></i> @lang('lang_v1.customer_groups_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('stock_report.view'))
                                <li class="{{ $seg2 == 'stock-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getStockReport']) }}"><i class="fas fa-hourglass-half"></i> @lang('report.stock_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('trending_product_report.view'))
                                <li class="{{ $seg2 == 'trending-products' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getTrendingProducts']) }}"><i class="fas fa-chart-line"></i> @lang('report.trending_products')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('dead_product_report.view'))
                                <li class="{{ $seg2 == 'dead-products' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getDeadProducts']) }}"><i class="fas fa-chart-line"></i> @lang('report.dead_products')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('purchase_n_sell_report.view'))
                                <li class="{{ $seg2 == 'items-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'itemsReport']) }}"><i class="fas fa-tasks"></i> @lang('lang_v1.items_report')</a>
                                </li>
                                <li class="{{ $seg2 == 'product-purchase-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductPurchaseReport']) }}"><i class="fas fa-arrow-circle-down"></i> @lang('lang_v1.product_purchase_report')</a>
                                </li>
                                <li class="{{ $seg2 == 'product-sell-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductSellReport']) }}"><i class="fas fa-arrow-circle-up"></i> @lang('lang_v1.product_sell_report')</a>
                                </li>
                                <li class="{{ $seg2 == 'purchase-payment-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'purchasePaymentReport']) }}"><i class="fas fa-search-dollar"></i> @lang('lang_v1.purchase_payment_report')</a>
                                </li>
                                <li class="{{ $seg2 == 'sell-payment-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'sellPaymentReport']) }}"><i class="fas fa-search-dollar"></i> @lang('lang_v1.sell_payment_report')</a>
                                </li>
                            @endif
                            @if(in_array('expenses', $ecom_enabled_modules) && auth()->user()->can('expense_report.view'))
                                <li class="{{ $seg2 == 'expense-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getExpenseReport']) }}"><i class="fas fa-search-minus"></i> @lang('report.expense_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('register_report.view'))
                                <li class="{{ $seg2 == 'register-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getRegisterReport']) }}"><i class="fas fa-briefcase"></i> @lang('report.register_report')</a>
                                </li>
                            @endif
                            @if(auth()->user()->can('sales_representative.view'))
                                <li class="{{ $seg2 == 'sales-representative-report' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getSalesRepresentativeReport']) }}"><i class="fas fa-user"></i> @lang('report.sales_representative')</a>
                                </li>
                            @endif
                            @if($ecom_is_admin)
                                <li class="{{ $seg2 == 'activity-log' ? 'active' : '' }}">
                                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'activityLog']) }}"><i class="fas fa-user-secret"></i> @lang('lang_v1.activity_log')</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
</section>
