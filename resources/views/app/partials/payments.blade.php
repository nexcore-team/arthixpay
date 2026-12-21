{{-- Table of payments. Needs: rows. A row opens the receipt in app/partials/receipt. --}}
<table class="app-table">
    <thead><tr><th>Customer</th><th class="m-hide">Order</th><th class="m-hide">Paid with</th><th class="m-hide">Time</th><th class="m-hide">Status</th><th class="is-number">Amount</th></tr></thead>
    <tbody>
        @foreach ($rows as $row)
            @php $name = \App\Support\Format::channel($row->channel, true); @endphp
            <tr data-status="{{ $row->status }}" data-channel="{{ $row->channel }}">
                <td>
                    <button type="button" data-receipt data-reference="{{ $row->reference }}" data-time="{{ \App\Support\Format::date($row->created_at, 'j M Y, g:i a') }}">{{ $row->customer ?? 'Customer' }}</button>
                    <small class="m-only">{{ $row->order_id }}</small>
                </td>
                <td class="m-hide" data-cell="order">{{ $row->order_id }}</td>
                <td class="m-hide"><span class="app-channel">@include('app.partials.channel', ['channel' => $row->channel])<span data-cell="channel">{{ $name }}</span></span></td>
                <td class="m-hide">{{ \App\Support\Format::date($row->created_at, 'j M, g:i a') }}</td>
                <td class="m-hide" data-cell="state">@include('app.partials.state', ['status' => $row->status])</td>
                <td class="is-number"><b data-cell="amount">{{ \App\Support\Format::rupees($row->amount) }}</b><span class="m-only">@include('app.partials.state', ['status' => $row->status])</span></td>
            </tr>
        @endforeach
    </tbody>
</table>
