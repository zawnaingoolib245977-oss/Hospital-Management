@props(['amount', 'decimals' => 2])
<span {{ $attributes }}>{{ number_format((float) $amount, (int) $decimals) }} MMK</span>
