@php use App\Enums\UserRole; use App\Enums\UserStatus; @endphp
<x-layouts.app title="Pengguna" robots="noindex, nofollow">
<div class="mx-auto max-w-6xl"><x-admin-navigation class="mb-6"/><h1 class="text-2xl font-bold">Pengguna</h1>
<form class="mt-6 grid gap-4 border-y border-border py-5 sm:grid-cols-3" method="GET">
<div><x-ui.label for="q">Cari</x-ui.label><x-ui.input id="q" name="q" :value="$filters['q'] ?? ''"/></div>
<div><x-ui.label for="status">Status</x-ui.label><x-ui.select id="status" name="status"><option value="">Semua</option>@foreach(UserStatus::cases() as $status)<option value="{{$status->value}}" @selected(($filters['status']??null)===$status->value)>{{$status->value}}</option>@endforeach</x-ui.select></div>
<div><x-ui.label for="role">Role</x-ui.label><x-ui.select id="role" name="role"><option value="">Semua</option>@foreach(UserRole::cases() as $role)<option value="{{$role->value}}" @selected(($filters['role']??null)===$role->value)>{{$role->value}}</option>@endforeach</x-ui.select></div>
<div class="sm:col-span-3"><x-ui.button type="submit">Terapkan filter</x-ui.button></div></form>
<div class="mt-5 divide-y divide-border">@forelse($users as $user)<article class="grid gap-2 py-4 sm:grid-cols-[minmax(0,1fr)_auto]"><div><a class="break-words font-semibold" href="{{route('admin.users.show',$user)}}">{{$user->name}}</a><p class="text-sm text-muted">{{$user->role->value}} · {{$user->status->value}} @if($user->admin_level)· {{$user->admin_level->value}}@endif</p>@if($user->sellerProfile)<p class="text-sm">Penjual: {{$user->sellerProfile->display_name}} · {{$user->sellerProfile->operational_status->label()}}</p>@endif</div></article>@empty<p class="py-6 text-muted">Tidak ada pengguna.</p>@endforelse</div>
<div class="mt-6">{{$users->links()}}</div></div>
</x-layouts.app>
