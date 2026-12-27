@php($categories = array_unique(array_column($products, 2)))
<label>Category
    <select id="filter">
        <option value="">All categories ({{ count($categories) }})</option>
        @foreach($categories as $category)
            <option>{{ $category }}</option>
        @endforeach
    </select>
</label>
