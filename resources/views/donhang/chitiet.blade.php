@extends('bocuc.khung')

@section('tieude', 'Chi tiết đơn hàng - AquaMarket')

@section('noidung')
<div class="tieudedonhang">
    <h1>Chi tiết đơn hàng #{{ $donhang->id_donhang }}</h1>
    <p>Thông tin các sản phẩm trong đơn hàng của bạn.</p>
</div>

<div class="chitietdonhang">
    <div class="khungchitietdonhang">
        <h3>Thông tin người nhận</h3>
        <p>Họ tên: <strong>{{ $donhang->hotennguoinhan }}</strong></p>
        <p>Số điện thoại: <strong>{{ $donhang->sodienthoai }}</strong></p>
        <p>Địa chỉ: {{ $donhang->diachinhanhang }}</p>
    </div>

    <div class="khungchitietdonhang">
        <h3>Trạng thái đơn hàng</h3>

        <p>Trạng thái:
            <strong>
                @switch($donhang->trangthaidonhang)
                    @case('choxacnhan')
                        Chờ xác nhận
                        @break
                    @case('daxacnhan')
                        Đã xác nhận
                        @break
                    @case('danggiao')
                        Đang giao hàng
                        @break
                    @case('dagiao')
                        Đã giao
                        @break
                    @case('hoanthanh')
                        Hoàn thành
                        @break
                    @case('dahuy')
                        Đã hủy
                        @break
                    @default
                        {{ $donhang->trangthaidonhang }}
                @endswitch
            </strong>
        </p>

        @if ($donhang->trangthaidonhang == 'dahuy')
            <p>Lý do hủy: <strong>{{ $donhang->lydohuy }}</strong></p>
            <p>Thời gian hủy: <strong>{{ $donhang->ngayhuy }}</strong></p>
        @endif
    </div>

    @if ($donhang->trangthaidonhang == 'dagiao')
        <form action="{{ route('donhang.xacnhannhanhang', $donhang->id_donhang) }}"
            method="POST">
            @csrf
            <button type="submit" class="nutxemchitiet">
                Xác nhận đã nhận hàng
            </button>
        </form>
    @endif

    <div class="khungchitietdonhang">
        <h3>Danh sách sản phẩm</h3>

        @foreach ($donhang->chitietdonhang as $chitiet)
        <div class="sanphamchitiet">

            @php
                $hinhanh = $chitiet->sanpham
                    ? $chitiet->sanpham->hinhanh->first()
                    : null;
            @endphp

            <div class="anhsanphamchitiet">
                @if ($hinhanh)
                    <img src="{{ asset($hinhanh->duongdan) }}"
                        alt="{{ $chitiet->tensanpham }}">
                @else
                    <span>Không có hình ảnh</span>
                @endif
            </div>

            <div class="thongtinsanphamchitiet">
                <h4>{{ $chitiet->tensanpham }}</h4>

                <p>Nhà cung cấp:
                    <strong>
                        {{ $chitiet->nhacungcap->tencuahang ?? 'Không xác định' }}
                    </strong>
                </p>

                <p>Đơn giá:
                    {{ number_format($chitiet->gia, 0, ',', '.') }}đ
                </p>

                <p>Số lượng: {{ $chitiet->soluong }}</p>

                <strong>
                    Thành tiền:
                    {{ number_format($chitiet->thanhtien, 0, ',', '.') }}đ
                </strong>
            </div>

        </div>
    @endforeach
    </div>

    <div class="khungchitietdonhang">
        <h3>Thông tin thanh toán</h3>
        <p>Phương thức:
            {{ $donhang->phuongthucthanhtoan == 'cod'
                ? 'Thanh toán khi nhận hàng'
                : 'VNPay' }}
        </p>
        <p>Phí vận chuyển:
            {{ number_format($donhang->phivanchuyen, 0, ',', '.') }}đ
        </p>
        <p>Tổng thanh toán:
            <strong class="tongtienchitiet">
                {{ number_format($donhang->tongtien, 0, ',', '.') }}đ
            </strong>
        </p>
    </div>

    <a href="{{ route('donhang.lichsu') }}" class="nutxemchitiet">
        <i class="fas fa-arrow-left"></i>
        Quay lại lịch sử đơn hàng
    </a>
</div>
@endsection