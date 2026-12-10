<section>

    <span id="contact_general_result"></span>


    <div class="container-fluid mb-3">
        @if(auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
            <button type="button" class="btn btn-info" name="create_record" id="create_contact_record"><i
                        class="fa fa-plus"></i> {{__('Add Contact')}}</button>
        @endif
    </div>


    <div class="table-responsive">
        <table id="contact-table" class="table ">
            <thead>
            <tr>
                <th>{{trans('file.Name')}}</th>
                <th>{{trans('file.Relation')}}</th>
                <th>{{trans('file.Email')}}</th>
                <th>{{trans('file.Phone')}}</th>
                <th class="not-exported">{{trans('file.action')}}</th>
            </tr>
            </thead>

        </table>
    </div>


    <div id="ContactformModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{__('Add Contact')}}</h5>
                    <button type="button" data-dismiss="modal" id="close" aria-label="Close" class="contact-close"><i class="dripicons-cross"></i></button>
                </div>

                <div class="modal-body">
                    <span id="contact_form_result"></span>
                    <form method="post" id="contact_sample_form" class="form-horizontal" autocomplete="off">

                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Relation')}} *</label>
                                <select name="relation" id="contact_relation" required class="form-control selectpicker"
                                        data-live-search="true" data-live-search-style="contains"
                                        title='{{__('Selecting',['key'=>trans('Relation')])}}...'>
                                    <option value="self">{{trans('file.Self')}}</option>
                                    <option value="parent">{{trans('file.parent')}}</option>
                                    <option value="spouse">{{trans('file.Spouse')}}</option>
                                    <option value="child">{{trans('file.Child')}}</option>
                                    <option value="sibling">{{trans('file.Sibling')}}</option>
                                    <option value="in laws">{{__('In Laws')}}</option>
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Email')}} *</label>
                                <input type="text" name="work_email" id="contact_work_email"
                                       placeholder="{{trans('file.Work')}}"
                                       class="form-control mb-2">
                                <input type="text" name="personal_email" id="contact_personal_email"
                                       placeholder="{{trans('file.Personal')}}"
                                       required class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Name')}} *</label>
                                <input type="text" name="contact_name" id="contact_name"
                                       placeholder="{{trans('file.Name')}}"
                                       required class="form-control">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Phone')}} *</label>
                                <input type="text" name="work_phone" id="contact_work_phone"
                                       placeholder="{{trans('file.Work')}}"
                                       class="form-control mb-2">
                                <input type="text" name="personal_phone" id="contact_personal_phone"
                                       placeholder="{{trans('file.Personal')}}"
                                       required class="form-control mb-2" maxlength="10" pattern="[0-9]{10}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);">
                                <input type="text" name="home_phone" id="contact_home_phone"
                                       placeholder="{{trans('file.Home')}}"
                                       class="form-control ">
                            </div>


                            <div class="container">
                                <div class="form-group" align="center">
                                    <input type="hidden" name="action" id="contact_action"/>
                                    <input type="hidden" name="hidden_id" id="contact_hidden_id"/>
                                    <input type="submit" name="action_button" id="contact_action_button"
                                           class="btn btn-warning" value={{trans('file.Add')}} />
                                </div>
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade confirmModal" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{trans('file.Confirmation')}}</h2>
                    <button type="button" class="contact-close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h4 align="center" style="margin:0;">{{__('Are you sure you want to remove this data?')}}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" name="ok_button"  class="btn btn-danger contact-ok">{{trans('file.OK')}}</button>
                    <button type="button" class="contact-close btn-default" data-dismiss="modal">{{trans('file.Cancel')}}</button>
                </div>
            </div>
        </div>
    </div>

</section>

