@props(['value'])
<span class="badge {{ \App\Http\Controllers\CrudController::badgeClass((string) $value) }}">{{ label($value) }}</span>
