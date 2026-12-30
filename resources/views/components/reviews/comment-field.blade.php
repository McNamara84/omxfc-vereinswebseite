@props([
    'id',
    'value' => null,
    'placeholder' => null,
])

{{-- All comment forms of a page send the same field name. Only the submitted one may show errors and old input. --}}
@php $submitted = old('comment_form') === $id; @endphp
<div>
    <input type="hidden" name="comment_form" value="{{ $id }}">
    <label for="{{ $id }}" class="fieldset-legend w-fit cursor-pointer text-xs">
        <span>Kommentar <span class="text-error" aria-hidden="true">*</span></span>
    </label>
    <x-textarea :id="$id" name="content" rows="2" :placeholder="$placeholder" :omit-error="! $submitted" :autofocus="$submitted" required>{{ $submitted ? old('content') : $value }}</x-textarea>
</div>
