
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
                                @case('chohoantien')
                                    Đang chờ hoàn tiền
                                    @break
                                @case('hoantien')
                                    Đã hoàn tiền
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

                    <div class="thaotacdonhang">
                        <h3>Thao tác</h3>

                        <a href="{{ route('donhang.chitiet', $don->id_donhang) }}"
                            class="nutxemchitiet">
                            <i class="fas fa-eye"></i>Xem chi tiết
                        </a>

                        @if ($don->trangthaidonhang == 'choxacnhan')
                            <button type="button"
                                class="nuthuydonhang"
                                data-id="{{ $don->id_donhang }}">
                                <i class="fas fa-times-circle"></i>
                                Hủy đơn hàng
                            </button>

                            <form action="{{ route('donhang.huy', $don->id_donhang) }}"
                                method="POST"
                                class="formhuydonhang"
                                id="formhuy{{ $don->id_donhang }}"
                                style="display: none;">
                                @csrf

                                <p>Vui lòng chọn lý do hủy đơn hàng:</p>

                                <select class="lydohuychon" required>
                                    <option value="">-- Chọn lý do --</option>
                                    <option value="Tôi muốn đổi sản phẩm khác.">Tôi muốn đổi sản phẩm khác.</option>
                                    <option value="Tôi đặt nhầm đơn hàng.">Tôi đặt nhầm đơn hàng.</option>
                                    <option value="Tôi không còn nhu cầu mua nữa.">Tôi không còn nhu cầu mua nữa.</option>
                                    <option value="Thời gian giao hàng quá lâu.">Thời gian giao hàng quá lâu.</option>
                                    <option value="khac">Lý do khác</option>
                                </select>

                                <textarea class="lydohuykhac"
                                    placeholder="Nhập lý do hủy đơn hàng..."
                                    maxlength="500"
                                    style="display: none;"></textarea>

                                <input type="hidden" name="lydohuy" class="lydohuy">

                                <button type="submit" class="nutxacnhanhuy">
                                    Xác nhận hủy
                                </button>

                                <button type="button"
                                    class="nutdonghuy"
                                    data-id="{{ $don->id_donhang }}">
                                    Đóng
                                </button>
                            </form>
                        @endif
                    </div>

                </div>

                <div class="thedonhangcuoi">
                    <span>Tổng thanh toán</span>
                    <strong>{{ number_format($don->tongtien, 0, ',', '.') }}đ</strong>
                </div>

            </div>
        @endforeach
        @if ($donhang->lastPage() > 1)
            <nav class="phantrang" aria-label="Phân trang đơn hàng">

                @if ($donhang->onFirstPage())
                    <span class="khonghoatdong">&laquo;</span>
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
                    <span class="khonghoatdong">&raquo;</span>
                @endif

            </nav>
        @endif
    @endif
</div>

<script>
    // Hiển thị form hủy đơn
    document.querySelectorAll('.nuthuydonhang').forEach(function(button) {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            document.getElementById('formhuy' + id).style.display = 'block';
        });
    });

    // Đóng form hủy đơn
    document.querySelectorAll('.nutdonghuy').forEach(function(button) {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            document.getElementById('formhuy' + id).style.display = 'none';
        });
    });

    // Xử lý lý do hủy
    document.querySelectorAll('.formhuydonhang').forEach(function(form) {
        const select = form.querySelector('.lydohuychon');
        const textarea = form.querySelector('.lydohuykhac');
        const input = form.querySelector('.lydohuy');

        select.addEventListener('change', function() {
            const laLyDoKhac = this.value === 'khac';

            textarea.style.display = laLyDoKhac ? 'block' : 'none';
            textarea.required = laLyDoKhac;

            if (!laLyDoKhac) {
                textarea.value = '';
            }
        });

        form.addEventListener('submit', function(e) {
            if (select.value === 'khac') {
                input.value = textarea.value.trim();
            } else {
                input.value = select.value;
            }

            if (!input.value) {
                e.preventDefault();
                alert('Vui lòng nhập lý do hủy đơn hàng.');
            }
        });
    });
</script>
@endsection
