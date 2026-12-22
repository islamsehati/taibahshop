<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { 
  Search, 
  Printer, 
  Banknote, 
  ChevronsRight, 
  ChevronsLeft,
  ShoppingCart,
  Wallet,
  BadgeCheck,
  AlertCircle,
  Plus,
  PackageSearch,
  Check,
  Menu
} from 'lucide-vue-next';

import {
  ContextMenu,
  ContextMenuContent,
  ContextMenuItem,
  ContextMenuTrigger,
} from '@/components/ui/context-menu';

import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter
} from "@/components/ui/dialog";

import PaymentFormModal from '@/components/PaymentFormModal.vue';
import { ref, computed, watch, onUnmounted } from 'vue';
import { toast } from "vue-sonner";

import QrScannerModal from '@/components/QrScannerModal.vue';



function todayISO() {
  return toISODateLocal(new Date())
}
function toISODateLocal(d: Date) {
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

function minusDaysISO(days: number) {
  const d = new Date()
  d.setDate(d.getDate() - days)
  return toISODateLocal(d)
}

function monthRangeISO() {
  const now = new Date()

  const start = new Date(now.getFullYear(), now.getMonth(), 1)
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0)

  return {
    start: toISODateLocal(start),
    end: toISODateLocal(end),
  }
}
function yearRangeISO() {
  const now = new Date()

  const start = new Date(now.getFullYear(), 0, 1)   // 1 Jan
  const end = new Date(now.getFullYear(), 11, 31)   // 31 Des

  return {
    start: toISODateLocal(start),
    end: toISODateLocal(end),
  }
}

function setYearThis() {
  const y = yearRangeISO()
  startDate.value = y.start
  endDate.value = y.end
}
function setMonthThis() {
  const m = monthRangeISO()
  startDate.value = m.start
  endDate.value = m.end
}
function setWeekThis() {
  startDate.value = minusDaysISO(6)
  endDate.value = todayISO()
}
function setToday() {
  startDate.value = todayISO()
  endDate.value = todayISO()
}
function setYesterday() {
  startDate.value = minusDaysISO(1)
  endDate.value = minusDaysISO(1)
}



const page = usePage();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Penjualan', href: '/penjualan' },
];

watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
    if (flash?.info) toast(flash.info);
  },
  { deep: true, immediate: true }
);

// Props dari backend
const props = defineProps<{
  orders: any
  orderUnpaid: number
  filters: any
  summary: {
    total_order: number
    total_grand: number
    total_paid: number
    total_unpaid: number
  }
}>();

// =====================================================================
// FILTER PARAMETER (HARUS SATU KALI SAJA!)
// =====================================================================
const paymentStatus = ref(props.filters.payment_status ?? 'all');     // all | paid | unpaid
const orderStatus = ref(props.filters.order_status ?? ''); 
const searchQuery = ref(props.filters.search ?? '');
const startDate = ref(
  props.filters.start_date && props.filters.start_date !== ''
    ? props.filters.start_date
    : todayISO()
)

const endDate = ref(
  props.filters.end_date && props.filters.end_date !== ''
    ? props.filters.end_date
    : todayISO()
)



// Apply filter ke server (server-side filtering)
let initialized = false

watch(
  [paymentStatus, orderStatus, searchQuery, startDate, endDate],
  () => {
    if (!initialized) {
      initialized = true
      return
    }

    router.get(
      '/penjualan',
      {
        payment_status: paymentStatus.value,
        order_status: orderStatus.value,
        search: searchQuery.value,
        start_date: startDate.value,
        end_date: endDate.value,
        page: 1,
      },
      {
        preserveScroll: true,
        preserveState: true,
        replace: true,
      }
    )
  },
  { immediate: true } // ✅ DI SINI
)


