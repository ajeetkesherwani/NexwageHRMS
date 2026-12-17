<div class="container-fluid">
    <div class="card mb-0">
        <div class="card-body">
            <h3 class="card-title">{{ __('Add Asset Category') }}</h3>
            <form method="post" id="asset_category_form" class="form-horizontal">
                @csrf
                <div class="row px-3 mb-2">
                    <div class="col-md-4">
                        <x-company-dropdown name="company_id" id="asset_category_company_id" />
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="category_name" id="asset_category_name" class="form-control"
                               placeholder="{{ __('Category Name') }}">
                    </div>
                    <div class="col-md-4">
                        <input type="submit" name="asset_category_submit" id="asset_category_submit" class="btn btn-success" value="{{ trans('file.Save') }}">
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<span class="asset_category_result"></span>
<div class="table-responsive">
    <table id="assets_category-table" class="table">
        <thead>
        <tr>
            <th>{{ __('Category Name') }}</th>
            <th>{{ __('Branch') }}</th>
            <th class="not-exported">{{ trans('file.action') }}</th>
        </tr>
        </thead>
    </table>
</div>

<div id="AssetCategoryEditModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="AssetCategoryModalLabel" class="modal-title">{{ trans('file.Edit') }}</h5>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true">×</span></button>
            </div>
            <span class="asset_category_result_edit"></span>
            <div class="modal-body">
                <form method="post" id="asset_category_form_edit" class="form-horizontal">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{ trans('file.Branch') }}</label>
                            <x-company-dropdown name="company_id_edit" id="asset_category_company_id_edit" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ __('Category Name') }} *</label>
                            <input type="text" name="category_name_edit" id="asset_category_name_edit" class="form-control"
                                   placeholder="{{ __('Category Name') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <input type="hidden" name="hidden_asset_category_id" id="hidden_asset_category_id" />
                            <input type="submit" name="asset_category_edit_submit" id="asset_category_edit_submit" class="btn btn-success" value="{{ trans('file.Edit') }}" />
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
