@extends('bocuc.nhacungcap')

@section('tieude', 'Quản lý đơn hàng - Kênh người bán')
@section('tieudetrang', 'Quản lý đơn hàng')

@section('noidung')
    <div class="quanlydonhangncc">
        @if (session('thanhcong'))
        <div class="alert alert-success">
            {{ session('thanhcong') }}
        </div>
    @endif

    @if (session('loi'))
        <div class="alert alert-danger">
            {{ session('loi') }}
        </div>
    @endif
    @forelse ($donhang as $don)
        @php
            $idNhaCungCap = Auth::user()->nhacungcap->id_nhacungcap;

            $giaohang = $don->giaohang->firstWhere('id_nhacungcap', $idNhaCungCap);

            $duocphepgiao = $don->phuongthucthanhtoan === 'cod'
                || $don->trangthaithanhtoan === 'dathanhtoan';
        @endphp

        <div class="thedonhangncc" id="donhang-{{ $don->id_donhang }}">

            {{-- Phần đầu đơn hàng --}}
            <div class="dauthedonhangncc">
                <div>
                    <h3>Đơn hàng #{{ $don->id_donhang }}</h3>
                    <p>Ngày đặt: {{ $don->ngaytao }}</p>
                </div>

                @if ($don->trangthaidonhang === 'dahuy')
                    <span class="nhangiaohangncc dahuy">
                        Đã hủy
                    </span>
                @elseif ($giaohang)
                    <span class="nhangiaohangncc {{ $giaohang->trangthaigiaohang }}">
                        @switch($giaohang->trangthaigiaohang)
                            @case('choxacnhan')
                                Chờ xác nhận
                                @break
                            @case('daxacnhan')
                                Đã xác nhận
                                @break
                            @case('danggiao')
                                Đang giao
                                @break
                            @case('dagiao')
                                Đã giao
                                @break
                            @case('dahuy')
                                Đã hủy
                                @break
                            @default
                                {{ $giaohang->trangthaigiaohang }}
                        @endswitch
                    </span>
                @endif
            </div>

            {{-- Ba cột thông tin --}}
            <div class="noidungdonhangncc">

                <div class="cotdonhangncc">
                    <h4>Thông tin nhận hàng</h4>
                    <p><strong>Người nhận:</strong> {{ $don->hotennguoinhan }}</p>
                    <p><strong>Điện thoại:</strong> {{ $don->sodienthoai }}</p>
                    <p><strong>Địa chỉ:</strong> {{ $don->diachinhanhang }}</p>
                </div>

                <div class="cotdonhangncc">
                    <h4>Sản phẩm của cửa hàng</h4>

                    @foreach ($don->chitietdonhang as $chitiet)
                        <div class="motasanphamdonhangncc">
                            <p><strong>{{ $chitiet->tensanpham }}</strong></p>
                            <p>Số lượng: {{ $chitiet->soluong }}</p>
                            <p>Đơn giá: {{ number_format($chitiet->gia) }}đ</p>
                            <p>Thành tiền: {{ number_format($chitiet->thanhtien) }}đ</p>
                        </div>
                    @endforeach
                </div>

                <div class="cotdonhangncc">
                    <h4>Thông tin giao hàng</h4>

                    <p>
                        <strong>Phí vận chuyển:</strong>
                        {{ $giaohang ? number_format($giaohang->phivanchuyen) . 'đ' : 'Chưa có' }}
                    </p>

                    <p>
                        <strong>Thanh toán:</strong>
                        {{ strtoupper($don->phuongthucthanhtoan) }}
                    </p>

                   <p>
                        <strong>Trạng thái thanh toán:</strong>
                        @switch($don->trangthaithanhtoan)
                            @case('chuathanhtoan')
                                Chưa thanh toán
                                @break
                            @case('dathanhtoan')
                                Đã thanh toán
                                @break
                            @case('chohoantien')
                                Đang chờ hoàn tiền
                                @break
                            @case('hoantien')
                                Đã hoàn tiền
                                @break
                            @case('thatbai')
                                Thanh toán thất bại
                                @break
                        @endswitch
                    </p>

                    @if ($don->phuongthucthanhtoan === 'cod' && $giaohang)
                        <p>
                            <strong>Thu tiền COD:</strong>
                            {{ $giaohang->trangthaithutien === 'dathu' ? 'Đã thu tiền' : 'Chưa thu tiền' }}
                        </p>

                        @if ($giaohang->ngaythutien)
                            <p>
                                <strong>Ngày thu tiền:</strong>
                                {{ $giaohang->ngaythutien }}
                            </p>
                        @endif
                    @endif

                    @if ($giaohang)
                        <p>
                            <strong>Ngày xác nhận:</strong>
                            {{ $giaohang->ngayxacnhan ?? 'Chưa xác nhận' }}
                        </p>

                        <p>
                            <strong>Ngày giao:</strong>
                            {{ $giaohang->ngaygiaohang ?? 'Chưa giao' }}
                        </p>

                        <p>
                            <strong>Ngày đã giao:</strong>
                            {{ $giaohang->ngaydagiao ?? 'Chưa hoàn tất' }}
                        </p>
                    @else
                        <p>Chưa có thông tin giao hàng.</p>
                    @endif
                </div>

            </div>

            {{-- Khu vực nút thao tác --}}
            <div class="thaotacdonhangncc">
                @if ($giaohang &&$giaohang->trangthaigiaohang !== 'dahuy' &&$don->trangthaidonhang !== 'dahuy')
                    @if (!$duocphepgiao)
                        <span class="ghichuthaotacncc">
                            Đơn hàng chưa thanh toán, chưa thể xác nhận giao hàng.
                        </span>

                    @elseif ($giaohang->trangthaigiaohang === 'choxacnhan')
                        <form action="{{ route('nhacungcap.donhang.capnhatgiaohang', $don->id_donhang) }}" method="POST">
                            @csrf
                            <input type="hidden" name="trangthaigiaohang" value="daxacnhan">
                            <button type="submit" class="nutthaotacncc nutxacnhanncc">
                                Xác nhận đơn hàng
                            </button>
                        </form>

                    @elseif ($giaohang->trangthaigiaohang === 'daxacnhan')
                        <form action="{{ route('nhacungcap.donhang.capnhatgiaohang', $don->id_donhang) }}" method="POST">
                            @csrf
                            <input type="hidden" name="trangthaigiaohang" value="danggiao">
                            <button type="submit" class="nutthaotacncc nutgiaohangncc">
                                Bắt đầu giao
                            </button>
                        </form>

                            @elseif ($giaohang->trangthaigiaohang === 'danggiao')
                        <form action="{{ route('nhacungcap.donhang.capnhatgiaohang', $don->id_donhang) }}" method="POST">
                            @csrf
                            <input type="hidden" name="trangthaigiaohang" value="dagiao">
                            <button type="submit" class="nutthaotacncc nutdagiaoncc">
                                Xác nhận đã giao
                            </button>
                        </form>
                    @endif

                    {{-- Xác nhận thu tiền COD --}}
                    @if (
                        $don->phuongthucthanhtoan === 'cod' &&
                        $giaohang->trangthaigiaohang === 'dagiao'
                    )
                        @if ($giaohang->trangthaithutien !== 'dathu')
                            <form action="{{ route('nhacungcap.donhang.xacnhanthutien', $don->id_donhang) }}" method="POST">
                                @csrf
                                <button type="submit" class="nutthaotacncc nutxacnhanncc">
                                    Xác nhận đã thu tiền
                                </button>
                            </form>
                        @else
                            <span class="ghichuthaotacncc">
                                Đã thu tiền COD
                            </span>
                        @endif
                    @endif
                @endif
                {{-- Xác nhận hoàn tiền --}}
                @if (
                    $giaohang &&
                    $don->phuongthucthanhtoan === 'vnpay' &&
                    $don->trangthaidonhang === 'dahuy' &&
                    $don->trangthaithanhtoan === 'dathanhtoan'
                )
                @if ($giaohang->trangthaihoantien === 'chuaxacnhan')
                    <form action="{{ route('nhacungcap.donhang.xacnhanhoantien', $don->id_donhang) }}" method="POST">
                        @csrf
                        <button type="submit" class="nutthaotacncc nutxacnhanncc">
                            Xác nhận hoàn tiền
                        </button>
                    </form>
                @endif
                @endif
            </div>
        </div>
    @empty
        <p>Chưa có đơn hàng nào.</p>
    @endforelse

    </div>
    @if ($donhang->lastPage() > 1)
        <nav class="phantrang" aria-label="Phân trang">
            @for ($i = 1; $i <= $donhang->lastPage(); $i++)
                @if ($i === $donhang->currentPage())
                    <span class="dangchon" aria-current="page">{{ $i }}</span>
                @else
                    <a href="{{ $donhang->url($i) }}">{{ $i }}</a>
                @endif
            @endfor
        </nav>
    @endif
@endsection
