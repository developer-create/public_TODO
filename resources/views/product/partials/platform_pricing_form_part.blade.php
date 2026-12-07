@php
    $p_amazon_price = null;
    $p_meesho_price = null;
    $p_flipkart_price = null;
    $p_other_platform_price = null;

    if (!empty($product)) {
        $p_amazon_price = !empty($product->amazon_price) ? @num_format($product->amazon_price) : null;
        $p_meesho_price = !empty($product->meesho_price) ? @num_format($product->meesho_price) : null;
        $p_flipkart_price = !empty($product->flipkart_price) ? @num_format($product->flipkart_price) : null;
        $p_other_platform_price = !empty($product->other_platform_price) ? @num_format($product->other_platform_price) : null;
    } elseif (!empty($duplicate_product)) {
        $p_amazon_price = !empty($duplicate_product->amazon_price) ? @num_format($duplicate_product->amazon_price) : null;
        $p_meesho_price = !empty($duplicate_product->meesho_price) ? @num_format($duplicate_product->meesho_price) : null;
        $p_flipkart_price = !empty($duplicate_product->flipkart_price) ? @num_format($duplicate_product->flipkart_price) : null;
        $p_other_platform_price = !empty($duplicate_product->other_platform_price) ? @num_format($duplicate_product->other_platform_price) : null;
    }

    $currency_symbol = session('currency')['symbol'] ?? '₹';
@endphp

<div class="box box-solid box-primary" style="margin-top: 15px; border-top: 3px solid #3c8dbc;">
    <div class="box-header with-border" style="background-color: #f7f7f7; color: #333;">
        <h4 class="box-title" style="font-weight: 600;">
            <i class="fa fa-tags text-primary"></i> Multi-Platform Pricing (E-Commerce Channels)
        </h4>
        <small class="text-muted" style="margin-left: 10px;">Set dedicated selling prices for different online marketplaces (Amazon, Meesho, Flipkart, etc.)</small>
    </div>
    <div class="box-body" style="background: #fafafa; padding-top: 15px;">
        <div class="row">
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('amazon_price', 'Amazon Price:') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><b>{{ $currency_symbol }}</b></span>
                        {!! Form::text('amazon_price', $p_amazon_price, ['class' => 'form-control input-sm input_number', 'id' => 'amazon_price', 'placeholder' => 'Amazon Selling Price']); !!}
                    </div>
                </div>
            </div>

            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('meesho_price', 'Meesho Price:') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><b>{{ $currency_symbol }}</b></span>
                        {!! Form::text('meesho_price', $p_meesho_price, ['class' => 'form-control input-sm input_number', 'id' => 'meesho_price', 'placeholder' => 'Meesho Selling Price']); !!}
                    </div>
                </div>
            </div>

            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('flipkart_price', 'Flipkart Price:') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><b>{{ $currency_symbol }}</b></span>
                        {!! Form::text('flipkart_price', $p_flipkart_price, ['class' => 'form-control input-sm input_number', 'id' => 'flipkart_price', 'placeholder' => 'Flipkart Selling Price']); !!}
                    </div>
                </div>
            </div>

            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('other_platform_price', 'Other Platform Price:') !!}
                    <div class="input-group">
                        <span class="input-group-addon"><b>{{ $currency_symbol }}</b></span>
                        {!! Form::text('other_platform_price', $p_other_platform_price, ['class' => 'form-control input-sm input_number', 'id' => 'other_platform_price', 'placeholder' => 'Other Platform Price']); !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

