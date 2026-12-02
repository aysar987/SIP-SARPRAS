<x-badge :tone="$booking->badgeClass()">{{ $booking->statusLabel() }}</x-badge>@if ($booking->is_late) <x-badge tone="orange">Terlambat</x-badge>@endif
