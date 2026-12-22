import OngkosKirimController from './OngkosKirimController'
import BranchAdminController from './BranchAdminController'
import VoucherAdminController from './VoucherAdminController'
import PartnerAdminController from './PartnerAdminController'
import UserAdminController from './UserAdminController'

const Admin = {
    OngkosKirimController: Object.assign(OngkosKirimController, OngkosKirimController),
    BranchAdminController: Object.assign(BranchAdminController, BranchAdminController),
    VoucherAdminController: Object.assign(VoucherAdminController, VoucherAdminController),
    PartnerAdminController: Object.assign(PartnerAdminController, PartnerAdminController),
    UserAdminController: Object.assign(UserAdminController, UserAdminController),
}

export default Admin