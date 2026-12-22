<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { type BreadcrumbItem } from '@/types';
import {
  ChevronsLeft,
  ChevronsRight,
  Pencil,
  Plus,
  Search,
  Trash2,
} from 'lucide-vue-next';

const props = defineProps<{
  ongkosKirim: any;
  filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Ongkos Kirim', href: '/settings/ongkos-kirim' },
];

const search = ref(props.filters.search ?? '');

function doSearch() {
  router.get(
    '/settings/ongkos-kirim',
    { search: search.value || undefined },
    { preserveState: true, replace: true },
  );
}

function rupiah(v: number) {
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(v ?? 0));
}

// --- Form Tambah / Edit ---
const showForm = ref(false);
const editing = ref<any>(null);
const form = ref({
  village_code: '',
  village_name: '',
  district_code: '',
  district_name: '',
  city_code: '',
  city_name: 'Kendal',
  radius: 0,
  cost: 0,
});
const errors = ref<Record<string, string>>({});
const saving = ref(false);

function resetForm() {
  form.value = {
    village_code: '',
    village_name: '',
    district_code: '',
    district_name: '',
    city_code: '',
    city_name: 'Kendal',
    radius: 0,
    cost: 0,
  };
  errors.value = {};
}

function openCreate() {
  editing.value = null;
  resetForm();
  showForm.value = true;
}

function openEdit(item: any) {
  editing.value = item;
  form.value = {
    village_code: item.village_code ?? '',
    village_name: item.village_name ?? '',
    district_code: item.district_code ?? '',
    district_name: item.district_name ?? '',
    city_code: item.city_code ?? '',
    city_name: item.city_name ?? '',
    radius: Number(item.radius ?? 0),
    cost: Number(item.cost ?? 0),
  };
  errors.value = {};
  showForm.value = true;
}

function submitForm() {
  saving.value = true;
  errors.value = {};

  const options = {
    preserveScroll: true,
    onSuccess: () => {
      showForm.value = false;
      editing.value = null;
    },
    onError: (e: Record<string, string>) => {
      errors.value = e;
    },
    onFinish: () => {
      saving.value = false;
    },
  };

  if (editing.value) {
    router.put(`/settings/ongkos-kirim/${editing.value.id}`, form.value, options);
  } else {
    router.post('/settings/ongkos-kirim', form.value, options);
  }
}

// --- Hapus ---
const showDeleteDialog = ref(false);
const selected = ref<any>(null);

function confirmDelete(item: any) {
  selected.value = item;
  showDeleteDialog.value = true;
}

