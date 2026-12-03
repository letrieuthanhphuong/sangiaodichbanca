<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietDonHang extends Model
{
    protected $table = 'chitietdonhang';
    protected $primaryKey = 'id_chitietdonhang';

    public $timestamps = false;

    protected $fillable = [
        'id_donhang',
        'id_sanpham',
        'id_nhacungcap',
        'tensanpham',
        'gia',
        'soluong',
        'thanhtien',
    ];

    // Chi tiết thuộc về một đơn hàng
    public function donhang()
    {
        return $this->belongsTo(DonHang::class, 'id_donhang', 'id_donhang');
    }

    // Chi tiết thuộc về một sản phẩm
    public function sanpham()
    {
        return $this->belongsTo(SanPham::class, 'id_sanpham', 'id_sanpham');
    }

    // Chi tiết thuộc về một nhà cung cấp
    public function nhacungcap()
    {
        return $this->belongsTo(NhaCungCap::class, 'id_nhacungcap', 'id_nhacungcap');
    }
}
