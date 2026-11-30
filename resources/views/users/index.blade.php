@extends('layouts.app', ['title' => 'Manajemen User'])

@section('content')
    @include('users._account_manager', [
        'accounts' => $users,
        'heading' => 'Manajemen User',
        'subtitle' => 'Kelola akun internal operator logistik dan administrator sistem CargoTrace.',
        'addButtonLabel' => '+ Tambah User',
        'createModalTitle' => 'Tambah User Baru',
        'indexRoute' => 'users.index',
        'storeRoute' => 'users.store',
        'updateBasePath' => '/users',
        'destroyRoute' => 'users.destroy',
        'showRoleControls' => true,
        'showShipmentsColumn' => false,
        'companyLabel' => 'Divisi / Unit (Opsional)',
        'emptyText' => 'Belum ada data user.',
    ])
@endsection
