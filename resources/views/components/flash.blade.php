@foreach(['success', 'status'] as $key)
@if(session($key))<div class="flash flash-success" role="status">{{ session($key) }}</div>@endif
@endforeach
@if($errors->any())<div class="flash flash-error" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