// =====================================================================
// FORMAT WAKTU
// =====================================================================
function formatDateLocal(date = new Date()) {
  const pad = (n: number) => String(n).padStart(2, '0');

  return `${date.getFullYear()}-${pad(date.getMonth()+1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

// =====================================================================
// MODAL PAYMENT
// =====================================================================
const showPaymentModal = ref(false);
const paymentForm = ref({
  order_id: null as number | null,
  date: '',
  nominal_plus: '' as number | string,
  payment_method: '',
});

// Hitung sisa pembayaran
function calcSisa(order: any) {
  const total = Number(order?.grand_total ?? 0);
  const paid = Number(order?.paid_amount ?? 0);
  return Math.max(total - paid, 0);
}

function openLunaskan(order: any) {
  paymentForm.value = {
    order_id: order.id,
    date: formatDateLocal(),
    nominal_plus: calcSisa(order),
    payment_method: 'cash',
  };
  showPaymentModal.value = true;
}

function formatDateForLaravel(d: string) {
  if (!d) return new Date().toISOString().slice(0, 19).replace('T', ' ');
  if (d.includes('T')) return d.replace('T', ' ') + ':00';
  return d;
}

function savePayment(data: any) {
  const rawNominal = Number(data.nominal_plus ?? paymentForm.value.nominal_plus ?? 0);
  if (!Number.isFinite(rawNominal) || rawNominal < 0) {
    return alert('Nominal pembayaran tidak boleh negatif.');
  }

  const payload = {
    payment_method: String(data.payment_method || paymentForm.value.payment_method || '').trim(),
    nominal_plus: rawNominal,
    date: formatDateForLaravel(String(data.date ?? paymentForm.value.date ?? '')),
  };

  if (!payload.payment_method) return alert('Pilih metode pembayaran.');
  if (!payload.date) return alert('Tanggal pembayaran harus diisi.');

  const orderId = paymentForm.value.order_id;
  if (!orderId) return alert('Order ID tidak ditemukan.');

  router.post(`/penjualan/${orderId}/pembayaran`, payload, {
    preserveScroll: true,
    onSuccess: () => (showPaymentModal.value = false),
  });
}

function openPrint(id: number) {
  window.open(`/penjualan/${id}/print`, '_blank');
}

function updateOrderStatus(order: any, status: string) {
  router.put(
    `/penjualan/${order.id}/editinfo`,
    {
      date: order.date,        // wajib agar tidak null
      status: status,
      type: order.type,        // wajib agar tidak null
      notes: order.notes ?? '',
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        // optional: toast / alert
      },
    }
  );
}

// =====================================================================
// DELETE ORDER (HANYA CANCELED)
// =====================================================================
const showDeleteDialog = ref(false)
const selectedOrder = ref<any>(null)

function confirmDelete(order: any) {
  selectedOrder.value = order
  showDeleteDialog.value = true
}

function deleteOrder() {
  if (!selectedOrder.value) return

  router.delete(`/penjualan/${selectedOrder.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false
      selectedOrder.value = null
    },
  })
}

// =======================
// BULK LUNASKAN MODE
// =======================
const bulkMode = ref(false)
const bulkPaymentDate = ref(formatDateLocal())
const bulkPaymentMethod = ref('cash')

function bulkLunaskan(order: any) {
  const sisa = calcSisa(order)
  if (sisa <= 0) return

  if (!bulkPaymentMethod.value || !bulkPaymentDate.value) {
    alert('Tanggal & metode pembayaran wajib diisi')
    return
  }

  // 🔥 isi paymentForm seperti modal
  paymentForm.value = {
    order_id: order.id,
    date: bulkPaymentDate.value,
    nominal_plus: sisa,
    payment_method: bulkPaymentMethod.value,
  }

  // 🔥 langsung pakai logic existing
  savePayment(paymentForm.value)
}

// =======================
// PILIH KARTU (CENTANG)
// =======================
const selectMode = ref(false)
const showBulkMenu = ref(false)
const isBulkUpdating = ref(false)
const selectedIds = ref<number[]>([])
const selectedCount = computed(() => selectedIds.value.length)
const floatingRef = ref<HTMLElement | null>(null)

// Tombol pilih: nyalakan mode pilih dan buka menu, lalu tutup / buka menu
function toggleSelectMode() {
  if (isBulkUpdating.value) return
  if (!selectMode.value) {
    selectMode.value = true
    showBulkMenu.value = true
    return
  }
  showBulkMenu.value = !showBulkMenu.value
}

function exitSelectMode() {
  selectMode.value = false
  showBulkMenu.value = false
  clearSelection()
}

function isSelected(id: number) {
  return selectedIds.value.includes(id)
}

// Klik di mana saja pada kartu saat mode pilih = centang / batal centang
function onCardClick(e: MouseEvent, id: number) {
  if (!selectMode.value) return
  e.preventDefault()
  e.stopPropagation()
  if (!isBulkUpdating.value) toggleSelect(id)
}

