import cabang from './cabang'
import voucher from './voucher'
import mitra from './mitra'
import pengguna from './pengguna'

const admin = {
    cabang: Object.assign(cabang, cabang),
    voucher: Object.assign(voucher, voucher),
    mitra: Object.assign(mitra, mitra),
    pengguna: Object.assign(pengguna, pengguna),
}

export default admin