@forelse($transactions as $tx)
<tr id="mfs-row-{{ $tx->id }}" data-id="{{ $tx->id }}">
    <td>{{ $tx->created_at }}</td>
    <td>{{ ucfirst($tx->payment_method) }}</td>
    <td>{{ $tx->order_reference }}</td>
    <td>{{ $tx->sender_number ?: '—' }}</td>
    <td><code>{{ $tx->transaction_id ?: '—' }}</code></td>
    <td>৳{{ number_format((float) $tx->payable_amount, 2) }}</td>
    <td>
        @php
            $badge = match ($tx->status) {
                'paid' => 'success',
                'rejected', 'failed' => 'danger',
                'pending_verification' => 'warning',
                default => 'secondary',
            };
        @endphp
        <span class="badge bg-{{ $badge }}-lt">{{ str_replace('_', ' ', ucfirst($tx->status)) }}</span>
    </td>
    <td>
        @if($tx->screenshot_path)
            <a href="{{ Storage::disk('public')->url($tx->screenshot_path) }}" target="_blank" rel="noopener">View</a>
        @else
            —
        @endif
    </td>
    <td>
        <button
            type="button"
            class="btn btn-sm btn-outline-primary js-mfs-edit"
            data-id="{{ $tx->id }}"
            data-status="{{ $tx->status }}"
            data-note="{{ e($tx->admin_note ?? '') }}"
            data-order="{{ e($tx->order_reference) }}"
            data-method="{{ e(ucfirst($tx->payment_method)) }}"
        >Edit</button>
    </td>
</tr>
@empty
<tr><td colspan="9" class="text-center py-5">No MFS transactions found.</td></tr>
@endforelse
