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
        <h3>Danh sách sản phẩm</h3>

        @foreach ($donhang->chitietdonhang as $chitiet)
            <div class="sanphamchitiet">
                <h4>{{ $chitiet->tensanpham }}</h4>
                <p>Đơn giá: {{ number_format($chitiet->gia, 0, ',', '.') }}đ</p>
                <p>Số lượng: {{ $chitiet->soluong }}</p>
                <strong>
                    Thành tiền:
                    {{ number_format($chitiet->thanhtien, 0, ',', '.') }}đ
                </strong>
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