@extends('bocuc.quantri')

@section('tieude', 'Quản lý đơn hàng - AquaMarket')
@section('tieudetrang', 'Quản lý đơn hàng')

@section('noidung')

<div class="quanlydonhangadmin">

    @if (session('thanhcong'))
        <div class="alert alert-success">{{ session('thanhcong') }}</div>
    @endif

    @if (session('loi'))
        <div class="alert alert-danger">{{ session('loi') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Tất cả đơn hàng</h3>
        <span>Tổng: {{ $donhang->total() }} đơn hàng</span>
    </div>

    @forelse ($donhang as $don)
        <div class="donhangadmin">

            <button type="button"
                class="nutmodonhangadmin"
                onclick="moDonHangAdmin('donhangadmin{{ $don->id_donhang }}', this)">

                <div>
                    <strong>Đơn hàng #{{ $don->id_donhang }}</strong>
                    <p>Khách hàng: {{ $don->nguoidung->hoten ?? 'Không xác định' }}</p>
                    <p>Ngày đặt: {{ $don->ngaytao }}</p>
                </div>

                <div class="thongtinngandonadmin">
                    <strong>{{ number_format($don->tongtien) }}đ</strong>

                    <span>
                        @switch($don->trangthaidonhang)
                            @case('choxacnhan') Chờ xác nhận @break
                            @case('daxacnhan') Đã xác nhận @break
                            @case('danggiao') Đang giao @break
                            @case('dagiao') Đã giao @break
                            @case('hoanthanh') Hoàn thành @break
                            @case('dahuy') Đã hủy @break
                            @default {{ $don->trangthaidonhang }}
                        @endswitch
                    </span>

                    <span class="muitenadmin">▼</span>
                </div>
            </button>

            <div class="chitietdonhangadmin" id="donhangadmin{{ $don->id_donhang }}" hidden>

                <div class="thongtinkhachadmin">
                    <h4>Thông tin khách hàng</h4>
                    <p>Người đặt: {{ $don->nguoidung->hoten ?? 'Không xác định' }}</p>
                    <p>Người nhận: {{ $don->hotennguoinhan }}</p>
                    <p>Số điện thoại: {{ $don->sodienthoai }}</p>
                    <p>Địa chỉ: {{ $don->diachinhanhang }}</p>
                </div>

                <div class="thongtinsanphamadmin">
                    <h4>Sản phẩm và nhà cung cấp</h4>

                    @foreach ($don->chitietdonhang as $chitiet)
                        <div class="sanphamadmin">
                            <p><strong>{{ $chitiet->tensanpham }}</strong></p>
                            <p>Nhà cung cấp:
                                {{ $chitiet->nhacungcap->tencuahang ?? 'Không xác định' }}
                            </p>
                            <p>Số lượng: {{ $chitiet->soluong }}</p>
                            <p>Đơn giá: {{ number_format($chitiet->gia) }}đ</p>
                            <p>Thành tiền: {{ number_format($chitiet->thanhtien) }}đ</p>
                        </div>
                    @endforeach
                </div>

                <div class="thongtingiaohangadmin">
                    <h4>Thông tin giao hàng từng nhà cung cấp</h4>

                    @forelse ($don->giaohang as $giaohang)
                        <div class="motogiaohangadmin">
                            <p>
                                <strong>Nhà cung cấp:</strong>
                                {{ $giaohang->nhacungcap->tencuahang ?? 'Không xác định' }}
                            </p>
                            <p>
                                <strong>Phí vận chuyển:</strong>
                                {{ number_format($giaohang->phivanchuyen) }}đ
                            </p>
                            <p>
                                <strong>Trạng thái giao hàng:</strong>
                                {{ $giaohang->trangthaigiaohang }}
                            </p>
                            <p>
                                <strong>Thu tiền COD:</strong>
                                {{ $giaohang->trangthaithutien === 'dathu' ? 'Đã thu' : 'Chưa thu' }}
                            </p>
                        </div>
                    @empty
                        <p>Chưa có thông tin giao hàng.</p>
                    @endforelse
                </div>

                <div class="thongtinthanhtoanadmin">
                    <h4>Thông tin thanh toán</h4>
                    <p>Phương thức:
                        {{ $don->phuongthucthanhtoan === 'cod' ? 'Thanh toán khi nhận hàng' : 'VNPay' }}
                    </p>
                    <p>Trạng thái thanh toán:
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
                            @case('chohoantien') 
                            Chờ hoàn tiền 
                            @break
                            @case('hoantien') 
                            Đã hoàn tiền thành công 
                            @break
                            @default {{ $don->trangthaithanhtoan }}
                        @endswitch
                    </p>
                    <p>Phí vận chuyển: {{ number_format($don->phivanchuyen) }}đ</p>
                    <p><strong>Tổng thanh toán: {{ number_format($don->tongtien) }}đ</strong></p>
                    @if ($don->trangthaithanhtoan === 'chohoantien')
                        <form action="{{ route('quantri.donhang.hoantien', $don->id_donhang) }}"
                            method="POST"
                            onsubmit="return confirm('Bạn đã thực hiện chuyển tiền hoàn lại cho khách hàng chưa?');">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                Hoàn tiền
                            </button>
                        </form>
                    @endif
                    @if ($don->magiaodich)
                        <p>Mã giao dịch: {{ $don->magiaodich }}</p>
                    @endif
                </div>

                @if ($don->trangthaidonhang === 'dahuy')
                    <div class="thongtinhuyadmin">
                        <h4>Thông tin hủy đơn</h4>
                        <p>Lý do: {{ $don->lydohuy ?? 'Không có' }}</p>
                        <p>Thời gian: {{ $don->ngayhuy ?? 'Không có' }}</p>
                    </div>
                @endif

            </div>
        </div>
    @empty
        <p>Chưa có đơn hàng nào.</p>
    @endforelse

    {{-- Phân trang đơn hàng --}}
    @if ($donhang->lastPage() > 1)
        <nav class="phantrang" aria-label="Phân trang đơn hàng">
            @if ($donhang->onFirstPage())
                <span class="disabled">&laquo;</span>
            @else
                <a href="{{ $donhang->previousPageUrl() }}">&laquo;</a>
            @endif

            @for ($i = 1; $i <= $donhang->lastPage(); $i++)
                @if ($i === $donhang->currentPage())
                    <span class="dangchon" aria-current="page">{{ $i }}</span>
                @else
                    <a href="{{ $donhang->url($i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if ($donhang->hasMorePages())
                <a href="{{ $donhang->nextPageUrl() }}">&raquo;</a>
            @else
                <span class="disabled">&raquo;</span>
            @endif
        </nav>
    @endif

</div>

<script>
    function moDonHangAdmin(id, nut) {
        const noiDung = document.getElementById(id);
        noiDung.hidden = !noiDung.hidden;
        nut.classList.toggle('dangmo', !noiDung.hidden);
    }
</script>

@endsection
