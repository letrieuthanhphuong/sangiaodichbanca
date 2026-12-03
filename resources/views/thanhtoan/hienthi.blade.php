
@extends('bocuc.khung')

@section('tieude', 'Thanh toán - AquaMarket')

@section('noidung')
<div class="dausanpham">
    <h1>Thanh toán</h1>
</div>

<div class="trangthanhtoan">
    <form action="#" method="POST" id="formthanhtoan">
        @csrf

        <input type="hidden" name="vido" id="vido">
        <input type="hidden" name="kinhdo" id="kinhdo">

        {{-- Thông tin người nhận --}}
        <div class="thongtinnguoinhan">
            <h3><i class="fas fa-user"></i> Thông tin người nhận</h3>

            <div class="mb-3">
                <label for="hotennguoinhan">Họ và tên người nhận</label>
                <input type="text" name="hotennguoinhan" id="hotennguoinhan" value="{{ $nguoidung->hoten }}" required>
            </div>

            <div class="mb-3">
                <label for="sodienthoai">Số điện thoại</label>
                <input type="text" name="sodienthoai" id="sodienthoai" value="{{ $nguoidung->sodienthoai }}" required>
            </div>

            <div class="mb-0">
                <label for="diachinhanhang">Địa chỉ nhận hàng</label>
                <input type="text" name="diachinhanhang" id="diachinhanhang" required>
            </div>
        </div>

        {{-- Danh sách sản phẩm theo cửa hàng --}}
        @foreach ($theocuahang as $idNhacungcap => $cacdong)
            <div class="sanphamthanhtoan">
                <div class="tieudecuahangthanhtoan">
                    <i class="fas fa-store"></i>
                    {{ $cacdong->first()->sanpham->nhacungcap->tencuahang }}
                </div>

                @foreach ($cacdong as $d)
                    @php
                        $sp = $d->sanpham;
                        $duongdan = $sp->hinhanh->first()?->duongdan;
                        $coanh = $duongdan && file_exists(public_path($duongdan));
                    @endphp

                    <div class="dongthanhtoan">
                        <div class="anhthanhtoan">
                            @if ($coanh)
                                <img src="{{ asset($duongdan) }}" alt="{{ $sp->tensanpham }}">
                            @endif
                        </div>

                        <div class="thongtinsanphamthanhtoan">
                            <div class="tensanphamthanhtoan">
                                {{ $sp->tensanpham }}
                            </div>
                            <div class="giathanhtoan">
                                {{ number_format($sp->gia, 0, ',', '.') }}đ
                            </div>
                            <div class="text-white-50">
                                Số lượng: {{ $d->soluong }}
                            </div>
                        </div>

                        <div class="thanhtienmotasanpham">
                            {{ number_format($d->soluong * $sp->gia, 0, ',', '.') }}đ
                        </div>
                    </div>
                @endforeach

                <div class="chitietphiship">
                    <span>Tiền hàng</span>
                    <strong>
                        {{ number_format($cacdong->sum(fn ($d) => $d->soluong * $d->sanpham->gia), 0, ',', '.') }}đ
                    </strong>
                </div>

                <div class="chitietphiship">
                    <span>Phí vận chuyển</span>
                    <strong>
                        {{ number_format($phishipcuahang[$idNhacungcap]['phiship'], 0, ',', '.') }}đ
                    </strong>
                </div>
            </div>
        @endforeach

        {{-- Tổng thanh toán --}}
        <div class="tongthanhtoan">
            <div class="dongtongtien">
                <span>Tổng tiền hàng</span>
                <strong>{{ number_format($tongtien, 0, ',', '.') }}đ</strong>
            </div>

            <div class="dongtongtien">
                <span>Tổng phí vận chuyển</span>
                <strong>{{ number_format($tongPhiShip, 0, ',', '.') }}đ</strong>
            </div>

            <div class="dongtongtien cuoicung">
                <span>Tổng thanh toán</span>
                <strong>{{ number_format($tongthanhtoan, 0, ',', '.') }}đ</strong>
            </div>
        </div>

        <a href="{{ route('giohang.xem') }}" class="nutvien">
            <i class="fas fa-arrow-left"></i> Quay lại giỏ hàng
        </a>
    </form>
</div>
@endsection
