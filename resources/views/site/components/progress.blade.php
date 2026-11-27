@props(['done', 'total', 'label' => ''])
<div class="bar" role="img" aria-label="{{ $label ?: "$done of $total done" }}"><i style="width:{{ $total ? round($done / $total * 100) : 0 }}%"></i></div>
