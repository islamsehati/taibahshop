import BranchAdminController from './BranchAdminController'
import VoucherAdminController from './VoucherAdminController'
import PartnerAdminController from './PartnerAdminController'
import UserAdminController from './UserAdminController'

const Admin = {
    BranchAdminController: Object.assign(BranchAdminController, BranchAdminController),
    VoucherAdminController: Object.assign(VoucherAdminController, VoucherAdminController),
    PartnerAdminController: Object.assign(PartnerAdminController, PartnerAdminController),
    UserAdminController: Object.assign(UserAdminController, UserAdminController),
}

export default Admin