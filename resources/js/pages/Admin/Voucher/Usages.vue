<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import { Button } from '@/components/ui/button'
import { type BreadcrumbItem } from '@/types'
import { ChevronsLeft, ChevronsRight, Search, ArrowLeft } from 'lucide-vue-next'

const props = defineProps<{
  voucher: {
    id: number
    code: string
    name: string
    quota: number | null
    used_count: number
    branch?: string | null
  }
  usages: any
  summary: {
    total: number
    active: number
    released: number
    total_discount: number
  }
  filters: { status?: string; search?: string }
}>()

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? '')

function applyFilter() {
  router.get(
    `/admin/voucher/${props.voucher.id}/usages`,
    { search: search.value || undefined, status: status.value || undefined },
    { preserveState: true, replace: true },
  )
}

function rupiah(v: number) {
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(v ?? 0))
}

function tanggal(v: string | null) {
  if (!v) return '-'
  return new Date(v).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Voucher', href: '/admin/voucher' },
  { title: 'Riwayat Pemakaian', href: '#' },
]
</script>

<template>
  <Head :title="`Riwayat Voucher ${voucher.code}`" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="px-3 space-y-4 py-4">
      <!-- HEADER -->
      <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
          <div class="flex items-center gap-2">
            <Link href="/admin/voucher">
              <Button size="sm" variant="outline"><ArrowLeft class="size-4" /></Button>
            </Link>
            <h2 class="text-lg font-semibold">Riwayat Voucher {{ voucher.code }}</h2>
          </div>
          <p class="text-sm text-gray-500 mt-1">
            {{ voucher.name }} &middot; Cabang: {{ voucher.branch ?? 'Semua cabang' }}
          </p>
        </div>

        <div class="flex flex-wrap gap-2">
          <input
            v-model="search"
            @keyup.enter="applyFilter"
            placeholder="Cari order / pelanggan..."
            class="border rounded-md px-3 py-2 ps-9 text-sm w-full sm:w-64
                   bg-white text-gray-900 dark:bg-gray-800 dark:text-gray-100 dark:border-gray-700
                   focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <select
            v-model="status"
            @change="applyFilter"
            class="border rounded-md px-3 py-2 text-sm bg-white dark:bg-gray-800 dark:border-gray-700"
          >
            <option value="">Semua status</option>
            <option value="active">Masih terpasang</option>
            <option value="released">Sudah dilepas</option>
          </select>
        </div>
      </div>

      <!-- SUMMARY -->
      <div class="grid gap-3 sm:grid-cols-4">
        <div class="rounded-xl border p-4 bg-background">
          <p class="text-xs text-gray-500">Total pemakaian</p>
          <p class="text-2xl font-bold">{{ summary.total }}</p>
          <p class="text-xs text-gray-500">Kuota: {{ voucher.used_count }} / {{ voucher.quota ?? '∞' }}</p>
        </div>
        <div class="rounded-xl border p-4 bg-background">
          <p class="text-xs text-gray-500">Masih terpasang</p>
          <p class="text-2xl font-bold text-green-600">{{ summary.active }}</p>
        </div>
        <div class="rounded-xl border p-4 bg-background">
          <p class="text-xs text-gray-500">Sudah dilepas</p>
          <p class="text-2xl font-bold text-red-600">{{ summary.released }}</p>
        </div>
        <div class="rounded-xl border p-4 bg-background">
          <p class="text-xs text-gray-500">Total potongan aktif</p>
          <p class="text-2xl font-bold">{{ rupiah(summary.total_discount) }}</p>
        </div>
      </div>

      <!-- TABLE -->
      <div class="bg-background rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-muted-foreground text-white">
            <tr>
              <th class="p-2 text-left">No.</th>
              <th class="p-2 text-left">Tanggal</th>
              <th class="p-2 text-left">Order</th>
              <th class="p-2 text-left">Pelanggan</th>
              <th class="p-2 text-left">Cabang</th>
              <th class="p-2 text-right">Subtotal</th>
              <th class="p-2 text-right">Potongan</th>
              <th class="p-2 text-left">Kasir</th>
              <th class="p-2 text-center">Status</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(u, i) in usages.data" :key="u.id" class="border-b">
              <td class="p-2">{{ usages.from + i }}</td>
              <td class="p-2 text-xs">{{ tanggal(u.created_at) }}</td>
              <td class="p-2">
                <Link v-if="u.order_id" :href="`/penjualan/${u.order_id}`" class="text-blue-600 hover:underline">
                  {{ u.order_code ?? u.order?.code ?? '-' }}
                </Link>
                <span v-else class="text-gray-400">{{ u.order_code ?? '-' }}</span>
              </td>
              <td class="p-2">{{ u.user?.name ?? u.user_alias ?? '-' }}</td>
              <td class="p-2">{{ u.branch?.name ?? '-' }}</td>
              <td class="p-2 text-right">{{ rupiah(u.sub_total) }}</td>
              <td class="p-2 text-right font-semibold">{{ rupiah(u.discount_amount) }}</td>
              <td class="p-2">{{ u.user_cre?.name ?? '-' }}</td>
              <td class="p-2 text-center">
                <span v-if="!u.released_at" class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-700">
                  Terpasang
                </span>
                <span v-else class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-700" :title="u.released_reason ?? ''">
                  Dilepas
                </span>
              </td>
            </tr>

            <tr v-if="usages.data.length === 0">
              <td colspan="9" class="text-center py-8 text-gray-500">
                Voucher ini belum dipakai di pesanan mana pun.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <div v-if="usages.links" class="flex justify-center mt-4">
        <nav class="flex items-center gap-1 text-sm overflow-x-auto whitespace-nowrap px-2 pb-3">
          <Link
            v-if="usages.links[1]?.url"
            :href="usages.links[1].url"
            preserve-scroll
            preserve-state
            class="px-3 py-1 rounded bg-muted hover:text-blue-500"
          >
            <ChevronsLeft class="w-4 h-4" />
          </Link>

          <template v-for="(link, i) in usages.links.filter((l: any) => /^\d+$/.test(l.label))" :key="i">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              preserve-state
              class="px-3 py-1 rounded bg-muted hover:text-blue-500"
              :class="{ 'bg-primary text-primary-foreground font-semibold': link.active }"
            >
              {{ link.label }}
            </Link>
            <span v-else class="px-3 py-1 rounded opacity-50">{{ link.label }}</span>
          </template>

          <Link
            v-if="usages.links[usages.links.length - 2]?.url"
            :href="usages.links[usages.links.length - 2].url"
            preserve-scroll
            preserve-state
            class="px-3 py-1 rounded bg-muted hover:text-blue-500"
          >
            <ChevronsRight class="w-4 h-4" />
          </Link>
        </nav>
      </div>
    </div>
  </AppLayout>
</template>
