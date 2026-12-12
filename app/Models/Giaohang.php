<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Giaohang extends Model
{
    protected $table = 'giaohang';

    protected $primaryKey = 'id_giaohang';

    public $timestamps = false;

    protected $fillable = [
        'id_donhang','id_nhacungcap','phivanchuyen','trangthaigiaohang','ngayxacnhan',
        'ngaygiaohang','ngaydagiao','lydohuy','ngayhuy','ghichu','trangthaithutien','ngaythutien','trangthaihoantien',
    ];

    public function donhang()
    {
        return $this->belongsTo(DonHang::class, 'id_donhang', 'id_donhang');
    }

    public function nhacungcap()
    {
        return $this->belongsTo(NhaCungCap::class, 'id_nhacungcap', 'id_nhacungcap');
    }
}