function toggleSelect(id: number) {
  if (isSelected(id)) {
    selectedIds.value = selectedIds.value.filter((x) => x !== id)
  } else {
    selectedIds.value = [...selectedIds.value, id]
  }
}

function clearSelection() {
  selectedIds.value = []
}

const allSelected = computed(() => {
  const list = props.orders?.data ?? []
  return list.length > 0 && list.every((o: any) => isSelected(o.id))
})

function selectAll() {
  if (isBulkUpdating.value) return
  if (allSelected.value) {
    selectedIds.value = []
    return
  }
  selectedIds.value = (props.orders?.data ?? []).map((o: any) => o.id)
}

// Tutup menu saat klik di luar menu atau tekan Escape
function onOutsideClick(e: MouseEvent) {
  if (floatingRef.value && !floatingRef.value.contains(e.target as Node)) {
    showBulkMenu.value = false
  }
}

function onEscape(e: KeyboardEvent) {
  if (e.key === 'Escape') showBulkMenu.value = false
}

watch(showBulkMenu, (open) => {
  if (open) {
    document.addEventListener('click', onOutsideClick, true)
    document.addEventListener('keydown', onEscape)
  } else {
    document.removeEventListener('click', onOutsideClick, true)
    document.removeEventListener('keydown', onEscape)
  }
})

onUnmounted(() => {
  document.removeEventListener('click', onOutsideClick, true)
  document.removeEventListener('keydown', onEscape)
})

// Filter berubah -> reset pilihan
watch([paymentStatus, orderStatus, searchQuery, startDate, endDate], () => {
  clearSelection()
})

// Pindah halaman -> reset pilihan
watch(() => props.orders?.current_page, () => {
  clearSelection()
})

const statusOptions = [
  { value: 'new', label: 'Set: New', class: 'text-blue-600 hover:bg-blue-50 dark:hover:bg-gray-800' },
  { value: 'processing', label: 'Set: Processing', class: 'text-yellow-600 hover:bg-yellow-50 dark:hover:bg-gray-800' },
  { value: 'shipped', label: 'Set: Shipped', class: 'hover:bg-gray-100 dark:hover:bg-gray-800' },
  { value: 'delivered', label: 'Set: Delivered', class: 'text-green-600 hover:bg-green-50 dark:hover:bg-gray-800' },
  { value: 'canceled', label: 'Set: Canceled', class: 'text-red-600 hover:bg-red-50 dark:hover:bg-gray-800' },
]

// Ubah status semua kartu yang dipilih (berurutan)
function bulkUpdateStatus(status: string) {
  if (isBulkUpdating.value) return
  const targets = props.orders.data.filter((o: any) => isSelected(o.id))
  if (targets.length === 0) return

  isBulkUpdating.value = true

  const run = (i: number) => {
    if (i >= targets.length) {
      isBulkUpdating.value = false
      exitSelectMode()
      return
    }
    const order = targets[i]
    let ok = false
    router.put(
      `/penjualan/${order.id}/editinfo`,
      {
        date: order.date,
        status: status,
        type: order.type,
        notes: order.notes ?? '',
      },
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          ok = true
        },
        onFinish: () => {
          // Gagal / dibatalkan: hentikan antrean, pilihan tetap ada
          if (!ok) {
            isBulkUpdating.value = false
            return
          }
          run(i + 1)
        },
      }
    )
  }

  run(0)
}

// SCANNER MODE
const showQrScanner = ref(false);
 
function onQrScanned(code: string) {
  searchQuery.value = code;
  // Tidak perlu router.get manual — watcher searchQuery akan trigger otomatis
}


</script>

