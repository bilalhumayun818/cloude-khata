@extends('layouts.app')
@section('title', __('lang_v1.import_opening_stock'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">
        @lang('lang_v1.import_opening_stock')
    </h1>
</section>

<section class="content">
    @if (session('notification') || !empty($notification))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            {{ !empty($notification['msg']) ? $notification['msg'] : session('notification.msg') }}
        </div>
    @endif

    @if (session('status'))
        <div class="alert {{ session('status.success') ? 'alert-success' : 'alert-danger' }} alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            {{ session('status.msg') }}
        </div>
    @endif

    @component('components.widget', ['class' => 'box-primary'])
        {!! Form::open([
            'url' => action([\App\Http\Controllers\ImportOpeningStockController::class, 'store']),
            'method' => 'post',
            'enctype' => 'multipart/form-data',
        ]) !!}
            <div class="row">
                <div class="col-sm-6">
                    <div class="form-group">
                        {!! Form::label('products_csv', __('product.file_to_import').':') !!}
                        {!! Form::file('products_csv', [
                            'accept' => '.xls,.xlsx,.csv',
                            'required' => true,
                        ]) !!}
                    </div>
                </div>
                <div class="col-sm-3">
                    <br>
                    <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white">
                        @lang('messages.submit')
                    </button>
                </div>
            </div>
        {!! Form::close() !!}

        <div class="row">
            <div class="col-sm-4">
                <a href="{{ asset('files/import_opening_stock_csv_template.xls') }}"
                   class="tw-dw-btn tw-dw-btn-success tw-text-white" download>
                    <i class="fa fa-download"></i> @lang('lang_v1.download_template_file') (Excel)
                </a>
            </div>
            <div class="col-sm-4">
                <a href="{{ asset('files/import_opening_stock_csv_template.csv') }}"
                   class="tw-dw-btn tw-dw-btn-success tw-text-white" download>
                    <i class="fa fa-download"></i> @lang('lang_v1.download_template_file') (CSV)
                </a>
            </div>
        </div>
    @endcomponent

    @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.instructions')])
        <p>Keep the template's six columns in order. The first row is the header row.</p>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>@lang('lang_v1.col_no')</th>
                    <th>@lang('lang_v1.col_name')</th>
                    <th>@lang('lang_v1.instruction')</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>PRODUCT SKU</td>
                    <td>Required. Use the SKU of an existing stock-managed product variation.</td>
                </tr>
                <tr>
                    <td>2</td>
                    <td>LOCATION NAME</td>
                    <td>Optional. Use an existing location name; leave blank to use the business's first location.</td>
                </tr>
                <tr>
                    <td>3</td>
                    <td>QUANTITY</td>
                    <td>Required. Enter a numeric opening quantity.</td>
                </tr>
                <tr>
                    <td>4</td>
                    <td>UNIT COST (BEFORE TAX)</td>
                    <td>Required. Enter the unit cost before tax.</td>
                </tr>
                <tr>
                    <td>5</td>
                    <td>LOT NUMBER</td>
                    <td>Optional. Enter the lot number when applicable.</td>
                </tr>
                <tr>
                    <td>6</td>
                    <td>EXPIRY DATE</td>
                    <td>Optional. Use the business date format: {{ $date_format }}.</td>
                </tr>
            </tbody>
        </table>
    @endcomponent
</section>
@endsection
