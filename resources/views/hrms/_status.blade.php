@php
    $map = ['draft'=>'','sent'=>'info','accepted'=>'success','rejected'=>'danger','withdrawn'=>'warning',
        'pre_boarding'=>'info','in_progress'=>'warning','completed'=>'success','cancelled'=>'danger',
        'pending'=>'warning','uploaded'=>'info','verified'=>'success','approved'=>'success',
        'on_probation'=>'info','extended'=>'warning','confirmed'=>'success','terminated'=>'danger',
        'active'=>'success','closed'=>'', 'submitted'=>'success','assigned'=>'info','returned'=>'success','lost'=>'danger','damaged'=>'danger'];
@endphp
<span class="hrms-badge {{ $map[$s] ?? '' }}">{{ ucwords(str_replace('_',' ', $s)) }}</span>
