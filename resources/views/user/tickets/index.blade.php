@extends('layouts.app')

@section('title', 'Tiket Pengaduan Saya')
@section('page-title', 'Tiket Saya')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div>
            <h2 style="font-size: 22px; font-weight: 700; color: var(--gray-900); margin-bottom: 4px;">
                <i class="fas fa-ticket-alt" style="color: var(--primary); margin-right: 8px;"></i>
                Riwayat Pengaduan & Layanan Anda
            </h2>
            <p style="color: var(--gray-500); font-size: 14px; margin: 0;">
                Pantau proses verifikasi, penanganan oleh staf, dan hasil penyelesaian tiket Anda.
            </p>
        </div>
        <a href="{{ route('user.tickets.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Buat Pengaduan Baru
        </a>
    </div>

    <!-- Filter Pencarian & Status -->
    @php
        $qStatus = is_scalar(request('status')) ? (string) request('status') : '';
        $qSearch = is_scalar(request('search')) ? (string) request('search') : '';
        $qCategoryId = is_scalar(request('category_id')) ? (string) request('category_id') : '';
        $keepQuery = array_filter(['search' => $qSearch, 'category_id' => $qCategoryId], fn ($v) => $v !== '');
    @endphp
    <div class="card" style="margin-bottom: 24px; padding: 16px 20px;">
        <form method="GET" action="{{ route('user.tickets.index') }}" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 14px;">
            @if($qStatus !== '')
                <input type="hidden" name="status" value="{{ $qStatus }}">
            @endif
            <div style="flex: 1; min-width: 220px; position: relative;">
                <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--gray-400);"></i>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    style="padding-left: 36px;"
                    placeholder="Cari nomor tiket (SIPALA-...), judul pengaduan, atau nama layanan..."
                    value="{{ $qSearch }}"
                >
            </div>
            @if(isset($categories) && $categories->isNotEmpty())
                <select name="category_id" class="form-control" style="width: auto; min-width: 190px;" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $qCategoryId === (string) $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="btn btn-primary btn-sm" style="height: 40px; padding: 0 16px;">
                <i class="fas fa-search"></i> Cari
            </button>
            @if($qSearch !== '' || $qStatus !== '' || $qCategoryId !== '')
                <a href="{{ route('user.tickets.index') }}" class="btn btn-outline btn-sm" style="height: 40px; display: inline-flex; align-items: center;">
                    <i class="fas fa-rotate-left"></i> Reset
                </a>
            @endif
        </form>

        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 12px; border-top: 1px solid var(--gray-200);">
            <span style="font-size: 13px; font-weight: 600; color: var(--gray-700);">Filter Status:</span>
            <a href="{{ route('user.tickets.index', $keepQuery) }}"
               class="btn btn-sm {{ $qStatus === '' ? 'btn-primary' : 'btn-outline' }}">
                Semua
            </a>
            @foreach($statuses as $st)
                <a href="{{ route('user.tickets.index', array_merge($keepQuery, ['status' => $st->name])) }}"
                   class="btn btn-sm {{ $qStatus === (string) $st->name ? 'btn-primary' : 'btn-outline' }}">
                    {{ $st->label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Tabel Tiket -->
    <div class="card">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 170px;">No. Tiket</th>
                        <th>Layanan Akademik</th>
                        <th>Judul Pengaduan</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Perkiraan Selesai (SLA)</th>
                        <th style="width: 110px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                    <tr>
                        <td>
                            <a href="{{ route('user.tickets.show', $ticket) }}" class="ticket-num">
                                {{ $ticket->ticket_number }}
                            </a>
                            <div style="font-size: 12px; color: var(--gray-400);">
                                {{ $ticket->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--gray-900);">{{ $ticket->service?->name ?? '-' }}</div>
                            <div style="font-size: 12px; color: var(--gray-500);">{{ $ticket->category?->name ?? $ticket->service?->category?->name ?? '-' }}</div>
                        </td>
                        <td style="font-size: 14px; color: var(--gray-800);">
                            {{ $ticket->subject }}
                        </td>
                        <td style="text-align: center;">
                            @php
                                $badgeClass = match($ticket->status?->name) {
                                    'DIAJUKAN' => 'diajukan',
                                    'DIVERIFIKASI' => 'diverifikasi',
                                    'DIPROSES' => 'diproses',
                                    'SELESAI' => 'selesai',
                                    'DITOLAK' => 'ditolak',
                                    default => 'diajukan'
                                };
                            @endphp
                            <span class="badge-status {{ $badgeClass }}">
                                {{ $ticket->status?->label ?? '-' }}
                            </span>
                        </td>
                        <td style="text-align: center;">
                            @if($ticket->status?->name === 'SELESAI')
                                <span class="badge-status selesai"><i class="fas fa-check"></i> Selesai</span>
                            @elseif($ticket->status?->name === 'DITOLAK')
                                <span class="badge-status ditolak">Ditolak</span>
                            @else
                                <span style="font-size: 12px; font-weight: 600; color: var(--gray-700);">
                                    {{ $ticket->deadline ? $ticket->deadline->translatedFormat('d M Y, H:i') : '—' }}
                                </span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <a href="{{ route('user.tickets.show', $ticket) }}" class="btn btn-sm btn-outline">
                                Detail <i class="fas fa-arrow-right" style="font-size: 12px;"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: var(--gray-400);">
                            <i class="fas fa-inbox" style="font-size: 36px; margin-bottom: 12px; display: block; opacity: 0.4;"></i>
                            @if(request()->filled('search') || request()->filled('status') || request()->filled('category_id'))
                                Tidak ada tiket yang sesuai dengan kriteria pencarian atau filter Anda.
                                <div style="margin-top: 14px;">
                                    <a href="{{ route('user.tickets.index') }}" class="btn btn-outline btn-sm">
                                        <i class="fas fa-rotate-left"></i> Tampilkan Semua Tiket
                                    </a>
                                </div>
                            @else
                                Anda belum pernah mengajukan tiket pengaduan.
                                <div style="margin-top: 14px;">
                                    <a href="{{ route('user.tickets.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Buat Pengaduan Sekarang
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tickets->hasPages())
        <div style="padding: 14px 20px; border-top: 1px solid var(--gray-200);">
            {{ $tickets->links() }}
        </div>
        @endif
    </div>
@endsection
