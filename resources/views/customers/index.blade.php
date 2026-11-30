@extends('layouts.app', ['title' => 'Manajemen Pelanggan'])

@section('content')
    @include('users._account_manager', [
        'accounts' => $customers,
        'heading' => 'Manajemen Pelanggan',
        'subtitle' => 'Kelola akun pelanggan (shipper/consignee) untuk pembuatan dan pemantauan pengiriman kargo.',
        'addButtonLabel' => '+ Tambah Pelanggan',
        'createModalTitle' => 'Tambah Pelanggan Baru',
        'indexRoute' => 'customers.index',
        'storeRoute' => 'customers.store',
        'updateBasePath' => '/customers',
        'destroyRoute' => 'customers.destroy',
        'showRoleControls' => false,
        'showShipmentsColumn' => true,
        'companyLabel' => 'Nama Perusahaan / Bisnis',
        'emptyText' => 'Belum ada data pelanggan.',
    ])
@endsection
