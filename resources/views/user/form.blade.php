@php
  $custom_labels = json_decode(session('business.custom_labels'), true);
  $user_custom_field1 = !empty($custom_labels['user']['custom_field_1']) ? $custom_labels['user']['custom_field_1'] : __('lang_v1.user_custom_field1');
  $user_custom_field2 = !empty($custom_labels['user']['custom_field_2']) ? $custom_labels['user']['custom_field_2'] : __('lang_v1.user_custom_field2');
  $user_custom_field3 = !empty($custom_labels['user']['custom_field_3']) ? $custom_labels['user']['custom_field_3'] : __('lang_v1.user_custom_field3');
  $user_custom_field4 = !empty($custom_labels['user']['custom_field_4']) ? $custom_labels['user']['custom_field_4'] : __('lang_v1.user_custom_field4');
@endphp
<div class="form-group col-md-3">
    {!! Form::label('user_dob', __( 'lang_v1.dob' ) . ':') !!}
    {!! Form::text('dob', !empty($user->dob) ? \Carbon\Carbon::parse($user->dob)->format(session('business.date_format')) : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.dob'), 'readonly', 'id' => 'user_dob' ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('gender', __( 'lang_v1.gender' ) . ':') !!}
    {!! Form::select('gender', ['male' => __('lang_v1.male'), 'female' => __('lang_v1.female'), 'others' => __('lang_v1.others')], !empty($user->gender) ? $user->gender : null, ['class' => 'form-control', 'id' => 'gender', 'placeholder' => __( 'messages.please_select') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('marital_status', __( 'lang_v1.marital_status' ) . ':') !!}
    {!! Form::select('marital_status', ['married' => __( 'lang_v1.married'), 'unmarried' => __( 'lang_v1.unmarried' ), 'divorced' => __( 'lang_v1.divorced' )], !empty($user->marital_status) ? $user->marital_status : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.marital_status') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('blood_group', __( 'lang_v1.blood_group' ) . ':') !!}
    {!! Form::text('blood_group', !empty($user->blood_group) ? $user->blood_group : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.blood_group') ]); !!}
</div>
<div class="clearfix"></div>
<div class="form-group col-md-3">
    {!! Form::label('contact_number', __( 'lang_v1.mobile_number' ) . ':') !!}
    {!! Form::text('contact_number', !empty($user->contact_number) ? $user->contact_number : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.mobile_number') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('alt_number', __( 'business.alternate_number' ) . ':') !!}
    {!! Form::text('alt_number', !empty($user->alt_number) ? $user->alt_number : null, ['class' => 'form-control', 'placeholder' => __( 'business.alternate_number') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('family_number', __( 'lang_v1.family_contact_number' ) . ':') !!}
    {!! Form::text('family_number', !empty($user->family_number) ? $user->family_number : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.family_contact_number') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('fb_link', __( 'lang_v1.fb_link' ) . ':') !!}
    {!! Form::text('fb_link', !empty($user->fb_link) ? $user->fb_link : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.fb_link') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('twitter_link', __( 'lang_v1.twitter_link' ) . ':') !!}
    {!! Form::text('twitter_link', !empty($user->twitter_link) ? $user->twitter_link : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.twitter_link') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('social_media_1', __( 'lang_v1.social_media', ['number' => 1] ) . ':') !!}
    {!! Form::text('social_media_1', !empty($user->social_media_1) ? $user->social_media_1 : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.social_media', ['number' => 1] ) ]); !!}
</div>
<div class="clearfix"></div>
<div class="form-group col-md-3">
    {!! Form::label('social_media_2', __( 'lang_v1.social_media', ['number' => 2] ) . ':') !!}
    {!! Form::text('social_media_2', !empty($user->social_media_2) ? $user->social_media_2 : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.social_media', ['number' => 2] ) ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('custom_field_1', $user_custom_field1 . ':') !!}
    {!! Form::text('custom_field_1', !empty($user->custom_field_1) ? $user->custom_field_1 : null, ['class' => 'form-control', 'placeholder' => $user_custom_field1 ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('custom_field_2', $user_custom_field2 . ':') !!}
    {!! Form::text('custom_field_2', !empty($user->custom_field_2) ? $user->custom_field_2 : null, ['class' => 'form-control', 'placeholder' => $user_custom_field2 ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('custom_field_3', $user_custom_field3 . ':') !!}
    {!! Form::text('custom_field_3', !empty($user->custom_field_3) ? $user->custom_field_3 : null, ['class' => 'form-control', 'placeholder' => $user_custom_field3 ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('custom_field_4', $user_custom_field4 . ':') !!}
    {!! Form::text('custom_field_4', !empty($user->custom_field_4) ? $user->custom_field_4 : null, ['class' => 'form-control', 'placeholder' => $user_custom_field4 ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('guardian_name', __( 'lang_v1.guardian_name') . ':') !!}
    {!! Form::text('guardian_name', !empty($user->guardian_name) ? $user->guardian_name : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.guardian_name' ) ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('id_proof_name', __( 'lang_v1.id_proof_name') . ':') !!}
    {!! Form::text('id_proof_name', !empty($user->id_proof_name) ? $user->id_proof_name : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.id_proof_name' ) ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('id_proof_number', __( 'lang_v1.id_proof_number') . ':') !!}
    {!! Form::text('id_proof_number', !empty($user->id_proof_number) ? $user->id_proof_number : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.id_proof_number' ) ]); !!}
</div>
<div class="clearfix"></div>
<div class="form-group col-md-6">
    {!! Form::label('permanent_address', __( 'lang_v1.permanent_address') . ':') !!}
    {!! Form::textarea('permanent_address', !empty($user->permanent_address) ? $user->permanent_address : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.permanent_address'), 'rows' => 3 ]); !!}
</div>
<div class="form-group col-md-6">
    {!! Form::label('current_address', __( 'lang_v1.current_address') . ':') !!}
    {!! Form::textarea('current_address', !empty($user->current_address) ? $user->current_address : null, ['class' => 'form-control', 'placeholder' => __( 'lang_v1.current_address'), 'rows' => 3 ]); !!}
</div>
<div class="col-md-12">
    <hr>
    <h4>@lang('lang_v1.bank_details'):</h4>
</div>
<div class="form-group col-md-3">
    {!! Form::label('account_holder_name', __( 'lang_v1.account_holder_name') . ':') !!}
    {!! Form::text('bank_details[account_holder_name]', !empty($bank_details['account_holder_name']) ? $bank_details['account_holder_name'] : null , ['class' => 'form-control', 'id' => 'account_holder_name', 'placeholder' => __( 'lang_v1.account_holder_name') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('account_number', __( 'lang_v1.account_number') . ':') !!}
    {!! Form::text('bank_details[account_number]', !empty($bank_details['account_number']) ? $bank_details['account_number'] : null, ['class' => 'form-control', 'id' => 'account_number', 'placeholder' => __( 'lang_v1.account_number') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('bank_name', __( 'lang_v1.bank_name') . ':') !!}
    {!! Form::text('bank_details[bank_name]', !empty($bank_details['bank_name']) ? $bank_details['bank_name'] : null, ['class' => 'form-control', 'id' => 'bank_name', 'placeholder' => __( 'lang_v1.bank_name') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('bank_code', __( 'lang_v1.bank_code') . ':') !!} @show_tooltip(__('lang_v1.bank_code_help'))
    {!! Form::text('bank_details[bank_code]', !empty($bank_details['bank_code']) ? $bank_details['bank_code'] : null, ['class' => 'form-control', 'id' => 'bank_code', 'placeholder' => __( 'lang_v1.bank_code') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('branch', __( 'lang_v1.branch') . ':') !!}
    {!! Form::text('bank_details[branch]', !empty($bank_details['branch']) ? $bank_details['branch'] : null, ['class' => 'form-control', 'id' => 'branch', 'placeholder' => __( 'lang_v1.branch') ]); !!}
</div>
<div class="form-group col-md-3">
    {!! Form::label('tax_payer_id', __( 'lang_v1.tax_payer_id') . ':') !!}
    @show_tooltip(__('lang_v1.tax_payer_id_help'))
    {!! Form::text('bank_details[tax_payer_id]', !empty($bank_details['tax_payer_id']) ? $bank_details['tax_payer_id'] : null, ['class' => 'form-control', 'id' => 'tax_payer_id', 'placeholder' => __( 'lang_v1.tax_payer_id') ]); !!}
</div>
<div class="clearfix"></div>
<div class="col-md-12">
    <hr>
    <h4>@lang('lang_v1.documents'):</h4>
</div>
@php
    $document_types = [
        'resume' => __('lang_v1.resume'),
        'id_proof_document' => __('lang_v1.id_proof_document'),
        'address_proof_document' => __('lang_v1.address_proof_document'),
        'photo_document' => __('lang_v1.photo_document'),
        'nda_document' => __('lang_v1.nda_document'),
        'other_docs' => __('lang_v1.other_docs')
    ];
    $user_media = (isset($user) && $user && method_exists($user, 'allMedia')) ? $user->allMedia : collect([]);
@endphp
@foreach($document_types as $doc_key => $doc_label)
<div class="form-group col-md-6">
    {!! Form::label($doc_key, $doc_label . ':') !!}
    {!! Form::file($doc_key, ['class' => 'form-control document-upload', 'data-doc-type' => $doc_key]) !!}
    <div class="document-preview mt-2" id="preview_{{ $doc_key }}">
        @if(isset($user) && $user)
            @php
                $existing_doc = $user_media->where('model_media_type', $doc_key)->first();
            @endphp
            @if($existing_doc)
                @php
                    $existingExtension = strtolower(pathinfo($existing_doc->file_name, PATHINFO_EXTENSION));
                    $existingIsImage = in_array($existingExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
                    $existingIsPdf = $existingExtension === 'pdf';
                    $existingIsWord = in_array($existingExtension, ['doc', 'docx']);
                @endphp
                <div class="existing-document" style="margin-top: 8px; background: #f8f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px;">
                    @if($existingIsImage)
                        <a href="{{ $existing_doc->display_url }}" target="_blank" style="display: inline-block; margin-bottom: 8px;">
                            <img src="{{ $existing_doc->display_url }}" alt="{{ $existing_doc->display_name }}" style="max-width: 120px; max-height: 120px; border: 1px solid #ddd; padding: 3px; background: #fff;">
                        </a>
                    @elseif($existingIsPdf)
                        <p style="margin: 0 0 8px 0; color: #374151;">
                            <i class="fa fa-file-pdf-o" style="color: #d32f2f;"></i> Existing PDF
                        </p>
                    @else
                        <p style="margin: 0 0 8px 0; color: #374151;">
                            <i class="fa {{ $existingIsWord ? 'fa-file-word-o' : 'fa-file-o' }}" style="color: {{ $existingIsWord ? '#2b579a' : '#667eea' }};"></i>
                            Existing {{ strtoupper($existingExtension ?: 'FILE') }}
                        </p>
                    @endif
                    <p class="document-name" style="margin: 0 0 8px 0; font-size: 12px; word-break: break-all;">{{ $existing_doc->display_name }}</p>
                    <a href="{{ $existing_doc->display_url }}" target="_blank" class="btn btn-xs btn-info" style="margin-right: 5px;">
                        <i class="fa fa-eye"></i> @lang('lang_v1.view')
                    </a>
                    <a href="{{ $existing_doc->download_url }}" class="btn btn-xs btn-primary">
                        <i class="fa fa-download"></i> @lang('lang_v1.download')
                    </a>
                </div>
            @endif
        @endif
    </div>
</div>
@endforeach