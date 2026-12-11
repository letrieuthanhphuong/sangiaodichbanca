@extends('bocuc.quantri')

@section('tieude', 'Duyệt nhà cung cấp - Quản trị')
@section('tieudetrang', 'Duyệt nhà cung cấp')

@section('noidung')
@php
    $tab = ['choduyet' => 'Chờ duyệt', 'daduyet' => 'Đã duyệt', 'tuchoi' => 'Đã từ chối'];
@endphp


<div class="thanhtab">
    @foreach ($tab as $ma => $nhan)
        <a href="{{ route('quantri.nhacungcap', ['trangthai' => $ma]) }}" class="{{ $trangthai === $ma ? 'dangchon' : '' }}">
            {{ $nhan }} <span class="sotab">{{ $soluong[$ma] ?? 0 }}</span>
        </a>
    @endforeach
</div>

@if ($danhsach->isEmpty())
    <div class="trongduyet">
        <i class="fas fa-circle-check"></i>
        <p>{{ $trangthai === 'choduyet' ? 'Không có đơn nào đang chờ duyệt.' : 'Chưa có đơn nào ở mục này.' }}</p>
    </div>
@else
    <div class="danhsachduyet">
        @foreach ($danhsach as $don)
            <article class="theduyet theduyetcuahang">
                <div class="chucaiduyet">{{ mb_strtoupper(mb_substr($don->tencuahang, 0, 1)) }}</div>

                <div class="thongtinduyet">
                    <div class="dongphu">Gửi lúc {{ $don->ngaytao?->format('d/m/Y H:i') }}</div>
                    <h3>{{ $don->tencuahang }}</h3>

                    <div class="nhomnhan">
                        <span class="nhanphu"><i class="fas fa-user"></i> {{ $don->nguoidung->hoten ?? 'Chưa có tên' }}</span>
                        <span class="nhanphu"><i class="fas fa-phone"></i> {{ $don->sodienthoai }}</span>
                        @if ($don->nguoidung?->email)
                            <span class="nhanphu"><i class="fas fa-envelope"></i> {{ $don->nguoidung->email }}</span>
                        @endif
                    </div>

                    @if ($don->trangthaiduyet === 'daduyet')
                        <p class="dongphu mt-2 mb-0">Đã duyệt lúc {{ $don->ngayduyet?->format('d/m/Y H:i') }}</p>
                    @elseif ($don->trangthaiduyet === 'tuchoi')
                        <p class="lydoduyet"><i class="fas fa-circle-xmark"></i> {{ $don->lydotuchoi }}</p>
                    @endif
                </div>

                <div class="hanhdongduyet">
                    <button type="button" class="nutxemhoso"
                            onclick="moHoSoNhaCungCap('popup-hoso-{{ $don->id_nhacungcap }}')">
                        <i class="fas fa-eye"></i> Xem thông tin
                    </button>

                    @if ($don->trangthaiduyet === 'daduyet')
                        <span class="nhantrangthai daduyet">Đã duyệt</span>
                    @elseif ($don->trangthaiduyet === 'tuchoi')
                        <span class="nhantrangthai tuchoi">Từ chối</span>
                    @endif
                </div>
            </article>

            {{-- Popup chi tiết hồ sơ --}}
            <div class="nenhop nenpopuphoso"
                id="popup-hoso-{{ $don->id_nhacungcap }}"
                hidden
                onclick="if (event.target === this) dongHoSoNhaCungCap(this.id)">

                <div class="hoppopuphoso" role="dialog" aria-modal="true"
                    aria-labelledby="tieude-hoso-{{ $don->id_nhacungcap }}">
                    <div class="daupopuphoso">
                        <h3 id="tieude-hoso-{{ $don->id_nhacungcap }}">Thông tin nhà cung cấp</h3>
                    </div>

                    <div class="nhomthongtinhoso">
                    <h4>Thông tin cửa hàng</h4>

                    <div class="dongthongtinhoso">
                        <span>Tên cửa hàng</span>
                        <span>{{ $don->tencuahang }}</span>
                    </div>

                    <div class="dongthongtinhoso">
                        <span>Địa chỉ</span>
                        <span>{{ $don->diachi }}</span>
                    </div>

                    <div class="dongthongtinhoso">
                        <span>Số điện thoại cửa hàng</span>
                        <span>{{ $don->sodienthoai }}</span>
                    </div>

                    <div class="dongthongtinhoso">
                        <span>Mã số thuế</span>
                        <span>{{ $don->masothue ?: 'Không cung cấp' }}</span>
                    </div>

                    <div class="dongthongtinhoso">
                        <span>Mô tả</span>
                        <span>{{ $don->mota ?: 'Chưa có mô tả' }}</span>
                    </div>

                    <h4 class="mt-3">Hình ảnh cửa hàng</h4>

                    <div class="anhhoso-cuahang">
                        <div>
                            <p>Ảnh mặt tiền</p>

                            @if ($don->anhmatien)
                                <a href="{{ asset($don->anhmatien) }}" target="_blank">
                                    <img src="{{ asset($don->anhmatien) }}" alt="Ảnh mặt tiền cửa hàng">
                                </a>
                            @else
                                <span>Chưa cung cấp ảnh</span>
                            @endif
                        </div>

                        <div>
                            <p>Ảnh không gian</p>

                            @if ($don->anhkhonggian)
                                <a href="{{ asset($don->anhkhonggian) }}" target="_blank">
                                    <img src="{{ asset($don->anhkhonggian) }}" alt="Ảnh không gian cửa hàng">
                                </a>
                            @else
                                <span>Chưa cung cấp ảnh</span>
                            @endif
                        </div>
                    </div>
                </div>

                    <div class="nhomthongtinhoso">
                        <h4>Xác thực thông tin</h4>

                        <div class="dongthongtinhoso">
                            <span>Email đăng ký tài khoản</span>
                            <span class="nhantrangthaikiemtra">
                                Đã xác thực
                            </span>
                        </div>

                        <small class="ghichuxacthuc">
                            Email đã được xác thực bằng mã OTP trong quá trình đăng ký tài khoản.
                        </small>
                    </div>

                    <div class="nhomthongtinhoso">
                        <h4>Kết quả kiểm tra hồ sơ</h4>

                        @php
                            $ketqua = $don->kiemtrahoso;

                            $trangthaiKiemTra = [
                                'chuakiemtra' => 'Chưa kiểm tra',
                                'dat' => 'Đạt',
                                'khongdat' => 'Không đạt',
                            ];

                            $cacTieuChi = [
                                'email' => 'Email đăng ký',
                                'sodienthoai' => 'Số điện thoại',
                                'diachi' => 'Địa chỉ cửa hàng',
                                'hinhanh' => 'Hình ảnh cửa hàng',
                                'noidung' => 'Nội dung đăng ký',
                            ];
                        @endphp

                        @if ($don->trangthaiduyet === 'choduyet')
                            <form method="POST"
                                action="{{ route('quantri.nhacungcap.kiemtra', $don->id_nhacungcap) }}">
                                @csrf

                                @foreach ($cacTieuChi as $ma => $nhan)
                                    <div class="dongthongtinhoso">
                                        <label for="kiemtra-{{ $ma }}-{{ $don->id_nhacungcap }}">
                                            {{ $nhan }}
                                        </label>

                                        <select
                                            id="kiemtra-{{ $ma }}-{{ $don->id_nhacungcap }}"
                                            name="{{ $ma }}"
                                            class="form-select"
                                            required>

                                            @foreach ($trangthaiKiemTra as $giaTri => $ten)
                                                <option value="{{ $giaTri }}"
                                                    @selected(($ketqua?->$ma ?? 'chuakiemtra') === $giaTri)>
                                                    {{ $ten }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach

                                <button type="submit" class="nutduyet mt-3">
                                    <i class="fas fa-save"></i> Lưu kết quả kiểm tra
                                </button>
                            </form>
                        @else
                            @foreach ($cacTieuChi as $ma => $nhan)
                                <div class="dongthongtinhoso">
                                    <span>{{ $nhan }}</span>
                                    <span>
                                        {{ $trangthaiKiemTra[$ketqua?->$ma ?? 'chuakiemtra'] ?? 'Chưa kiểm tra' }}
                                    </span>
                                </div>
                            @endforeach
                        @endif
                    </div>


                    @if ($don->trangthaiduyet === 'choduyet')
                        <div class="hanhdongpopuphoso">
                            <button type="button" class="nuttuchoi"
                                    data-url="{{ route('quantri.nhacungcap.tuchoi', $don->id_nhacungcap) }}"
                                    data-ten="{{ $don->tencuahang }}"
                                    onclick="moTuChoi(this)">
                                <i class="fas fa-xmark"></i> Từ chối
                            </button>

                            <form method="POST" action="{{ route('quantri.nhacungcap.duyet', $don->id_nhacungcap) }}"
                                  data-xacnhan-tieude="Duyệt nhà cung cấp này?"
                                  data-xacnhan-noidung="“{{ $don->tencuahang }}” sẽ được đăng bán sản phẩm trên sàn."
                                  data-xacnhan-nut="Duyệt">
                                @csrf
                                <button type="submit" class="nutduyet">
                                    <i class="fas fa-check"></i> Duyệt hồ sơ
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

@include('phanmenu.hoptuchoi', ['lydomau' => [
    'Thông tin cửa hàng chưa rõ ràng',
    'Số điện thoại hoặc địa chỉ không hợp lệ',
    'Thông tin đăng ký không chính xác',
]])
<input type="hidden" id="idpopuphoso" value="{{ session('popuphoso') }}">
<script>
    function moHoSoNhaCungCap(id) {
    const popup = document.getElementById(id);

    if (popup) {
        popup.hidden = false;
        document.body.style.overflow = 'hidden';
    }
    }

    // Tự mở lại popup sau khi lưu kết quả kiểm tra
    document.addEventListener('DOMContentLoaded', function () {
        const idNhaCungCap = document.getElementById('idpopuphoso');

        if (idNhaCungCap && idNhaCungCap.value) {
            moHoSoNhaCungCap('popup-hoso-' + idNhaCungCap.value);
        }
    });

    function dongHoSoNhaCungCap(id) {
        const popup = document.getElementById(id);

        if (popup) {
            popup.hidden = true;
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.nenpopuphoso:not([hidden])').forEach(function (popup) {
                popup.hidden = true;
            });

            document.body.style.overflow = '';
        }
    });
</script>
@endsection
