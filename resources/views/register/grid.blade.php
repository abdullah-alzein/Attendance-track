{{-- Student name: __________ | University ID: __________ --}}
<p class="text-secondary">{{ $rows->total() }} {{ str('record')->plural($rows->total()) }}</p>
<div class="record-grid">@forelse($rows as $item)
<a class="record-card" href="{{ route('records.show',[$book->name,$item->id]) }}">
<strong>{{ $item->{$book->definition['label']} }}</strong>
@foreach(['course_code','username','university_id','exam_date','lecture_date','status'] as $field)@if($item->$field)<small>{{ $item->$field }}</small>@endif @endforeach
@if($book->name==='exams')<small>{{ $item->examType->type_name }} · {{ $item->course->course_name }}</small>@endif
</a>@empty<p>No matching records.</p>@endforelse</div>
<div class="mt-3">{{ $rows->links('pagination::simple-bootstrap-5') }}</div>
