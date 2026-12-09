<script setup lang="ts">
import { ref } from 'vue'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'

type Branch = { id: number; name: string }

const props = defineProps<{
  branches: Branch[]
  initial?: any
  activeBranch?: Branch | null
  canChooseBranch?: boolean
}>()

const form = ref({
  code: props.initial?.code ?? '',
  name: props.initial?.name ?? '',
  description: props.initial?.description ?? '',
  type: props.initial?.type ?? 'fixed',
  value: props.initial?.value ?? 0,
  min_purchase: props.initial?.min_purchase ?? 0,
  max_discount: props.initial?.max_discount ?? 0,
  quota: props.initial?.quota ?? null,
  start_date: props.initial?.start_date ?? '',
  end_date: props.initial?.end_date ?? '',
  is_active: props.initial?.is_active ?? true,
  branch_id: props.initial?.branch_id ?? props.activeBranch?.id ?? null,
})

const selectClass =
  'w-full border rounded-md px-3 py-2 bg-white text-gray-900 dark:bg-gray-800 dark:text-gray-100 dark:border-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500'

defineExpose({ form })
</script>

<template>
  <div class="grid md:grid-cols-2 gap-4">
    <div class="space-y-2">
      <Label>Kode Voucher</Label>
      <Input v-model="form.code" placeholder="CONTOH: HEMAT10" />
      <p class="text-xs text-gray-500">Kode disimpan dalam huruf besar.</p>
    </div>

    <div class="space-y-2">
      <Label>Nama Voucher</Label>
      <Input v-model="form.name" />
    </div>

    <div class="space-y-2 md:col-span-2">
      <Label>Keterangan</Label>
      <Textarea v-model="form.description" rows="2" />
    </div>

    <div class="space-y-2">
      <Label>Tipe Potongan</Label>
      <select v-model="form.type" :class="selectClass">
        <option value="fixed">Nominal (Rp)</option>
        <option value="percent">Persen (%)</option>
      </select>
    </div>

    <div class="space-y-2">
      <Label>{{ form.type === 'percent' ? 'Potongan (%)' : 'Potongan (Rp)' }}</Label>
      <Input v-model.number="form.value" type="number" min="0" />
    </div>

    <div class="space-y-2">
      <Label>Minimal Belanja (Rp)</Label>
      <Input v-model.number="form.min_purchase" type="number" min="0" />
    </div>

    <div class="space-y-2">
      <Label>Maksimal Potongan (Rp)</Label>
      <Input v-model.number="form.max_discount" type="number" min="0" />
      <p class="text-xs text-gray-500">Isi 0 bila tanpa batas.</p>
    </div>

    <div class="space-y-2">
      <Label>Kuota Pemakaian</Label>
      <Input v-model.number="form.quota" type="number" min="0" placeholder="Kosongkan bila tanpa batas" />
    </div>

    <div class="space-y-2">
      <Label>Cabang</Label>
      <select v-model="form.branch_id" :class="selectClass" :disabled="!canChooseBranch">
        <option v-if="canChooseBranch" :value="null">Semua cabang</option>
        <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
      </select>
      <p v-if="!canChooseBranch" class="text-xs text-gray-500">
        Voucher selalu milik cabang aktif Anda.
      </p>
    </div>

    <div class="space-y-2">
      <Label>Mulai Berlaku</Label>
      <Input v-model="form.start_date" type="datetime-local" />
    </div>

    <div class="space-y-2">
      <Label>Akhir Berlaku</Label>
      <Input v-model="form.end_date" type="datetime-local" />
    </div>

    <div class="space-y-2 md:col-span-2">
      <Label>Status</Label>
      <div class="bg-gray-100 dark:bg-gray-950 p-2 rounded-lg flex gap-1">
        <button
          type="button"
          class="flex-1 py-1 rounded transition"
          :class="!form.is_active ? 'bg-white shadow' : 'text-gray-500'"
          @click="form.is_active = false"
        >
          Tidak Aktif
        </button>
        <button
          type="button"
          class="flex-1 py-1 rounded transition"
          :class="form.is_active ? 'bg-green-500 text-white shadow' : 'text-gray-500'"
          @click="form.is_active = true"
        >
          Aktif
        </button>
      </div>
    </div>
  </div>
</template>
