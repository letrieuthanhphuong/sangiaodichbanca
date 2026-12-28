
@extends('bocuc.quantri')

@section('tieude', 'Quản lý tài khoản - Quản trị')
@section('tieudetrang', 'Quản lý tài khoản')

@section('noidung')
@php
    $cacVaiTro = [
        'tatca' => 'Tất cả',
        'khachhang' => 'Khách hàng',
        'nhacungcap' => 'Nhà cung cấp',
    ];
@endphp

<div class="thanhtab">
    @foreach ($cacVaiTro as $ma => $nhan)
        <a href="{{ route('quantri.taikhoan', [
            'vaitro' => $ma,
            'trangthai' => $trangthai
        ]) }}"
           class="{{ $vaitro === $ma ? 'dangchon' : '' }}">
            {{ $nhan }}
            <span class="sotab">{{ $thongke[$ma] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<div class="thanhtab">
    @php
        $cacTrangThai = [
            'tatca' => 'Tất cả trạng thái',
            'hoatdong' => 'Đang hoạt động',
            'khoa' => 'Đã khóa',
        ];
    @endphp

    @foreach ($cacTrangThai as $ma => $nhan)
        <a href="{{ route('quantri.taikhoan', [
            'vaitro' => $vaitro,
            'trangthai' => $ma
        ]) }}"
           class="{{ $trangthai === $ma ? 'dangchon' : '' }}">
            {{ $nhan }}
        </a>
    @endforeach
</div>

@if ($danhsach->isEmpty())
    <div class="trongduyet">
        <i class="fas fa-users"></i>
        <p>Không tìm thấy tài khoản nào.</p>
    </div>
@else
    <div class="danhsachduyet">
        @foreach ($danhsach as $nguoidung)
            <article class="theduyet">
                <div class="chucaiduyet">
                    {{ mb_strtoupper(mb_substr($nguoidung->hoten ?: 'U', 0, 1)) }}
                </div>

                <div class="thongtinduyet">
                    <div class="dongphu">
                        Tài khoản #{{ $nguoidung->id_nguoidung }}
                        · {{ $nguoidung->ngaytao?->format('d/m/Y H:i') }}
                    </div>

                    <h3>{{ $nguoidung->hoten ?: 'Chưa cập nhật họ tên' }}</h3>

                    <div class="nhomnhan">
                        <span class="nhanphu">
                            <i class="fas fa-envelope"></i>
                            {{ $nguoidung->email ?: 'Chưa có email' }}
                        </span>

                        <span class="nhanphu">
                            <i class="fas fa-phone"></i>
                            {{ $nguoidung->sodienthoai ?: 'Chưa có số điện thoại' }}
                        </span>
                    </div>

                    <div class="nhomnhan mt-2">
                        <span class="nhanphu">
                            {{ $nguoidung->vaitro === 'nhacungcap'
                                ? 'Nhà cung cấp'
                                : 'Khách hàng' }}
                        </span>

                        @if ($nguoidung->trangthai === 'hoatdong')
                            <span class="nhantrangthai daduyet">
                                Đang hoạt động
                            </span>
                        @else
                            <span class="nhantrangthai tuchoi">
                                Đã khóa
                            </span>
                        @endif
                    </div>
                </div>

                <div class="hanhdongduyet">
                    <form method="POST"
                          action="{{ route('quantri.taikhoan.trangthai', $nguoidung->id_nguoidung) }}"
                          data-xacnhan-tieude="{{ $nguoidung->trangthai === 'hoatdong' ? 'Khóa tài khoản này?' : 'Mở khóa tài khoản này?' }}"
                          data-xacnhan-noidung="Bạn có chắc muốn {{ $nguoidung->trangthai === 'hoatdong' ? 'khóa' : 'mở khóa' }} tài khoản {{ $nguoidung->hoten }}?"
                          data-xacnhan-nut="{{ $nguoidung->trangthai === 'hoatdong' ? 'Khóa tài khoản' : 'Mở khóa' }}">
                        @csrf

                        @if ($nguoidung->trangthai === 'hoatdong')
                            <button type="submit" class="nuttuchoi">
                                <i class="fas fa-lock"></i> Khóa tài khoản
                            </button>
                        @else
                            <button type="submit" class="nutduyet">
                                <i class="fas fa-lock-open"></i> Mở khóa
                            </button>
                        @endif
                    </form>
                </div>
            </article>
        @endforeach
    </div>

    @if ($danhsach->lastPage() > 1)
        <nav class="phantrang" aria-label="Phân trang tài khoản">
            @if (! $danhsach->onFirstPage())
                <a href="{{ $danhsach->previousPageUrl() }}"
                   aria-label="Trang trước">&laquo;</a>
            @endif

            @for ($i = 1; $i <= $danhsach->lastPage(); $i++)
                @if ($i === $danhsach->currentPage())
                    <span class="dangchon" aria-current="page">{{ $i }}</span>
                @else
                    <a href="{{ $danhsach->url($i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if ($danhsach->hasMorePages())
                <a href="{{ $danhsach->nextPageUrl() }}"
                   aria-label="Trang sau">&raquo;</a>
            @endif
        </nav>
    @endif
@endif

@endsection
