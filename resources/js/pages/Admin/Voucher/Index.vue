<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { type BreadcrumbItem } from '@/types'
import {
  ChevronsLeft,
  ChevronsRight,
  EllipsisVertical,
  History,
  Pencil,
  Plus,
  Power,
  Search,
  Trash2,
} from 'lucide-vue-next'

const props = defineProps<{
  vouchers: any
  filters: { search?: string }
  activeBranch?: { id: number; name: string } | null
  canManageGlobal?: boolean
}>()

function canManage(v: any) {
  return props.canManageGlobal || !!v.branch_id
}

const search = ref(props.filters.search ?? '')

function doSearch() {
  router.get('/admin/voucher', { search: search.value }, { preserveState: true, replace: true })
}

function rupiah(v: number) {
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(v ?? 0))
}

function potongan(v: any) {
  return v.type === 'percent' ? `${Number(v.value)}%` : rupiah(v.value)
}

function toggle(v: any) {
  router.put(`/admin/voucher/${v.id}/toggle-active`, {}, { preserveScroll: true })
}

const showDeleteDialog = ref(false)
const selected = ref<any>(null)

function confirmDelete(v: any) {
  selected.value = v
  showDeleteDialog.value = true
}

function deleteVoucher() {
  if (!selected.value) return
  router.delete(`/admin/voucher/${selected.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false
      selected.value = null
    },
  })
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Voucher', href: '/admin/voucher' },
]
</script>

<template>
  <Head title="Voucher" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="px-3 space-y-4 py-4">
      <!-- HEADER -->
      <div class="flex flex-wrap justify-between items-center gap-3">
        <div class="text-sm text-gray-500">
          Cabang aktif:
          <span class="font-semibold text-gray-800 dark:text-gray-200">
            {{ activeBranch?.name ?? 'Semua cabang' }}
          </span>
        </div>

        <div class="flex flex-wrap gap-2 items-center">
          <div class="relative w-full sm:w-72">
            <label for="pencarian"><Search class="absolute left-3 top-2.5 size-5 text-gray-400" /></label>
            <input
              id="pencarian"
              v-model="search"
              @keyup.enter="doSearch"
              placeholder="Cari kode atau nama..."
              class="w-full border rounded-md px-3 py-2 ps-10
                     bg-white text-gray-900
                     dark:bg-gray-800 dark:text-gray-100
                     dark:border-gray-700
                     focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>

          <Link href="/admin/voucher/create">
            <Button><Plus class="size-5" /></Button>
          </Link>
        </div>
      </div>

      <!-- TABLE -->
      <div class="bg-background rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-muted-foreground text-white">
            <tr>
              <th class="p-2 text-left">No.</th>
              <th class="p-2 text-left">Kode</th>
              <th class="p-2 text-left">Nama</th>
              <th class="p-2 text-left">Potongan</th>
              <th class="p-2 text-left">Min. Belanja</th>
              <th class="p-2 text-left">Periode</th>
              <th class="p-2 text-center">Pemakaian</th>
              <th class="p-2 text-center">Cabang</th>
              <th class="p-2 text-center">Status</th>
              <th class="p-2 text-center w-16">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(v, i) in vouchers.data" :key="v.id" class="border-b">
              <td class="p-2">{{ vouchers.from + i }}</td>
              <td class="p-2 font-semibold">{{ v.code }}</td>
              <td class="p-2">{{ v.name }}</td>
              <td class="p-2">{{ potongan(v) }}</td>
              <td class="p-2">{{ rupiah(v.min_purchase) }}</td>
              <td class="p-2 text-xs">
                {{ v.start_date ? new Date(v.start_date).toLocaleDateString('id-ID') : '-' }}
                s/d
                {{ v.end_date ? new Date(v.end_date).toLocaleDateString('id-ID') : '-' }}
              </td>
              <td class="p-2 text-center">
                <Link
                  :href="`/admin/voucher/${v.id}/usages`"
                  class="text-blue-600 hover:underline"
                  title="Lihat riwayat pemakaian"
                >
                  {{ v.used_count }} / {{ v.quota ?? '∞' }}
                </Link>
              </td>
              <td class="p-2 text-center">{{ v.branch?.name ?? 'Semua' }}</td>
              <td class="p-2 text-center">
                <span
                  class="px-2 py-0.5 rounded text-xs"
                  :class="v.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                >
                  {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="p-2 text-center">
                <DropdownMenu>
                  <DropdownMenuTrigger as-child>
                    <Button size="icon" variant="ghost" title="Aksi" aria-label="Aksi">
                      <EllipsisVertical class="size-5" />
                    </Button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end" class="w-44">
                    <DropdownMenuLabel>{{ v.code }}</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem @select="router.get(`/admin/voucher/${v.id}/usages`)">
                      <History class="size-4" /> Riwayat
                    </DropdownMenuItem>
                    <template v-if="canManage(v)">
                      <DropdownMenuItem @select="router.get(`/admin/voucher/${v.id}/edit`)">
                        <Pencil class="size-4" /> Edit
                      </DropdownMenuItem>
                      <DropdownMenuItem @select="toggle(v)">
                        <Power class="size-4" /> {{ v.is_active ? 'Matikan' : 'Aktifkan' }}
                      </DropdownMenuItem>
                      <DropdownMenuSeparator />
                      <DropdownMenuItem variant="danger" @select="confirmDelete(v)">
                        <Trash2 class="size-4" /> Hapus
                      </DropdownMenuItem>
                    </template>
                    <DropdownMenuItem v-else disabled>Hanya Super Admin</DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </td>
            </tr>

            <tr v-if="vouchers.data.length === 0">
              <td colspan="10" class="text-center py-8 text-gray-500">
                Tidak ada data voucher
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- DELETE DIALOG -->
      <Dialog v-model:open="showDeleteDialog">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Hapus Voucher?</DialogTitle>
            <DialogDescription>
              Voucher <strong>{{ selected?.code }}</strong> akan dihapus.
              <br />
              Tindakan ini tidak bisa dibatalkan.
            </DialogDescription>
          </DialogHeader>

          <DialogFooter class="flex justify-end gap-2">
            <Button variant="outline" @click="showDeleteDialog = false">Batal</Button>
            <Button variant="destructive" @click="deleteVoucher">Ya, Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- PAGINATION -->
      <div v-if="vouchers.links" class="flex justify-center mt-4">
        <nav class="flex items-center gap-1 text-sm overflow-x-auto whitespace-nowrap px-2 pb-3">
          <Link
            v-if="vouchers.links[1]?.url"
            :href="vouchers.links[1].url"
            preserve-scroll
            preserve-state
            class="px-3 py-1 rounded bg-muted hover:text-blue-500"
          >
            <ChevronsLeft class="w-4 h-4" />
          </Link>

          <template v-for="(link, i) in vouchers.links.filter((l: any) => /^\d+$/.test(l.label))" :key="i">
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
            v-if="vouchers.links[vouchers.links.length - 2]?.url"
            :href="vouchers.links[vouchers.links.length - 2].url"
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
