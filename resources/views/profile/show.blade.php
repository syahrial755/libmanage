@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Profil Saya</h1>
    <a href="{{ route('profile.edit') }}" class="btn btn-primary">Ubah profil</a>
</div>


<dl class="row">
    <dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $user->name }}</dd>
    <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $user->email }}</dd>
    <dt class="col-sm-3">Peran</dt><dd class="col-sm-9">{{ ucfirst($user->role) }}</dd>
    @if ($member)
        <dt class="col-sm-3">Kode anggota</dt><dd class="col-sm-9">{{ $member->member_code }}</dd>
        <dt class="col-sm-3">Telepon</dt><dd class="col-sm-9">{{ $member->phone ?: '-' }}</dd>
        <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $member->address ?: '-' }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $member->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</dd>
    @endif
</dl>
@endsection
