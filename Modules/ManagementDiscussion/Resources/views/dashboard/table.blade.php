@php
    $cols = $cols ?? [];
    $rows = $rows ?? [];
@endphp
<div class="md-card">
    <div class="md-card-h">
        <h3>{{ $title }}</h3>
        @if(!empty($link))<a href="{{ $link }}" @if(!empty($link_id)) id="{{ $link_id }}" @endif>View All</a>@endif
    </div>
    <table class="md-table">
        <thead>
            <tr>
                @foreach($cols as $key => $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody id="{{ $id ?? '' }}">
            @forelse($rows as $row)
                <tr class="{{ !empty($row['href']) ? 'md-click' : '' }}" @if(!empty($row['href'])) data-href="{{ $row['href'] }}" @endif>
                    @foreach($cols as $key => $label)
                        <td>
                            @if($key === 'status' || $key === 'priority' || $key === 'status_key')
                                <span class="md-badge {{ $row[$key] ?? '' }}">{{ $row[$key] ?? '—' }}</span>
                            @else
                                {{ $row[$key] ?? '—' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($cols) }}" class="md-empty">No records.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
