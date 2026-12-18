<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import SearchableSelect from '@/components/SearchableSelect.vue'
import { toast } from 'vue-sonner'

const props = defineProps<{
  transfer: {
    id: number
    date: string
    description: string
    nominal: number
    source_cash_account: string
    target_cash_account: string
    target_branch_name: string
  }
  accounts: {
    code: string
    name: string
    group?: string
  }[]
}>()

const form = ref({
  date: props.transfer.date,
  description: props.transfer.description,
  source_cash_account: props.transfer.source_cash_account,
  target_cash_account: props.transfer.target_cash_account,
  nominal: props.transfer.nominal,
})

const nominalDisplay = ref(
  Number(props.transfer.nominal ?? 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.')
)

watch(nominalDisplay, (val) => {
  const numeric = val.replace(/\D/g, '')
  form.value.nominal = Number(numeric)
  nominalDisplay.value = numeric.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
})

function submit() {
  router.put(`/jurnal-transfer/${props.transfer.id}`, form.value, {
    onError: (e) => {
      const first = Object.values(e ?? {})[0]
      toast.error(typeof first === 'string' ? first : 'Gagal memperbarui transfer')
    }
  })
}

const cashBankOptions = computed(() =>
  props.accounts
    .filter(a => a.code.startsWith('NR-DB CASH / BANK'))
    .map(a => ({
      id: a.code,
      code: a.code,
      name: a.name,
      group: a.group,
    }))
)

const breadcrumbs = [
  { title: 'Jurnal', href: '/jurnal' },
  { title: 'Transfer', href: '/jurnal-transfer' },
  { title: 'Edit Transfer', href: '#' },
]
</script>

<template>
  <Head title="Edit Transfer Antar Cabang" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <form @submit.prevent="submit" class="max-w-2xl w-full mx-auto p-4 space-y-4">

      <div>
        <label class="text-sm font-medium">Tanggal</label>
        <input
          v-model="form.date"
          type="datetime-local"
          required
          class="w-full border rounded px-3 py-2 bg-background"
        />
      </div>

      <div>
        <label class="text-sm font-medium">Cabang Tujuan</label>
        <input
          :value="props.transfer.target_branch_name"
          type="text"
          disabled
          class="w-full border rounded px-3 py-2 bg-accent"
        />
      </div>

      <div>
        <label class="text-sm font-medium">Deskripsi</label>
        <textarea
          v-model="form.description"
          rows="3"
          required
          class="w-full border rounded px-3 py-2 bg-background"
        />
      </div>

      <div>
        <label class="text-sm font-medium">
          Cash / Bank Pengirim (Kredit)
        </label>
        <SearchableSelect
          v-model="form.source_cash_account"
          :items="cashBankOptions"
          label="Pilih Cash / Bank Cabang Pengirim"
          :label-formatter="a => a.group ? `${a.name} • ${a.group}` : a.name"
        />
      </div>

      <div>
        <label class="text-sm font-medium">
          Cash / Bank Penerima (Debit)
        </label>
        <SearchableSelect
          v-model="form.target_cash_account"
          :items="cashBankOptions"
          label="Pilih Cash / Bank Cabang Tujuan"
          :label-formatter="a => a.group ? `${a.name} • ${a.group}` : a.name"
        />
      </div>

      <div>
        <label class="text-sm font-medium">Nominal</label>
        <input
          v-model="nominalDisplay"
          inputmode="numeric"
          required
          class="w-full border rounded px-3 py-2 text-right bg-background"
        />
      </div>

      <button
        type="submit"
        class="w-full py-3 bg-blue-600 text-white rounded-lg"
      >
        Simpan Perubahan
      </button>
    </form>
  </AppLayout>
</template>
