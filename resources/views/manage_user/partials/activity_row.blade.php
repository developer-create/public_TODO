@php
    $changes = $activity->changes;
    $attributes = $changes['attributes'] ?? [];
    $old = $changes['old'] ?? [];

    $field_labels = [
        'surname' => __('business.prefix'),
        'first_name' => __('business.first_name'),
        'last_name' => __('business.last_name'),
        'email' => __('business.email'),
        'username' => __('lang_v1.username'),
        'status' => __('lang_v1.status_for_user'),
        'allow_login' => __('lang_v1.allow_login'),
        'contact_number' => __('lang_v1.contact_no'),
        'alt_number' => __('business.alternate_number'),
        'location_id' => __('business.business_location'),
        'roleId' => __('user.role'),
        'cmmsn_percent' => __('lang_v1.cmmsn_percent'),
        'max_sales_discount_percent' => __('lang_v1.max_sales_discount_percent'),
        'gender' => __('lang_v1.gender'),
        'marital_status' => __('lang_v1.marital_status'),
        'blood_group' => __('lang_v1.blood_group'),
        'dob' => __('lang_v1.date_of_birth'),
        'permanent_address' => __('lang_v1.permanent_address'),
        'current_address' => __('lang_v1.current_address'),
        'guardian_name' => __('lang_v1.guardian_name'),
        'selected_contacts' => __('lang_v1.selected_contacts'),
        'is_enable_service_staff_pin' => __('lang_v1.enable_service_staff_pin'),
        'id_proof_name' => __('lang_v1.id_proof_name'),
        'id_proof_number' => __('lang_v1.id_proof_number'),
        'family_number' => __('lang_v1.family_number'),
        'custom_field_1' => __('lang_v1.custom_field', ['number' => 1]),
        'custom_field_2' => __('lang_v1.custom_field', ['number' => 2]),
        'custom_field_3' => __('lang_v1.custom_field', ['number' => 3]),
        'custom_field_4' => __('lang_v1.custom_field', ['number' => 4]),
    ];

    $format_value = function ($field, $value) {
        if ($value === null || $value === '') {
            return '--';
        }

        switch ($field) {
            case 'status':
                return $value === 'active' ? __('business.is_active') : __('lang_v1.inactive');
            case 'allow_login':
            case 'selected_contacts':
            case 'is_enable_service_staff_pin':
                return (int) $value ? __('messages.yes') : __('messages.no');
            case 'location_id':
                $location = \App\BusinessLocation::find($value);
                return $location->name ?? $value;
            case 'roleId':
                $role = \Spatie\Permission\Models\Role::find($value);
                return $role->name ?? $value;
            case 'dob':
                return display_format_date($value);
            case 'cmmsn_percent':
            case 'max_sales_discount_percent':
                return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.').'%';
            default:
                return $value;
        }
    };
@endphp

@if(!empty($attributes))
<table class="no-border table table-slim mb-0">
    @foreach($attributes as $field => $new_value)
        @php
            $old_value = $old[$field] ?? null;
        @endphp
        @if($new_value != $old_value)
            <tr>
                <th class="width-50">{{ $field_labels[$field] ?? ucfirst(str_replace('_', ' ', $field)) }}:</th>
                <td class="width-50 text-left">
                    @if($old_value !== null && $old_value !== '')
                        <span class="label bg-info">{{ $format_value($field, $old_value) }}</span> -->
                    @endif
                    <span class="label bg-info">{{ $format_value($field, $new_value) }}</span>
                </td>
            </tr>
        @endif
    @endforeach
</table>
@endif