<template>
  <Head title="Penjualan" />

  <AppLayout :breadcrumbs="breadcrumbs">

    <div class="mt-4 block space-y-3 mb-2">

    <!-- SUMMARY -->
    <div class="px-3 mt-2">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3">

        <!-- Total Transaksi -->
        <div class="relative p-3 rounded-lg bg-white dark:bg-gray-900 border overflow-hidden">
          <ShoppingCart
            class="absolute right-2 top-1/2 -translate-y-1/2 size-12
                  text-gray-400 dark:text-gray-700 opacity-20 z-0"
          />
          <div class="relative z-10">
            <div class="text-xs text-gray-500">Total Transaksi</div>
            <div class="font-semibold text-lg">
              {{ props.summary.total_order }}
            </div>
          </div>
        </div>

        <!-- Total Tagihan -->
        <div class="relative p-3 rounded-lg bg-white dark:bg-gray-900 border overflow-hidden">
          <Wallet
            class="absolute right-2 top-1/2 -translate-y-1/2 size-12
                  text-blue-400 dark:text-blue-700 opacity-20 z-0"
          />
          <div class="relative z-10">
            <div class="text-xs text-gray-500">Total Tagihan</div>
            <div class="font-semibold text-lg">
              Rp{{ Number(props.summary.total_grand).toLocaleString() }}
            </div>
          </div>
        </div>

        <!-- Sudah Dibayar -->
        <div class="relative p-3 rounded-lg bg-white dark:bg-gray-900 border overflow-hidden">
          <BadgeCheck
            class="absolute right-2 top-1/2 -translate-y-1/2 size-12
                  text-green-500 dark:text-green-700 opacity-20 z-0"
          />
          <div class="relative z-10">
            <div class="text-xs text-gray-500">Sudah Dibayar</div>
            <div class="font-semibold text-lg text-green-600">
              Rp{{ Number(props.summary.total_paid).toLocaleString() }}
            </div>
          </div>
        </div>

        <!-- Sisa -->
        <div class="relative p-3 rounded-lg bg-white dark:bg-gray-900 border overflow-hidden">
          <AlertCircle
            class="absolute right-2 top-1/2 -translate-y-1/2 size-12
                  text-red-500 opacity-20 z-0"
          />
          <div class="relative z-10">
            <div class="text-xs text-gray-500">Sisa</div>
            <div class="font-semibold text-lg text-red-600">
              Rp{{ Number(props.summary.total_unpaid).toLocaleString() }}
            </div>
          </div>
        </div>

      </div>
    </div>


      <!-- DATE RANGE -->
      <div class="mx-3 mt-2 overflow-y-auto no-scrollbar">
        <div class="flex flex-nowrap gap-2 items-center">

          <!-- TOMBOL QR SCANNER -->
          <button
            @click="showQrScanner = true"
            class="flex-shrink-0 flex items-center justify-center size-9 rounded-lg
                  bg-blue-600 hover:bg-blue-700 active:scale-95
                  text-white shadow transition"
            title="Scan QR / Barcode"
          >
            <!-- QR Code Icon (inline SVG karena lucide tidak punya QrCode di semua versi) -->
            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none"
              stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7" rx="1"/>
              <rect x="14" y="3" width="7" height="7" rx="1"/>
              <rect x="3" y="14" width="7" height="7" rx="1"/>
              <path d="M14 14h1v1h-1z"/>
              <path d="M17 14h1v1h-1z"/>
              <path d="M14 17h1v1h-1z"/>
              <path d="M17 17h1v1h-1z"/>
              <path d="M20 14v1"/>
              <path d="M20 18v3"/>
              <path d="M14 20h3"/>
            </svg>
          </button>

        <!-- FILTER TABS -->
        <div class="p-1 space-x-1 font-medium bg-gray-200 dark:bg-gray-800 rounded-lg flex flex-nowrap text-nowrap">
          <button
            class="px-3 py-1 text-sm border rounded-md
                  border-transparent transition-colors"
            :class="paymentStatus === 'all' 
                    ? 'bg-white dark:bg-gray-500 text-gray-900 dark:text-white border-gray-400 dark:border-gray-600' 
                    : 'bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
            @click="paymentStatus = 'all'"
          >
            All
          </button>

          <button
            class="px-3 py-1 text-sm border rounded-md
                  border-transparent transition-colors"
            :class="paymentStatus === 'unpaid' 
                    ? 'bg-red-500 dark:bg-red-600 text-white border-red-600 dark:border-red-600' 
                    : 'bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
            @click="paymentStatus = 'unpaid'"
          >
            Unpaid ({{ orderUnpaid }})
          </button>

          <button
            class="px-3 py-1 text-sm border rounded-md
                  border-transparent transition-colors"
            :class="paymentStatus === 'paid' 
                    ? 'bg-white dark:bg-gray-500 text-gray-900 dark:text-white border-gray-400 dark:border-gray-600' 
                    : 'bg-gray-200 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
            @click="paymentStatus = 'paid'"
          >
            Paid
          </button>
        </div>

          <select
            v-model="orderStatus"
            class="px-3 py-1.5 text-sm border rounded-md
                  bg-white dark:bg-gray-800
                  text-gray-900 dark:text-gray-100
                  border-gray-300 dark:border-gray-700
                  focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            <option value="">Semua Status</option>
            <option value="new">New</option>
            <option value="processing">Processing</option>
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
            <option value="canceled">Canceled</option>
          </select>

          <!-- KEMARIN -->
            <button
              @click="setYesterday"
              class="ms-auto text-sm px-2 py-1 rounded-md bg-gray-200 dark:bg-gray-700 hover:bg-blue-300 dark:hover:bg-blue-500 text-nowrap"
            >
              Kemarin
            </button>

          <!-- HARI INI -->
          <button
            @click="setToday"
            class="ms-auto text-sm px-2 py-1 rounded-md bg-gray-200 dark:bg-gray-700 hover:bg-blue-300 dark:hover:bg-blue-500 text-nowrap"
          >
            Hari ini
          </button>

          <!-- PEKAN INI -->
          <button
            @click="setWeekThis"
            class="text-sm px-2 py-1 rounded-md bg-gray-200 dark:bg-gray-700 hover:bg-blue-300 dark:hover:bg-blue-500 text-nowrap"
          >
            Pekan ini
          </button>

          <!-- BULAN INI -->
          <button
            @click="setMonthThis"
            class="text-sm px-2 py-1 rounded-md bg-gray-200 dark:bg-gray-700 hover:bg-blue-300 dark:hover:bg-blue-500 text-nowrap"
          >
            Bulan ini
          </button>

          <!-- TAHUN INI -->
          <button
            @click="setYearThis"
            class="text-sm px-2 py-1 rounded-md bg-gray-200 dark:bg-gray-700 hover:bg-blue-300 dark:hover:bg-blue-500 text-nowrap"
          >
            Tahun ini
          </button>


          <!-- INPUT MANUAL -->
          <div class="flex items-center gap-1">
            <span class="text-sm text-white">Dari</span>
            <input
              type="date"
              v-model="startDate"
              class="border rounded-md px-2 py-1 text-sm
                    bg-white dark:bg-gray-800
                    text-gray-900 dark:text-gray-100
                    dark:border-gray-700"
            />
          </div>

          <div class="flex items-center gap-1">
            <span class="text-sm text-white">Sampai</span>
            <input
              type="date"
              v-model="endDate"
              class="border rounded-md px-2 py-1 text-sm
                    bg-white dark:bg-gray-800
                    text-gray-900 dark:text-gray-100
                    dark:border-gray-700"
            />
          </div>

        </div>
      </div>  


      <div class="flex md:flex-nowrap items-end flex-wrap-reverse px-3 gap-3">

          <!-- SEARCH INPUT -->
          <div class="relative w-full">
            <label for="pencarian"><Search class="absolute left-3 top-2.5 size-5 text-gray-400" /></label>
            <input id="pencarian"
              v-model="searchQuery"
              placeholder="Cari nama customer / kode..."
                            class="w-full border rounded-md px-3 py-2 ps-10
                                bg-white text-gray-900
                                dark:bg-gray-800 dark:text-gray-100
                                dark:border-gray-700
                                focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>   

          <!-- BULK ACTION ACCORDION -->
          <div class="w-full border rounded-lg overflow-hidden">
            <button
              class="w-full flex justify-between items-center px-4 py-2.5 text-sm font-medium bg-gray-100 dark:bg-gray-800"
              @click="bulkMode = !bulkMode"
            >
              <span>Lunaskan Mode</span>
              <span
                class="text-xs px-2 py-0.5 rounded"
                :class="bulkMode ? 'bg-green-600 text-white' : 'bg-gray-400 text-white'"
              >
                {{ bulkMode ? 'AKTIF' : 'OFF' }}
              </span>
            </button>

            <div v-if="bulkMode" class="p-3 space-y-2 bg-white dark:bg-gray-900">
              <!-- Tanggal -->
              <div class="flex items-center gap-2">
                <label class="text-sm w-20">Tanggal</label>
                <input
                  type="datetime-local"
                  v-model="bulkPaymentDate"
                  class="border rounded-md px-2 py-1 text-sm w-full"
                />
              </div>

              <!-- Payment Method -->
              <div class="flex items-center gap-2">
                <label class="text-sm w-20">Metode</label>
                <select
                  v-model="bulkPaymentMethod"
                  class="border rounded-md px-2 py-1 text-sm w-full"
                >
                  <option value="cash">Cash</option>
                  <option value="main cash">Main Cash</option>
                  <option value="petty cash">Petty Cash</option>
                  <option value="bank">Bank</option>
                  <option value="ewallet">e-Wallet</option>
                  <option value="qris">QRIS</option>
                </select>
              </div>

              <p class="text-xs text-gray-500">
                Semua tombol <strong>Lunaskan</strong> akan menggunakan tanggal & metode ini.
              </p>
            </div>
          </div>

      </div>

    </div>

    <!-- ORDERS LIST -->
    <div class="p-3">
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <template v-for="o in props.orders.data" :key="o.id">
          <Link :href="`/penjualan/${o.id}`" class="block">
            <ContextMenu>
              <ContextMenuTrigger>
                <div
                  class="relative p-4 rounded-lg select-none hover:shadow-xl transition-all duration-500"
                  :class="[
                    Number(calcSisa(o)) > 0 ? 'bg-red-200 dark:bg-red-900' : 'bg-background',
                    { 'ring-2 ring-inset ring-blue-500': isSelected(o.id), 'cursor-pointer': selectMode },
                  ]"
                  @click.capture="onCardClick($event, o.id)"
                >
                  <!-- TANDA CENTANG (SUDUT KANAN ATAS, HANYA SAAT TERPILIH) -->
                  <div
                    v-if="selectMode && isSelected(o.id)"
                    aria-hidden="true"
                    class="pointer-events-none absolute top-0 right-0 z-20 flex items-center justify-center size-7
                          rounded-tr-lg rounded-bl-lg border-l border-b transition-colors
                          bg-blue-600 border-blue-600 text-white"
                  >
                    <Check class="size-4" />
                  </div>

                  <!-- BULK LUNASKAN BUTTON -->
                  <button
                    v-if="bulkMode && calcSisa(o) > 0"
                    @click.prevent.stop="bulkLunaskan(o)"
                    class="absolute -bottom-2 right-2 p-3 text-xs rounded-full
                          bg-green-600 hover:bg-green-700 text-white shadow"
                  >
                    <Check class="size-5"/>
                  </button>
                  <div
                    class="absolute z-10 -top-1 left-2 text-sm px-2 rounded-sm"
                    :class="{
                      'text-blue-600 dark:text-blue-400 bg-blue-200 dark:bg-blue-800': o.status === 'new',
                      'text-yellow-600 dark:text-yellow-400 bg-yellow-200 dark:bg-yellow-800': o.status === 'processing',
                      'text-gray-600 dark:text-gray-400 bg-gray-200 dark:bg-gray-800': o.status === 'shipped',
                      'text-green-600 dark:text-green-400 bg-green-200 dark:bg-green-800': o.status === 'delivered',
                      'text-red-600 dark:text-red-400 bg-red-200 dark:bg-red-800': o.status === 'canceled',
                    }"
                  >
                    Q{{ o.q }} • {{ o.status }}
                  </div>

                  <div class=" flex justify-between items-center">
                    <div class="truncate">
                      <div class="font-semibold">{{ o.code }}</div>
                      
                      <div v-if="o.user.id == 2 || o.user.id == 3 || o.user.id == 4" class="text-sm text-gray-500">
                        {{ `${o.user_alias}` }}
                      </div>
                      
                      <div v-else class="text-sm text-gray-500">
                        {{ o.user?.name || '~' }} {{ o.user_alias ? `an ${o.user_alias}` : '' }}
                      </div>
                    </div>
                    
                    <div class="text-end">
                      <div class="font-medium">Rp{{ Number(o.grand_total).toLocaleString() }}</div>
                      <div class="text-sm text-gray-500">Rp{{ Number(o.paid_amount).toLocaleString() }}</div>
                    </div>
                  </div>
                    
                  <div v-if="(o.type === 'delivery' || o.type === 'delivery_m') && o.delivery_to" class="mt-2 text-xs text-orange-600 dark:text-orange-400 truncate">
                    Kirim ke: <span class="font-semibold">{{ o.delivery_to }}</span>
                  </div>

                  <div class="bg-accent mt-2 py-1 px-2 rounded line-clamp-1">
                    <div class="font-sm text-gray-500">{{o.notes || '-'}}</div>
                  </div>

                  <div v-if="o.voucher_code" class="mt-1 text-xs">
                    <span class="px-2 py-0.5 rounded bg-green-100 text-green-700">
                      Voucher {{ o.voucher_code }} • -Rp{{ Number(o.voucher_discount).toLocaleString() }}
                    </span>
                  </div>
                </div>
              </ContextMenuTrigger>

              <ContextMenuContent>

                <ContextMenuItem @click="openLunaskan(o)"  v-if="o.change_amount < 0">
                  Lunaskan <Banknote class="size-4 ms-auto" />
                </ContextMenuItem>
                
                <ContextMenuItem @click="openPrint(o.id)">
                  Print <Printer class="size-4 ms-auto" />
                </ContextMenuItem>

                <div class="border-t my-1"></div>

                <ContextMenuItem
                  @click="updateOrderStatus(o, 'new')"
                >
                  Set: New
                </ContextMenuItem>

                <ContextMenuItem
                  @click="updateOrderStatus(o, 'processing')"
                >
                  Set: Processing
                </ContextMenuItem>

                <ContextMenuItem
                  @click="updateOrderStatus(o, 'shipped')"
                >
                  Set: Shipped
                </ContextMenuItem>

                <ContextMenuItem
                  @click="updateOrderStatus(o, 'delivered')"
                >
                  Set: Delivered
                </ContextMenuItem>

                <ContextMenuItem
                  class="text-red-600"
                  @click="updateOrderStatus(o, 'canceled')"
                >
                  Set: Canceled
                </ContextMenuItem>

                <div v-if="o.status === 'canceled'" class="border-t my-1"></div>

                <ContextMenuItem
                  v-if="o.status === 'canceled'"
                  class="text-red-600 focus:text-red-600"
                  @click.prevent="confirmDelete(o)"
                >
                  Hapus Total
                </ContextMenuItem>

              </ContextMenuContent>

            </ContextMenu>
          </Link>
        </template>
      </div>
      <div
        v-if="props.orders.data.length === 0"
        class="text-center text-gray-500 py-12 mx-auto"
      >
        <PackageSearch class="mb-2 size-8 opacity-40 mx-auto" />
        Tidak ada data transaksi
      </div>
    </div>

    <!-- PAGINATION -->
    <div
      class="flex justify-center mt-4"
      v-if="props.orders.links && props.orders.links.length > 3"
    >
      <nav
        class="flex items-center gap-1 text-sm overflow-x-auto whitespace-nowrap px-2
              scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-transparent pb-3"
      >

        <!-- FIRST PAGE -->
        <Link
          v-if="props.orders.links[1]?.url"
          :href="`${props.orders.links[1].url}&payment_status=${paymentStatus}&order_status=${orderStatus}&search=${searchQuery}&start_date=${startDate}&end_date=${endDate}`"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          <ChevronsLeft class="w-4 h-4" />
        </Link>

        <!-- NUMBER PAGES -->
        <template
          v-for="(link, i) in props.orders.links.filter(l => /^\d+$/.test(l.label))"
          :key="i"
        >
          <Link
            :href="link.url ? `${link.url}&payment_status=${paymentStatus}&order_status=${orderStatus}&search=${searchQuery}&start_date=${startDate}&end_date=${endDate}` : null"
            class="px-3 py-1 border rounded hover:bg-gray-100"
            :class="{
              'bg-gray-200 font-semibold dark:text-black': link.active,
              'opacity-50 pointer-events-none': !link.url
            }"
          >
            {{ link.label }}
          </Link>
        </template>

        <!-- LAST PAGE -->
        <Link
          v-if="props.orders.links[props.orders.links.length - 2]?.url"
          :href="`${props.orders.links[props.orders.links.length - 2].url}&payment_status=${paymentStatus}&order_status=${orderStatus}&search=${searchQuery}&start_date=${startDate}&end_date=${endDate}`"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          <ChevronsRight class="w-4 h-4" />
        </Link>

      </nav>
    </div>   

    <!-- FLOATING BUTTONS -->
    <div class="pb-24">
      <div ref="floatingRef" class="fixed bottom-6 right-6 z-50 flex flex-col items-center gap-2">

        <!-- MENU UBAH STATUS -->
        <div
          v-if="showBulkMenu"
          class="absolute bottom-full right-0 mb-2 w-48 rounded-lg shadow-xl
                bg-white dark:bg-gray-900 border overflow-hidden"
        >
          <div
            v-if="isBulkUpdating || selectedCount > 0"
            class="px-3 py-2 text-xs font-medium border-b text-gray-500"
          >
            {{ isBulkUpdating ? 'Menyimpan...' : `${selectedCount} kartu dipilih` }}
          </div>

          <button
            type="button"
            @click="selectAll"
            :disabled="isBulkUpdating || props.orders.data.length === 0"
            class="w-full text-left px-3 py-2 text-sm font-medium hover:bg-blue-50 dark:hover:bg-gray-800 text-blue-600 border-b disabled:opacity-40 disabled:cursor-not-allowed"
          >
            {{ allSelected ? 'Batalkan semua' : 'Pilih semua' }}
          </button>

          <button
            v-for="s in statusOptions"
            :key="s.value"
            type="button"
            @click="bulkUpdateStatus(s.value)"
            :disabled="selectedCount === 0 || isBulkUpdating"
            class="w-full text-left px-3 py-2 text-sm disabled:opacity-40 disabled:cursor-not-allowed"
            :class="s.class"
          >
            {{ s.label }}
          </button>

          <div class="border-t"></div>

          <button
            type="button"
            @click="exitSelectMode"
            :disabled="isBulkUpdating"
            class="w-full text-left px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            Selesai pilih
          </button>
        </div>

        <!-- TOMBOL PILIH (KECIL, DI ATAS TOMBOL PLUS) -->
        <button
          type="button"
          @click="toggleSelectMode"
          :disabled="isBulkUpdating"
          :title="selectMode ? (showBulkMenu ? 'Tutup menu' : 'Ubah status') : 'Pilih kartu'"
          class="flex items-center justify-center size-9 rounded-full shadow-md
                active:scale-95 transition border-2 border-white
                focus:outline-none focus:ring-2 focus:ring-blue-400 disabled:opacity-60"
          :class="selectMode
            ? (showBulkMenu ? 'bg-blue-700 text-white hover:bg-blue-800' : 'bg-blue-600 text-white hover:bg-blue-700')
            : 'bg-white dark:bg-gray-800 text-blue-600 dark:text-blue-400 hover:bg-blue-50'"
        >
          <Menu v-if="selectMode" class="size-5" />
          <Check v-else class="size-5" />
        </button>

        <!-- CREATE -->
        <Link
          href="/penjualan/buat/baru"
        >
          <div
            class="
              flex items-center justify-center
              size-12
              rounded-full
              bg-blue-600
              text-white
              shadow-lg
              hover:bg-blue-700
              active:scale-95
              transition
              focus:outline-none
              focus:ring-2 focus:ring-blue-400 focus:ring-offset-2
            "
          >
            <Plus class="size-6" />
          </div>
        </Link>
      </div>
    </div>

    <PaymentFormModal
      v-model="showPaymentModal"
      :payment="paymentForm"
      @save="savePayment"
    />

    <Dialog v-model:open="showDeleteDialog">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Hapus Penjualan?</DialogTitle>
          <DialogDescription>
            Penjualan <strong>{{ selectedOrder?.code }}</strong> akan dihapus
            <span class="text-red-600 font-semibold">PERMANEN</span>.
            <br />
            Semua pembayaran & stok akan di-rollback.
            <br />
            Tindakan ini tidak bisa dibatalkan.
          </DialogDescription>
        </DialogHeader>

        <DialogFooter class="flex justify-end gap-2">
          <button
            class="px-4 py-2 rounded-md border"
            @click="showDeleteDialog = false"
          >
            Batal
          </button>

          <button
            class="px-4 py-2 rounded-md bg-red-600 text-white hover:bg-red-700"
            @click="deleteOrder"
          >
            Ya, Hapus
          </button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <QrScannerModal
      v-model="showQrScanner"
      @scanned="onQrScanned"
    />
   
  </AppLayout>
</template>

<style scoped>
/* sembunyikan scrollbar tapi tetap bisa scroll */
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

/* Firefox */
.no-scrollbar {
  -ms-overflow-style: none;  /* IE & Edge */
  scrollbar-width: none;     /* Firefox */
}
</style>
