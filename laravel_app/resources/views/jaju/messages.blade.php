@if(session('success'))<div class="container"><div class="notice success" role="status">@include('jaju.icon',['name'=>'check']) {{ session('success') }}</div></div>@endif
@if($errors->any())<div class="container"><div class="notice error" role="alert"><b>Vui lòng kiểm tra lại:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
