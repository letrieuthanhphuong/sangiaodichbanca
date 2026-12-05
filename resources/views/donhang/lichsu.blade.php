@extends('bocuc.khung')

@section('tieude', 'Lịch sử đơn hàng - AquaMarket')

@section('noidung')
<div class="tieudedonhang">
    <h1>Lịch sử đơn hàng</h1>
    <p>Theo dõi các đơn hàng bạn đã đặt tại AquaMarket.</p>
</div>

<div class="lichsudonhang">
    @if ($donhang->isEmpty())
        <div class="lichsudonhangtrong">
            <i class="fas fa-box-open"></i>
            <h3>Bạn chưa có đơn hàng nào</h3>
            <p>Hãy khám phá các sản phẩm cá cảnh tại AquaMarket nhé!</p>
            <a href="{{ route('sanpham.danhsach') }}" class="nutcam">
                Tiếp tục mua sắm
            </a>
        </div>
    @else
        @foreach ($donhang as $don)
            <div class="thedonhang">

                <div class="thedonhangdau">
                    <strong>Đơn hàng #{{ $don->id_donhang }}</strong>
                    <span>{{ $don->ngaytao }}</span>
                </div>

                <div class="thedonhangnoidung">

                    {{-- Cột 1: Thông tin người nhận --}}
                    <div class="thongtinnguoinhan">
                        <h3>Thông tin người nhận</h3>

                        <p>Họ tên:
                            <strong>{{ $don->hotennguoinhan }}</strong>
                        </p>

                        <p>Số điện thoại:
                            <strong>{{ $don->sodienthoai }}</strong>
                        </p>

                        <p>Địa chỉ:
                            {{ $don->diachinhanhang }}
                        </p>
                    </div>

                    {{-- Cột 2: Trạng thái đơn hàng --}}
                    <div class="thongtindonhang">
                        <h3>Thông tin đơn hàng</h3>

                        <p>Trạng thái đơn hàng:</p>
                        <strong class="trangthaidonhang">
                            @switch($don->trangthaidonhang)
                                @case('choxacnhan')
                                    Chờ xác nhận
                                    @break
                                @case('daxacnhan')
                                    Đã xác nhận
                                    @break
                                @case('danggiao')
                                    Đang giao hàng
                                    @break
                                @case('hoanthanh')
                                    Hoàn thành
                                    @break
                                @case('dahuy')
                                    Đã hủy
                                    @break
                                @default
                                    {{ $don->trangthaidonhang }}
                            @endswitch
                        </strong>

                        <p>Trạng thái thanh toán:</p>
                        <strong class="trangthaithanhtoan">
                            @switch($don->trangthaithanhtoan)
                                @case('chuathanhtoan')
                                    Chưa thanh toán
                                    @break
                                @case('dathanhtoan')
                                    Đã thanh toán
                                    @break
                                @case('thatbai')
                                    Thanh toán thất bại
                                    @break
                                @default
                                    {{ $don->trangthaithanhtoan }}
                            @endswitch
                        </strong>

                        <p>Phương thức thanh toán:</p>
                        <strong>
                            {{ $don->phuongthucthanhtoan == 'cod'
                                ? 'Thanh toán khi nhận hàng'
                                : 'VNPay' }}
                        </strong>
                    </div>

                    {{-- Cột 3: Các nút thao tác --}}
                    <div class="thaotacdonhang">
                        <h3>Thao tác</h3>

                        <a href="{{ route('donhang.chitiet', $don->id_donhang) }}"
                            class="nutxemchitiet">
                            <i class="fas fa-eye"></i>Xem chi tiết
                        </a>

                        @if ($don->trangthaidonhang == 'choxacnhan')
                            <button type="button" class="nuthuydonhang">
                                <i class="fas fa-times-circle"></i>
                                Hủy đơn hàng
                            </button>
                        @endif
                    </div>

                </div>

                <div class="thedonhangcuoi">
                    <span>Tổng thanh toán</span>
                    <strong>{{ number_format($don->tongtien, 0, ',', '.') }}đ</strong>
                </div>

            </div>
        @endforeach
    @endif
</div>
@endsection