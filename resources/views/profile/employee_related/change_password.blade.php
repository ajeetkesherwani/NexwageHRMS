@include('shared.errors')
@include('shared.flash_message')
<section>
    <div class="container-fluid">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h4>{{__('Change Password')}}</h4>
                </div>

                <div class="card-body">
                    <p class="italic">
                        <small>{{__('The field labels marked with * are required input fields')}}.</small>
                    </p>
                    <form method="POST" action="{{ route('change_password',$employee->id)}}">
                        @csrf


                        <div class="card-header d-flex align-items-center">

                            <div class="row">

                                <div class="col-md-12 form-group">
                                    <label>{{__('New Password')}} *</label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="emp_change_password" required class="form-control"
                                               placeholder="{{__('min:4 characters')}}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary toggle-emp-pass-visibility" data-target="#emp_change_password">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-12 form-group">
                                    <label>{{__('Confirm Password')}} *</label>
                                    <div class="input-group">
                                        <input type="password" name="password_confirmation" id="confirm_pass" required
                                               class="form-control"
                                               placeholder="{{trans('file.Re-Type')}} {{trans('file.Password')}}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary toggle-emp-pass-visibility" data-target="#confirm_pass">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary">
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

</section>

<script type="text/javascript">
    $(document).on('click', '.toggle-emp-pass-visibility', function() {
        var targetInput = $($(this).data('target'));
        var icon = $(this).find('i');
        if (targetInput.attr('type') === 'password') {
            targetInput.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            targetInput.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
</script>


