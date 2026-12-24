@props(['value', 'label' => null])
<button type="button" data-copy="{{ $value }}" @if ($label) data-copy-label="{{ $label }}" @endif aria-label="{{ $label ? $label.' kopieren' : 'Kopieren' }}" title="{{ $label ? $label.' kopieren' : 'Kopieren' }}" {{ $attributes->class(['icon-btn']) }}><x-icon name="copy" :size="16" /></button>
