<option value="">{{ __('ui.category_none') }}</option>
@foreach (\App\Models\Ticket::CATEGORIES as $category)
    <option value="{{ $category }}">{{ __("ui.category_{$category}") }}</option>
@endforeach