function deleteItem() {
  if (!selected.value) return;

  router.delete(`/settings/ongkos-kirim/${selected.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false;
      selected.value = null;
    },
  });
}
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbs">
    <Head title="Ongkos Kirim" />

    <SettingsLayout>
      <div class="space-y-6">
        <div class="flex flex-wrap justify-between items-end gap-3">
          <HeadingSmall
            title="Ongkos Kirim"
            description="Atur nominal ongkos kirim per desa (Kabupaten Batang & Kendal)"
          />
        </div>

        <!-- SEARCH + TAMBAH -->
        <div class="flex flex-wrap gap-2 items-center justify-between">
          <div class="relative w-full sm:w-72">
            <Search class="absolute left-3 top-2.5 size-4 text-gray-400" />
            <input
              v-model="search"
              @keyup.enter="doSearch"
              placeholder="Cari desa, kecamatan, kabupaten..."
              class="w-full border rounded-md px-3 py-2 ps-9 text-sm bg-white text-gray-900 dark:bg-gray-800 dark:text-gray-100 dark:border-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <Button type="button" @click="openCreate">
            <Plus class="size-4" /> Tambah
          </Button>
        </div>

        <!-- TABLE -->
        <div class="bg-background rounded-xl overflow-x-auto border">
          <table class="w-full text-sm">
            <thead class="bg-muted-foreground text-white">
              <tr>
                <th class="p-2 text-left">No.</th>
                <th class="p-2 text-left">Kabupaten</th>
                <th class="p-2 text-left">Kecamatan</th>
                <th class="p-2 text-left">Desa</th>
                <th class="p-2 text-left">Kode Desa</th>
                <th class="p-2 text-right">Radius (km)</th>
                <th class="p-2 text-right">Ongkos Kirim</th>
                <th class="p-2 text-center w-24">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in ongkosKirim.data" :key="item.id" class="border-b">
                <td class="p-2">{{ ongkosKirim.from + i }}</td>
                <td class="p-2">{{ item.city_name }}</td>
                <td class="p-2">{{ item.district_name }}</td>
                <td class="p-2">{{ item.village_name }}</td>
                <td class="p-2 font-mono text-xs">{{ item.village_code }}</td>
                <td class="p-2 text-right">{{ Number(item.radius ?? 0).toFixed(2) }}</td>
                <td class="p-2 text-right font-semibold">{{ rupiah(item.cost) }}</td>
                <td class="p-2 text-center">
                  <div class="flex justify-center gap-1">
                    <Button size="icon" variant="ghost" title="Edit" @click="openEdit(item)">
                      <Pencil class="size-4" />
                    </Button>
                    <Button size="icon" variant="ghost" title="Hapus" @click="confirmDelete(item)">
                      <Trash2 class="size-4 text-red-600" />
                    </Button>
                  </div>
                </td>
              </tr>

              <tr v-if="ongkosKirim.data.length === 0">
                <td colspan="8" class="text-center py-8 text-gray-500">
                  Tidak ada data ongkos kirim
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div v-if="ongkosKirim.links" class="flex justify-center mt-4">
          <nav class="flex items-center gap-1 text-sm overflow-x-auto whitespace-nowrap px-2 pb-3">
            <Link
              v-if="ongkosKirim.links[1]?.url"
              :href="ongkosKirim.links[1].url"
              preserve-scroll
              preserve-state
              class="px-3 py-1 rounded bg-muted hover:text-blue-500"
            >
              <ChevronsLeft class="w-4 h-4" />
            </Link>

            <template v-for="(link, i) in ongkosKirim.links.filter((l: any) => /^\d+$/.test(l.label))" :key="i">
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
              v-if="ongkosKirim.links[ongkosKirim.links.length - 2]?.url"
              :href="ongkosKirim.links[ongkosKirim.links.length - 2].url"
              preserve-scroll
              preserve-state
              class="px-3 py-1 rounded bg-muted hover:text-blue-500"
            >
              <ChevronsRight class="w-4 h-4" />
            </Link>
          </nav>
        </div>
      </div>
    </SettingsLayout>

    <!-- FORM DIALOG -->
    <Dialog v-model:open="showForm">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{{ editing ? 'Edit Ongkos Kirim' : 'Tambah Ongkos Kirim' }}</DialogTitle>
          <DialogDescription>
            Isi data wilayah dan nominal ongkos kirim.
          </DialogDescription>
        </DialogHeader>

        <div class="space-y-3">
          <div>
            <label class="block text-sm mb-1">Kabupaten</label>
            <select
              v-model="form.city_name"
              class="p-2 border rounded w-full bg-white dark:bg-neutral-900"
            >
              <option value="Kendal">Kendal</option>
              <option value="Batang">Batang</option>
            </select>
            <p v-if="errors.city_name" class="text-xs text-red-600 mt-1">{{ errors.city_name }}</p>
          </div>

          <div>
            <label class="block text-sm mb-1">Kecamatan</label>
            <input v-model="form.district_name" class="p-2 border rounded w-full" />
            <p v-if="errors.district_name" class="text-xs text-red-600 mt-1">{{ errors.district_name }}</p>
          </div>

          <div>
            <label class="block text-sm mb-1">Desa</label>
            <input v-model="form.village_name" class="p-2 border rounded w-full" />
            <p v-if="errors.village_name" class="text-xs text-red-600 mt-1">{{ errors.village_name }}</p>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <div>
              <label class="block text-sm mb-1">Kode Desa</label>
              <input v-model="form.village_code" class="p-2 border rounded w-full" />
              <p v-if="errors.village_code" class="text-xs text-red-600 mt-1">{{ errors.village_code }}</p>
            </div>
            <div>
              <label class="block text-sm mb-1">Kode Kecamatan</label>
              <input v-model="form.district_code" class="p-2 border rounded w-full" />
              <p v-if="errors.district_code" class="text-xs text-red-600 mt-1">{{ errors.district_code }}</p>
            </div>
          </div>

          <div>
            <label class="block text-sm mb-1">Radius (km)</label>
            <input
              v-model.number="form.radius"
              type="number"
              min="0"
              step="0.01"
              class="p-2 border rounded w-full"
            />
            <p v-if="errors.radius" class="text-xs text-red-600 mt-1">{{ errors.radius }}</p>
          </div>

          <div>
            <label class="block text-sm mb-1">Ongkos Kirim (Rp)</label>
            <input
              v-model.number="form.cost"
              type="number"
              min="0"
              class="p-2 border rounded w-full"
            />
            <p v-if="errors.cost" class="text-xs text-red-600 mt-1">{{ errors.cost }}</p>
          </div>
        </div>

        <DialogFooter class="flex justify-end gap-2">
          <Button variant="outline" type="button" @click="showForm = false">Batal</Button>
          <Button type="button" :disabled="saving" @click="submitForm">
            {{ saving ? 'Menyimpan...' : 'Simpan' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- DELETE DIALOG -->
    <Dialog v-model:open="showDeleteDialog">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Hapus Ongkos Kirim?</DialogTitle>
          <DialogDescription>
            Data <strong>{{ selected?.city_name }} - {{ selected?.district_name }} - {{ selected?.village_name }}</strong>
            akan dihapus. Tindakan ini tidak bisa dibatalkan.
          </DialogDescription>
        </DialogHeader>

        <DialogFooter class="flex justify-end gap-2">
          <Button variant="outline" @click="showDeleteDialog = false">Batal</Button>
          <Button variant="destructive" @click="deleteItem">Ya, Hapus</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
